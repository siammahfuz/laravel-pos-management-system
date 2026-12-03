<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->status !== 'active') {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Your account has been deactivated. Contact an administrator.',
            ]);
        }

        if ($user) {
            $timeout = (int) (\App\Models\Setting::get('session_timeout', 120) ?: 120);
            $lastActivity = (int) $request->session()->get('last_activity_at', 0);

            if ($lastActivity > 0 && (time() - $lastActivity) > $timeout * 60) {
                auth()->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'email' => 'Your session expired due to inactivity. Please sign in again.',
                ]);
            }

            $request->session()->put('last_activity_at', time());
        }

        return $next($request);
    }
}
