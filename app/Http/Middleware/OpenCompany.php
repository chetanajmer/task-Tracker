<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** The team's pages open only while the company's trial or plan is running. */
class OpenCompany
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        abort_unless($user->company, 403); // the seller has no company, so never sees anyone's reports
        if (! $user->company->isOpen()) {
            return redirect()->route($user->is_admin ? 'billing' : 'paused');
        }

        return $next($request);
    }
}
