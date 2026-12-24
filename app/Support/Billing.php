<?php

namespace App\Support;

use App\Models\Company;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Billing
{
    public function __construct(private Cashfree $cashfree) {}

    /** Adds time after whatever is left. Call it inside a transaction that has locked the company. */
    public static function extend(Company $company, int $months = 0, int $days = 0): array
    {
        $start = $company->ends_at?->isFuture() ? $company->ends_at->copy() : now();
        $end = $start->copy()->addMonthsNoOverflow($months)->addDays($days)->endOfDay();
        $company->update(['ends_at' => $end]);

        return [$start, $end];
    }

    /**
     * Asks Cashfree what really happened to an order. Used when the customer comes back, by the
     * webhook and when the billing page opens, so it must be safe to run any number of times.
     */
    public function sync(Payment $payment): Payment
    {
        if ($payment->status === 'paid') {
            return $payment;
        }
        $order = $this->cashfree->getOrder($payment->order_id);
        $status = $order['order_status'] ?? '';
        if ($status === 'PAID') {
            if (($order['order_currency'] ?? 'INR') !== 'INR' || (float) ($order['order_amount'] ?? 0) + 0.001 < $payment->amount) {
                Log::warning('Cashfree amount mismatch', ['order' => $payment->order_id]);

                return $payment;
            }
            $txn = $this->cashfree->successfulPayment($payment->order_id);

            return $this->markPaid($payment, isset($txn['cf_payment_id']) ? (string) $txn['cf_payment_id'] : null, $txn['payment_group'] ?? null);
        }
        if (in_array($status, ['EXPIRED', 'TERMINATED'], true)) {
            $payment->update(['status' => $status === 'EXPIRED' ? 'expired' : 'failed']);
        }

        return $payment;
    }

    /** Gives the paid months exactly once, even if the webhook and the customer arrive together. */
    public function markPaid(Payment $payment, ?string $gatewayId, ?string $method): Payment
    {
        DB::transaction(function () use ($payment, $gatewayId, $method) {
            $company = Company::lockForUpdate()->findOrFail($payment->company_id);
            $p = Payment::lockForUpdate()->findOrFail($payment->id);
            if ($p->status === 'paid') {
                return;
            }
            [$start, $end] = self::extend($company, $p->months);
            $p->update(['status' => 'paid', 'paid_at' => now(), 'starts_at' => $start, 'ends_at' => $end, 'gateway_id' => $gatewayId, 'method' => $method]);
        });

        return $payment->refresh();
    }
}
