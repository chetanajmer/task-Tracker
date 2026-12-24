<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use App\Support\DayBook;
use App\Support\Days;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PersonController extends Controller
{
    /** A person's days, newest first. Managers and the person see the same page. */
    public static function data(User $user, Request $request): array
    {
        $until = min(Days::read($request->query('until')), Days::today());
        $from = max(Days::add($until, -13), $user->created_at->toDateString());
        $reports = $user->dayReports()->with('comments.user')->whereBetween('day', [Days::add($until, -29), $until])->get()->keyBy('day');
        $tasks = $user->tasks()->with('site', 'photos', 'creator')->whereBetween('day', [Days::add($until, -29), $until])->get()->groupBy('day');
        $days = [];
        for ($d = $until; $d >= $from; $d = Days::add($d, -1)) {
            $list = DayBook::sort($tasks[$d] ?? collect());
            $state = DayBook::state($reports[$d] ?? null, $d, $list->count());
            if ($state !== 'off' || $list->isNotEmpty()) {
                $days[] = (object) ['user' => $user, 'day' => $d, 'report' => $reports[$d] ?? null, 'tasks' => $list, 'state' => $state];
            }
        }

        return ['person' => $user, 'days' => $days, 'older' => $from > $user->created_at->toDateString() ? Days::add($from, -1) : null, 'mine' => $request->user()->is($user)];
    }

    public function index()
    {
        return view('people', ['people' => User::withCount('devices')->orderByDesc('active')->orderBy('name')->get()]);
    }

    public function show(Request $request, User $user)
    {
        return view('person', self::data($user, $request));
    }

    private function fields(Request $request, ?User $user = null): array
    {
        $request->merge(['phone' => User::cleanPhone($request->phone)]);
        $data = $request->validate([
            'name' => 'required|string|max:60', 'job' => 'nullable|string|max:60',
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/', Rule::unique('users')->ignore($user)],
        ], ['name.required' => 'Enter the name.', 'phone.regex' => 'Enter a 10-digit mobile number.', 'phone.required' => 'Enter a 10-digit mobile number.', 'phone.unique' => 'Someone already uses this mobile number.']);

        return $data + ['is_admin' => $request->boolean('is_admin'), 'reports' => $request->boolean('reports')];
    }

    public function store(Request $request)
    {
        $user = User::create($this->fields($request) + ['password' => $pin = self::pin()]);

        return redirect()->route('people')->with('invite', self::invite($user, $pin));
    }

    public function update(Request $request, User $user)
    {
        $data = $this->fields($request, $user);
        $data['active'] = $request->boolean('active');
        if ($user->is($request->user())) { // never lock yourself out
            $data['active'] = $data['is_admin'] = true;
        }
        $user->update($data);
        if (! $user->active) {
            self::signOut($user);
        }

        return redirect()->route('people')->with('ok', 'Saved.');
    }

    public function resetPin(User $user)
    {
        return redirect()->route('people')->with('invite', self::invite($user, self::newPin($user)));
    }

    /** Replaces the PIN and signs the person out everywhere. */
    public static function newPin(User $user): string
    {
        $user->update(['password' => $pin = self::pin()]);
        self::signOut($user);

        return $pin;
    }

    private static function signOut(User $user): void
    {
        $user->forceFill(['remember_token' => null])->save();
        $user->devices()->delete();
        if (config('session.driver') === 'database' && ! $user->is(auth()->user())) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
    }

    public static function pin(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    /** Shown once, straight after the login is made. */
    public static function invite(User $user, string $pin): array
    {
        $text = "Hi {$user->firstName()}, ".($user->is_admin ? 'your team’s daily reports are here' : 'please send your daily report here').":\n".url('/')."\n\nMobile: {$user->phone}\nPIN: $pin\n\nOpen the link, log in, and add it to your home screen.";

        return ['name' => $user->name, 'phone' => $user->phone, 'pin' => $pin, 'link' => $user->whatsapp($text)];
    }

    public function me()
    {
        return view('me');
    }

    public function savePin(Request $request)
    {
        $request->validate(['current' => 'required|current_password', 'password' => 'required|string|min:6|max:100|confirmed'], [
            'current.current_password' => 'The current PIN is not right.', 'current.required' => 'Enter your current PIN.', 'password.required' => 'Enter a new PIN.', 'password.min' => 'Use at least 6 digits.', 'password.confirmed' => 'The two new PINs don’t match.',
        ]);
        $request->user()->update(['password' => $request->password]);

        return back()->with('ok', 'PIN changed.');
    }

    public function settings()
    {
        return view('settings');
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate(['company' => 'required|string|max:80', 'report_by' => 'required|date_format:H:i', 'off_days' => 'array|max:6', 'off_days.*' => 'integer|between:0,6', 'quick_tasks' => 'nullable|string|max:1500']);
        $request->user()->company->update(['name' => $data['company']]);
        Setting::write('report_by', $data['report_by']);
        Setting::write('off_days', implode(',', $data['off_days'] ?? []));
        Setting::write('quick_tasks', $data['quick_tasks'] ?? '');

        return back()->with('ok', 'Settings saved.');
    }
}
