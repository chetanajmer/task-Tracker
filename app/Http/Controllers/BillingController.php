<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Support\Billing;
use App\Support\Cashfree;
use App\Support\Platform;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class BillingController extends Controller
{
    private const MONTHS = [1, 3, 6, 12];

    public function __construct(private Cashfree $cashfree, private Billing $billing) {}

    /** A company's own order, whoever in the company started it. */
    private function order(Request $request, string $order): Payment
    {
        return Payment::where('order_id', $order)->where('company_id', $request->user()->company_id)->firstOrFail();
    }

    public function index(Request $request)
    {
        $company = $request->user()->company;
        if ($this->cashfree->ready()) { // catches payments whose return trip or webhook got lost
            foreach ($company->payments()->where('status', 'created')->where('created_at', '>', now()->subDays(2))->latest('id')->limit(3)->get() as $p) {
                try {
                    $this->billing->sync($p);
                } catch (Throwable $e) {
                    Log::notice('Billing check failed', ['order' => $p->order_id, 'error' => $e->getMessage()]);
                }
            }
        }

        return view('billing', ['company' => $company->refresh(), 'months' => self::MONTHS, 'payments' => $company->payments()->where('status', 'paid')->latest('paid_at')->get(), 'ready' => $this->cashfree->ready() || app()->isLocal()]);
    }

    public function checkout(Request $request)
    {
        $data = $request->validate(['months' => 'required|integer|in:'.implode(',', self::MONTHS)]);
        $user = $request->user();
        $company = $user->company;
        abort_if($company->isFree(), 403);
        if (! $this->cashfree->ready() && ! app()->isLocal()) {
            return back()->withErrors(['months' => 'Online payment is not available yet. Please contact us.']);
        }
        $payment = $company->payments()->create(['user_id' => $user->id, 'order_id' => 'TT'.now()->format('ymdHis').strtoupper(Str::random(6)), 'months' => $data['months'], 'amount' => $company->monthly() * $data['months']]);
        if ($this->cashfree->ready()) {
            $meta = ['return_url' => route('billing.return').'?order_id={order_id}'];
            if (str_starts_with(route('webhooks.cashfree'), 'https://')) {
                $meta['notify_url'] = route('webhooks.cashfree');
            }
            try {
                $order = $this->cashfree->createOrder([
                    'order_id' => $payment->order_id, 'order_amount' => (float) $payment->amount, 'order_currency' => 'INR',
                    'customer_details' => ['customer_id' => 'company_'.$company->id, 'customer_name' => $user->name, 'customer_phone' => $user->phone],
                    'order_meta' => $meta, 'order_note' => config('app.name').', '.$data['months'].' '.Str::plural('month', (int) $data['months']),
                ]);
            } catch (Throwable $e) {
                Log::error('Cashfree order failed', ['order' => $payment->order_id, 'error' => $e->getMessage()]);
                $payment->update(['status' => 'failed']);

                return back()->withErrors(['months' => 'The payment could not be started. Please try again in a minute.']);
            }
            $payment->update(['session_id' => $order['payment_session_id'] ?? null]);
        }

        return redirect()->route('billing.pay', $payment->order_id);
    }

    public function pay(Request $request, string $order)
    {
        $payment = $this->order($request, $order);
        if ($payment->status === 'paid') {
            return redirect()->route('billing');
        }

        return view('pay', ['payment' => $payment, 'mode' => $this->cashfree->mode(), 'test' => ! $this->cashfree->ready()]);
    }

    /** Cashfree sends the customer back here. What it says in the address is never trusted; we ask Cashfree. */
    public function back(Request $request)
    {
        $payment = $this->order($request, (string) $request->query('order_id'));
        try {
            $payment = $this->billing->sync($payment);
        } catch (Throwable $e) {
            Log::error('Cashfree check failed', ['order' => $payment->order_id, 'error' => $e->getMessage()]);

            return redirect()->route('billing')->withErrors(['months' => 'We could not confirm the payment yet. If money was deducted, it will show here in a few minutes.']);
        }

        return $payment->status === 'paid'
            ? redirect()->route('billing')->with('ok', 'Payment received. Your plan runs until '.$payment->ends_at->format('j M Y').'.')
            : redirect()->route('billing')->withErrors(['months' => 'The payment was not completed. You can try again.']);
    }

    public function webhook(Request $request)
    {
        $body = $request->getContent();
        if (! $this->cashfree->signed($body, $request->header('x-webhook-timestamp'), $request->header('x-webhook-signature'))) {
            return response()->json(['ok' => false], 401);
        }
        $payment = Payment::where('order_id', (string) data_get(json_decode($body, true), 'data.order.order_id'))->first();
        if ($payment) {
            try {
                $this->billing->sync($payment);
            } catch (Throwable $e) {
                Log::error('Cashfree webhook check failed', ['order' => $payment->order_id, 'error' => $e->getMessage()]);

                return response()->json(['ok' => false], 500); // Cashfree tries again
            }
        }

        return response()->json(['ok' => true]);
    }

    /** Only on a developer's machine without keys. */
    public function testPay(Request $request, string $order)
    {
        abort_unless(app()->isLocal() && ! $this->cashfree->ready(), 404);
        $this->billing->markPaid($this->order($request, $order), 'TEST', 'test');

        return redirect()->route('billing')->with('ok', 'Test payment done.');
    }

    public function receipt(Request $request, string $order)
    {
        $user = $request->user();
        abort_unless($user->is_super || $user->is_admin, 403);
        $payment = $user->is_super ? Payment::where('order_id', $order)->firstOrFail() : $this->order($request, $order);
        abort_unless($payment->status === 'paid', 404);

        return view('receipt', ['p' => $payment->load('company')]);
    }

    public function paused(Request $request)
    {
        $user = $request->user();

        return ! $user->company || $user->company->isOpen() ? redirect('/') : view('paused', ['managers' => $user->company->users()->where('is_admin', true)->where('active', true)->pluck('name')]);
    }
}
