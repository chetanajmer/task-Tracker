<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\User;
use App\Support\Platform;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PublicController extends Controller
{
    public function home(Request $request)
    {
        if ($u = $request->user()) {
            return redirect()->route($u->is_super ? 'seller' : ($u->is_admin ? 'team' : 'my-day'));
        }

        return view('site.home');
    }

    public function page(string $page)
    {
        return view('site.page', ['page' => $page]);
    }

    public function register()
    {
        return view('site.register');
    }

    public function signUp(Request $request)
    {
        $request->merge(['phone' => User::cleanPhone($request->phone)]);
        $data = $request->validate([
            'company' => 'required|string|max:80', 'name' => 'required|string|max:60', 'phone' => ['required', 'regex:/^[6-9]\d{9}$/', 'unique:users'],
            'password' => ['required', 'string', 'min:6', 'max:100', 'not_regex:/^(\d)\1+$/', 'not_in:123456,654321,1234567,12345678,123123,'.$request->phone],
        ], [
            'company.required' => 'Enter your company name.', 'name.required' => 'Enter your name.', 'phone.unique' => 'This number already has a login. Please log in instead.', 'phone.*' => 'Enter a 10-digit mobile number.',
            'password.required' => 'Choose a PIN.', 'password.min' => 'Use at least 6 digits or letters.', 'password.not_regex' => 'That PIN is too easy to guess.', 'password.not_in' => 'That PIN is too easy to guess.',
        ]);
        $user = DB::transaction(function () use ($data) {
            $days = Platform::trialDays();
            $company = Company::create(['name' => $data['company'], 'ends_at' => $days > 0 ? now()->addDays($days)->endOfDay() : null]);

            return $company->users()->create(['name' => $data['name'], 'phone' => $data['phone'], 'password' => $data['password'], 'is_admin' => true, 'reports' => false]);
        });
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect('/')->with('ok', 'Welcome. Your account is ready.');
    }
}
