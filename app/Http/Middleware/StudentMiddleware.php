<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentMiddleware
{
    /**
     * Strictly isolate Student routes so Admin, Staff, and Finance users
     * are never rendered the Student Dashboard or student-only pages.
     */
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check()) {
            return redirect()->route('login')
                ->with('error', 'Please log in to access the Student Portal.');
        }

        $user = Auth::user();

        if ($user->isAdmin()) {
            return session('active_department') === 'admin'
                ? redirect()->route('admin.dashboard')
                : redirect()->route('admin.panel-select');
        }

        if ($user->isStaff()) {
            return session('active_department') === 'staff'
                ? redirect()->route('staff.dashboard')
                : redirect()->route('staff.login')->with('info', 'Please sign in to the Staff Portal.');
        }

        if ($user->isFinance()) {
            return session('active_department') === 'finance'
                ? redirect()->route('finance.dashboard')
                : redirect()->route('finance.login')->with('info', 'Please sign in to the Finance Portal.');
        }

        if (!$user->isStudent()) {
            Auth::logout();
            return redirect()->route('login')->with('error', 'Access denied.');
        }

        if ($user->is_blocked) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->with('error', 'Your account has been blocked. Please contact admin.');
        }

        return $next($request);
    }
}
