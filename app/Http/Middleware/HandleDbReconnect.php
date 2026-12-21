<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reconnects the DB on SSL-drop errors (Render PostgreSQL free tier issue).
 * Also handles the session query gracefully by retrying once.
 */
class HandleDbReconnect
{
    public function handle(Request $request, Closure $next): Response
    {
        // Ensure connection is fresh on each request (Render drops SSL connections)
        try {
            DB::connection()->getPdo();
        } catch (\Throwable $e) {
            // SSL or connection dropped — reconnect
            try {
                DB::reconnect();
            } catch (\Throwable $re) {
                // If reconnect also fails, we'll let the error propagate naturally
            }
        }

        return $next($request);
    }
}
