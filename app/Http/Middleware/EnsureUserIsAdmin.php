<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    /**
     * Handle an incoming request.
     * Allows the request through only when the authenticated user has the admin role.
     * Unauthenticated requests are redirected to the login page; non-admin users get 403.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return redirect()->route('login');
        }

        if (isset($request->user()->is_active) && ! $request->user()->is_active) {
            auth()->logout();

            return redirect()->route('login')->withErrors([
                'email' => 'Your account has been deactivated.',
            ]);
        }

        $isAdmin = method_exists($request->user(), 'isAdmin')
            ? $request->user()->isAdmin()
            : $request->user()->role === 'admin';

        if (! $isAdmin && $request->user()->role !== 'admin') {
            abort(403, 'Unauthorized.');
        }

        return $next($request);
    }
}
