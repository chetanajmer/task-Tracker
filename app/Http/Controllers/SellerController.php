<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Payment;
use App\Models\User;
use App\Support\Billing;
use App\Support\Cashfree;
use App\Support\Platform;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SellerController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $companies = Company::query()
            ->withCount(['users' => fn ($w) => $w->where('active', true)])->withMax('users as seen', 'last_seen_at')
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%$q%")->orWhereHas('users', fn ($u) => $u->where('name', 'like', "%$q%")->orWhere('phone', 'like', "%$q%"))))
            ->latest('id')->paginate(40)->withQueryString();
        $paid = Payment::where('status', 'paid');

        return view('seller.index', ['companies' => $companies, 'q' => $q, 'ready' => app(Cashfree::class)->ready(), 'details' => Platform::get('email') !== '' && Platform::get('address') !== '',
            'month' => (int) (clone $paid)->where('paid_at', '>=', now()->startOfMonth())->sum('amount'), 'total' => (int) $paid->sum('amount'), 'count' => Company::count(), 'running' => Company::where('active', true)->where('ends_at', '>', now())->count()]);
    }

    private const WORDS = ['name.required' => 'Enter the company name.', 'person.required' => 'Enter the admin’s name.', 'phone.unique' => 'Someone already uses this mobile number.', 'phone.*' => 'Enter a 10-digit mobile number.', 'price.*' => 'Enter the price in whole rupees.'];

    public function store(Request $request)
    {
        $request->merge(['phone' => User::cleanPhone($request->phone)]);
        $data = $request->validate(['name' => 'required|string|max:80', 'person' => 'required|string|max:60', 'phone' => ['required', 'regex:/^[6-9]\d{9}$/', 'unique:users'], 'price' => 'nullable|integer|min:0|max:1000000'], self::WORDS);
        $pin = PersonController::pin();
        $user = DB::transaction(function () use ($data, $pin) {
            $days = Platform::trialDays();
            $company = Company::create(['name' => $data['name'], 'price' => $data['price'] ?? null, 'ends_at' => $days > 0 ? now()->addDays($days)->endOfDay() : null]);

            return $company->users()->create(['name' => $data['person'], 'phone' => $data['phone'], 'password' => $pin, 'is_admin' => true, 'reports' => false]);
        });

        return redirect()->route('seller.company', $user->company_id)->with('invite', PersonController::invite($user, $pin));
    }

    public function show(Company $company)
    {
        return view('seller.company', ['company' => $company, 'admins' => $company->users()->where('is_admin', true)->orderBy('name')->get(), 'staff' => $company->users()->where('active', true)->count(), 'payments' => $company->payments()->where('status', 'paid')->latest('paid_at')->get()]);
    }

    public function update(Request $request, Company $company)
    {
        $data = $request->validate(['name' => 'required|string|max:80', 'price' => 'nullable|integer|min:0|max:1000000'], self::WORDS);
        $company->update(['name' => $data['name'], 'price' => $data['price'] ?? null, 'active' => $request->boolean('active')]);

        return back()->with('ok', 'Saved.');
    }

    /** Free days, or time for a payment made outside the app. */
    public function extend(Request $request, Company $company)
    {
        $data = $request->validate(['days' => 'required|integer|min:1|max:1100'], ['days.*' => 'Enter how many days to add.']);
        DB::transaction(fn () => Billing::extend(Company::lockForUpdate()->findOrFail($company->id), days: (int) $data['days']));

        return back()->with('ok', "{$data['days']} days added.");
    }

    public function resetPin(Company $company, User $user)
    {
        abort_unless($user->company_id === $company->id && $user->is_admin, 404);
        $pin = PersonController::newPin($user);

        return redirect()->route('seller.company', $company)->with('invite', PersonController::invite($user, $pin));
    }

    public function payments()
    {
        return view('seller.payments', ['payments' => Payment::with('company')->where('status', 'paid')->latest('paid_at')->paginate(50)]);
    }

    public function settings()
    {
        return view('seller.settings', ['keys' => Platform::cashfree(), 'ready' => app(Cashfree::class)->ready()]);
    }

    public function savePrice(Request $request)
    {
        $data = $request->validate(['price' => 'required|integer|min:1|max:1000000', 'trial_days' => 'required|integer|min:0|max:90'], self::WORDS + ['trial_days.*' => 'Trial days can be 0 to 90.']);
        Platform::put('price', (string) (int) $data['price']);
        Platform::put('trial_days', (string) (int) $data['trial_days']);

        return back()->with('ok', 'Price saved. The website and billing pages now show it.');
    }

    public function saveBusiness(Request $request)
    {
        $data = $request->validate(['legal_name' => 'required|string|max:120', 'email' => 'required|email|max:160', 'address' => 'required|string|max:300', 'gstin' => ['nullable', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][0-9A-Z]Z[0-9A-Z]$/i']],
            ['legal_name.required' => 'Enter the business name.', 'email.*' => 'Enter the support email.', 'address.required' => 'Enter the business address.', 'gstin.regex' => 'A GSTIN has 15 characters, like 08ABCDE1234F1Z5.']);
        foreach (['legal_name', 'email', 'address', 'gstin'] as $k) {
            Platform::put($k, trim((string) ($data[$k] ?? '')));
        }

        return back()->with('ok', 'Business details saved.');
    }

    /** Keys are tried with Cashfree first. The secret is stored encrypted and never shown again. */
    public function saveGateway(Request $request, Cashfree $cashfree)
    {
        $data = $request->validate(['env' => 'required|in:production,sandbox', 'app_id' => 'required|string|max:120', 'secret' => 'nullable|string|max:200'], ['app_id.required' => 'Enter the App ID.']);
        $old = Platform::cashfree();
        $appId = trim($data['app_id']);
        $secret = trim((string) ($data['secret'] ?? '')) ?: ($appId === $old['app_id'] ? $old['secret'] : '');
        if ($secret === '') {
            return back()->withErrors(['secret' => 'Enter the Secret Key.']);
        }
        if ($problem = $cashfree->checkKeys($appId, $secret, $data['env'])) {
            return back()->withErrors(['app_id' => $problem]);
        }
        Platform::putCashfree($appId, $secret, $data['env']);

        return back()->with('ok', 'Cashfree is connected.');
    }
}
