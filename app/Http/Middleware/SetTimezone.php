<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetTimezone
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $timezone = \App\Models\Setting::get('timezone', config('app.timezone', 'UTC'));

            if ($timezone && in_array($timezone, timezone_identifiers_list(), true)) {
                date_default_timezone_set($timezone);
                config(['app.timezone' => $timezone]);
            }
        } catch (\Throwable $e) {
            // Settings table may not exist before installation.
        }

        return $next($request);
    }
}
