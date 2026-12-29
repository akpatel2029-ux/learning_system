<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// ── SESSION SSL CRASH PREVENTION ─────────────────────────────────────────────
// Render PostgreSQL drops SSL on idle connections. If the session DB query
// crashes, we clear the session cookie so the next request starts fresh
// instead of looping on the same broken session ID.
set_exception_handler(function (\Throwable $e) {
    $msg = $e->getMessage();
    if (str_contains($msg, '08006') || str_contains($msg, 'SSL connection has been closed')) {
        // Kill the session cookie so next request gets a clean session
        $cookieName = str_replace(' ', '-', strtolower((string) ($_ENV['APP_NAME'] ?? 'learning-curve'))) . '-session';
        $cookieNames = [$cookieName, 'learning_curve_session', 'laravel_session', 'learning-curve-session'];
        foreach ($cookieNames as $cn) {
            setcookie($cn, '', time() - 3600, '/', '', true, true);
        }
        // Show a friendly retry page
        http_response_code(503);
        header('Retry-After: 5');
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Reconnecting...</title>
        <meta http-equiv="refresh" content="5">
        <style>body{font-family:system-ui,sans-serif;background:#f0fdf4;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}
        .card{background:#fff;border:1px solid #a7f3d0;border-radius:20px;padding:40px;text-align:center;max-width:380px}
        h2{color:#059669;margin:0 0 12px}p{color:#64748b;font-size:14px;margin:0 0 20px}
        a{background:#059669;color:#fff;padding:10px 24px;border-radius:12px;text-decoration:none;font-weight:bold}</style>
        </head><body><div class="card">
        <h2>⚡ Reconnecting...</h2>
        <p>Database connection dropped for a moment. Refreshing automatically...</p>
        <a href="/">Retry Now</a></div></body></html>';
        exit;
    }
    // For all other exceptions, re-throw to let Laravel handle them
    throw $e;
});

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
