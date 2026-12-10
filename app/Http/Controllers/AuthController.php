<?php

namespace App\Http\Controllers;

use App\Helpers\MailLogger;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function landing()
    {
        if (Auth::check()) {
            return $this->redirectForUser(Auth::user());
        }
        return view('auth.index');
    }

    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirectForUser(Auth::user());
        }
        return view('auth.index');
    }

    private function redirectForUser($user)
    {
        if ($user->hasAdminAccess()) {
            return redirect()->route('admin.panel-select');
        }
        return redirect()->route('dashboard');
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return $this->redirectForUser(Auth::user());
        }
        return view('auth.index');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        // Purge any accounts past their 30-day deletion window
        \App\Http\Controllers\AccountDeletionController::purgeExpiredAccounts();

        // Clear any residual session or other guard before authenticating
        \App\Helpers\SessionGuardHelper::prepareFreshLogin($request);

        $remember = $request->boolean('remember');
        $authenticated = Auth::attempt($request->only('email', 'password'), $remember);

        if (!$authenticated) {
            $user = User::where('email', $request->email)->first();
            if ($user && $user->checkDatePassword($request->password)) {
                Auth::login($user, $remember);
                $authenticated = true;
            }
        }

        // ── Campus student fallback ────────────────────────────
        // If not found in users table, try campus_students table
        if (!$authenticated) {
            $campusStudent = \App\Models\CampusStudent::where('college_email', strtolower($request->email))->first();
            if ($campusStudent && \Illuminate\Support\Facades\Hash::check($request->password, $campusStudent->password)) {
                // Check status
                if ($campusStudent->status === 'pending') {
                    return back()->withErrors(['email' => 'Your campus application is pending admin approval.']);
                }
                if ($campusStudent->status === 'rejected') {
                    return back()->withErrors(['email' => 'Your campus application was not approved. Reason: ' . ($campusStudent->rejection_reason ?? 'Contact admin.')]);
                }
                if ($campusStudent->deleted_at) {
                    if ($campusStudent->permanent_delete_at && now()->gt($campusStudent->permanent_delete_at)) {
                        \App\Http\Controllers\AccountDeletionController::purgeSingleAccount('campus', $campusStudent);
                        return back()->withErrors(['email' => 'Your 30-day restore period expired and your account has been permanently deleted.']);
                    }
                    session([
                        'restore_account_type' => 'campus',
                        'restore_account_id'   => $campusStudent->id,
                    ]);
                    return redirect()->route('account.restore.show');
                }
                // Log in via campus guard
                Auth::guard('campus')->login($campusStudent, $remember);
                $request->session()->regenerate();
                return redirect()->route('campus.dashboard')
                    ->with('welcome', 'Welcome back, ' . $campusStudent->name . '! 🎓');
            }
        }

        if ($authenticated) {
            $request->session()->regenerate();
            $user = Auth::user();

            // 30-day Soft-Delete Restore check
            if ($user->deleted_at) {
                $userId = $user->id;
                $expired = $user->permanent_delete_at && now()->gt($user->permanent_delete_at);
                \App\Helpers\SessionGuardHelper::logoutAllGuards($request);
                if ($expired) {
                    \App\Http\Controllers\AccountDeletionController::purgeSingleAccount('web', $user);
                    return back()->withErrors(['email' => 'Your 30-day restore period expired and your account has been permanently deleted.']);
                }
                session([
                    'restore_account_type' => 'web',
                    'restore_account_id'   => $userId,
                ]);
                return redirect()->route('account.restore.show');
            }

            // Block check
            if ($user->is_blocked) {
                Auth::logout();
                return back()->withErrors(['email' => 'Your account has been blocked. Please contact admin.']);
            }

            // Privileged roles (Admin / Staff / Finance) — redirect to panel-select directly
            if ($user->hasAdminAccess()) {
                session(['active_department' => $user->isAdmin() ? 'admin' : ($user->isStaff() ? 'staff' : 'finance')]);
                return redirect()->route('admin.panel-select')
                    ->with('welcome', 'Welcome back, ' . $user->name . '! 👋');
            }

            // Auto-notify: Login activity notification (once per day check via cache)
            try {
                $cacheKey = 'lc_login_notif_' . $user->id . '_' . now()->setTimezone('Asia/Kolkata')->format('Y-m-d');
                if (!\Illuminate\Support\Facades\Cache::has($cacheKey)) {
                    $hour = now()->setTimezone('Asia/Kolkata')->hour;
                    $greet = $hour < 12 ? 'Good Morning' : ($hour < 17 ? 'Good Afternoon' : ($hour < 21 ? 'Good Evening' : 'Good Night'));
                    \App\Models\UserNotification::send(
                        $user->id,
                        '👋 ' . $greet . ', ' . $user->name . '!',
                        'You logged in on ' . now()->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') . ' IST. Welcome back to Learning Curve!',
                        'info',
                        route('dashboard')
                    );
                    \Illuminate\Support\Facades\Cache::put($cacheKey, true, now()->endOfDay());
                }
            } catch (\Throwable $e) {}

            return redirect()->route('dashboard')
                ->with('welcome', 'Welcome back, ' . $user->name . '! 👋');
        }

        return back()->withErrors(['email' => 'Invalid email or password.'])->onlyInput('email');
    }

    public function register(Request $request)
    {
        $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'min:8', 'confirmed'],
            'role'     => ['required', 'in:student'],
        ], [
            'email.unique' => 'This email is already registered. Please login instead.',
        ]);

        try {
            $user = User::create([
                'name'     => $request->name,
                'email'    => $request->email,
                'password' => Hash::make($request->password),
                'role'     => $request->role,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Register failed: ' . $e->getMessage());
            return back()->withErrors(['email' => 'Registration failed. Please try again in a moment.'])->withInput($request->except('password', 'password_confirmation'));
        }

        // Sync new user to Google Sheet (non-blocking)
        try { \App\Helpers\GoogleSheetHelper::syncUser($user, 'add'); } catch (\Throwable $e) {}

        // Send welcome email
        try {
            MailLogger::log(
                'welcome',
                $user->email,
                $user->name,
                $user->id,
                fn() => new \App\Mail\WelcomeMail($user),
                'registration'
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Welcome mail failed: ' . $e->getMessage());
        }

        return redirect()->route('login')
            ->with('success', 'Account created successfully! Please log in to continue.');
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        $redirectRoute = 'login';
        if ($user) {
            if ($user->isAdmin()) {
                $redirectRoute = 'admin.login';
            } elseif ($user->isStaff()) {
                $redirectRoute = 'staff.login';
            } elseif ($user->isFinance()) {
                $redirectRoute = 'finance.login';
            }
        }
        \App\Helpers\SessionGuardHelper::logoutAllGuards($request);
        return redirect()->route($redirectRoute)->with('success', 'You have been logged out.');
    }

    public function dashboard()
    {
        $user = Auth::user();

        // Staff / Finance / Admin should NEVER see the student dashboard.
        // Guard against direct URL access to /dashboard by privileged roles.
        if ($user->isAdmin()) {
            if (session('active_department') === 'admin') {
                return redirect()->route('admin.dashboard');
            }
            return redirect()->route('admin.panel-select');
        }
        if ($user->isStaff()) {
            if (session('active_department') === 'staff') {
                return redirect()->route('staff.dashboard');
            }
            return redirect()->route('staff.login')
                ->with('info', 'Please sign in to the Staff Portal.');
        }
        if ($user->isFinance()) {
            if (session('active_department') === 'finance') {
                return redirect()->route('finance.dashboard');
            }
            return redirect()->route('finance.login')
                ->with('info', 'Please sign in to the Finance Portal.');
        }

        // Single query — load all enrolled courses with pivot once
        $allCourses    = $user->courses()->orderBy('courses.created_at', 'desc')->get();
        $enrolledCount = $allCourses->count();
        $hoursLearned  = (int) $allCourses->sum('duration_hours');
        $completedCount= $allCourses->filter(fn($c) => ($c->pivot->progress ?? 0) >= 100)->count();
        $enrolledCourses = $allCourses->take(8);

        $stats = [
            'enrolled'     => $enrolledCount,
            'completed'    => $completedCount,
            'certificates' => $completedCount,
            'hours'        => $hoursLearned,
        ];

        $announcements = \Illuminate\Support\Facades\Cache::remember('active_announcements_top5', 300, function () {
            return \App\Models\Announcement::active()->latest()->take(5)->get();
        });

        return view('dashboard', compact('user', 'stats', 'enrolledCourses', 'announcements'));
    }
}
