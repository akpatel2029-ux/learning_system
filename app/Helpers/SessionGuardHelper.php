<?php

namespace App\Helpers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SessionGuardHelper
{
    /**
     * All authentication guards defined in config/auth.php.
     */
    private static array $guards = ['web', 'campus', 'college', 'staff'];

    /**
     * Log out every guard and completely reset the session state
     * so no residual role, department, or intended URL can leak
     * into a subsequent login or panel view.
     */
    public static function logoutAllGuards(Request $request): void
    {
        foreach (self::$guards as $guard) {
            try {
                if (Auth::guard($guard)->check()) {
                    Auth::guard($guard)->logout();
                }
            } catch (\Throwable $e) {
                // Guard provider may not be initialized
            }
        }

        if ($request->hasSession()) {
            $request->session()->forget([
                'active_department',
                'impersonating_admin_id',
                'impersonating_admin_dept',
                'url.intended',
                'campus_otp_email',
                'otp_email',
            ]);
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }

    /**
     * Clear any existing authenticated session across all guards
     * before logging in a new user.
     */
    public static function prepareFreshLogin(Request $request): void
    {
        foreach (self::$guards as $guard) {
            try {
                if (Auth::guard($guard)->check()) {
                    Auth::guard($guard)->logout();
                }
            } catch (\Throwable $e) {
                // Ignore
            }
        }

        if ($request->hasSession()) {
            $request->session()->forget([
                'active_department',
                'impersonating_admin_id',
                'impersonating_admin_dept',
                'url.intended',
                'campus_otp_email',
                'otp_email',
            ]);
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }
}
