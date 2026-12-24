<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class KeepActive
{
    public function handle(Request $request, Closure $next)
    {
        if ($user = $request->user()) {
            if (! $user->active || ($user->company && ! $user->company->active)) {
                Auth::logout();
                $request->session()->invalidate();

                return redirect()->route('login')->withErrors(['phone' => 'This login has been switched off. Please ask your manager.']);
            }
            if (! $user->last_seen_at || $user->last_seen_at->lt(now()->subMinutes(5))) {
                $user->forceFill(['last_seen_at' => now()])->saveQuietly();
            }
        }

        return $next($request);
    }
}
