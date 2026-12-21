<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trust all proxies — required for Render/Cloudflare HTTPS detection
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            \App\Http\Middleware\CheckMaintenanceMode::class,
        ]);

        // Prepend DB reconnect middleware — fires BEFORE session middleware
        // Fixes Render PostgreSQL SSL drop causing 500 on session queries
        $middleware->prepend(\App\Http\Middleware\HandleDbReconnect::class);
        $middleware->alias([
            'admin'      => \App\Http\Middleware\AdminMiddleware::class,
            'main_admin' => \App\Http\Middleware\MainAdminMiddleware::class,
            'finance'    => \App\Http\Middleware\FinanceMiddleware::class,
            'staff'      => \App\Http\Middleware\StaffMiddleware::class,
            'campus'     => \App\Http\Middleware\CampusMiddleware::class,
            'college'    => \App\Http\Middleware\CollegeMiddleware::class,
            'student'    => \App\Http\Middleware\StudentMiddleware::class,
            'nocache'    => \App\Http\Middleware\PreventBackHistory::class,
        ]);

        $middleware->redirectGuestsTo(function (\Illuminate\Http\Request $request) {
            if ($request->is('finance') || $request->is('finance/*')) {
                return route('finance.login');
            }
            if ($request->is('staff-portal') || $request->is('staff-portal/*')) {
                return route('staff.login');
            }
            if ($request->is('admin') || $request->is('admin/*')) {
                return route('admin.login');
            }
            if ($request->is('campus') || $request->is('campus/*')) {
                return route('campus.login');
            }
            if ($request->is('college') || $request->is('college/*')) {
                return route('college.login');
            }
            return route('login');
        });

        $middleware->redirectUsersTo(function (\Illuminate\Http\Request $request) {
            if (\Illuminate\Support\Facades\Auth::guard('campus')->check()) {
                return route('campus.dashboard');
            }
            if (\Illuminate\Support\Facades\Auth::guard('college')->check()) {
                return route('college.dashboard');
            }
            $user = \Illuminate\Support\Facades\Auth::user();
            if ($user) {
                if ($user->isAdmin()) {
                    return session('active_department') === 'admin'
                        ? route('admin.dashboard')
                        : route('admin.panel-select');
                }
                if ($user->isStaff()) {
                    return session('active_department') === 'staff'
                        ? route('staff.dashboard')
                        : route('staff.login');
                }
                if ($user->isFinance()) {
                    return session('active_department') === 'finance'
                        ? route('finance.dashboard')
                        : route('finance.login');
                }
            }
            return route('dashboard');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Render PostgreSQL SSL drops — show a retry page instead of 500
        $exceptions->render(function (\Illuminate\Database\QueryException $e, \Illuminate\Http\Request $request) {
            if (str_contains($e->getMessage(), '08006') || str_contains($e->getMessage(), 'SSL connection has been closed')) {
                return response()->view('errors.db-retry', [], 503)->header('Retry-After', 10);
            }
            return null; // let Laravel handle other query exceptions normally
        });
    })->create();
