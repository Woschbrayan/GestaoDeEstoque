<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Ends the access of a deactivated user at the next request. */
class EnsureActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->active) {
            return $next($request);
        }
        if ($request->is('api/*')) {
            abort(403, 'This account is inactive.');
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => 'This account is inactive.']);
    }
}
