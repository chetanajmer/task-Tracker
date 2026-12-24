<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function show()
    {
        return view('login');
    }

    public function login(Request $request)
    {
        $request->validate(['phone' => 'required|string|max:20', 'password' => 'required|string|max:100'], ['phone.required' => 'Enter your mobile number.', 'password.required' => 'Enter your PIN.']);
        $phone = User::cleanPhone($request->phone);

        // PINs are short, so guessing is slowed down per number as well as per device.
        $keys = ["login:phone:$phone" => 8, 'login:ip:'.$request->ip() => 40];
        foreach ($keys as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $min = (int) ceil(RateLimiter::availableIn($key) / 60);
                throw ValidationException::withMessages(['phone' => "Too many wrong tries. Please try again in $min min."]);
            }
        }
        if (! Auth::attempt(['phone' => $phone, 'password' => $request->password, 'active' => true], true)) {
            foreach (array_keys($keys) as $key) {
                RateLimiter::hit($key, 900);
            }
            throw ValidationException::withMessages(['phone' => 'That number and PIN don’t match. Please check both.']);
        }
        RateLimiter::clear("login:phone:$phone");
        $request->session()->regenerate();

        return redirect()->intended('/');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
