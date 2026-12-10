<?php

namespace App\Http\Controllers;

use App\Helpers\ActivityLogger;
use App\Helpers\SessionGuardHelper;
use App\Models\CampusStudent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class AccountDeletionController extends Controller
{
    /**
     * Self-delete for normal student (web guard).
     */
    public function deleteWebAccount(Request $request)
    {
        $user = Auth::user();
        abort_unless($user && $user->isStudent(), 403, 'Only student accounts can be self-deleted.');

        $request->validate([
            'password' => 'required|string',
        ]);

        if (!Hash::check($request->password, $user->password)) {
            return back()->withErrors(['delete_password' => 'Incorrect password. Account deletion cancelled.']);
        }

        $user->update([
            'deleted_at'          => now(),
            'permanent_delete_at' => now()->addDays(30),
        ]);

        ActivityLogger::log('account.scheduled_delete', 'User', $user->id, $user->name, 'Scheduled for permanent deletion in 30 days');

        SessionGuardHelper::logoutAllGuards($request);

        return redirect()->route('login')
            ->with('success', 'Your account has been deleted. You have 30 days to restore it by logging back in before permanent removal.');
    }

    /**
     * Self-delete for college student (campus guard).
     */
    public function deleteCampusAccount(Request $request)
    {
        $student = Auth::guard('campus')->user();
        abort_unless($student, 403);

        $request->validate([
            'password' => 'required|string',
        ]);

        if (!Hash::check($request->password, $student->password)) {
            return back()->withErrors(['delete_password' => 'Incorrect password. Account deletion cancelled.']);
        }

        $student->update([
            'deleted_at'          => now(),
            'permanent_delete_at' => now()->addDays(30),
        ]);

        SessionGuardHelper::logoutAllGuards($request);

        return redirect()->route('campus.login')
            ->with('success', 'Your college account has been deleted. You have 30 days to restore it by logging back in.');
    }

    /**
     * Show Restore Account page when a soft-deleted user logs in within 30 days.
     */
    public function showRestore(Request $request)
    {
        $type = session('restore_account_type');
        $id   = session('restore_account_id');

        if (!$type || !$id) {
            return redirect()->route('login');
        }

        $account = $type === 'campus' ? CampusStudent::find($id) : User::find($id);
        if (!$account || !$account->deleted_at) {
            return redirect()->route('login');
        }

        $daysLeft = max(0, (int) now()->diffInDays($account->permanent_delete_at, false));

        return view('auth.restore-account', compact('account', 'type', 'daysLeft'));
    }

    /**
     * Restore a soft-deleted account within the 30-day window.
     */
    public function restore(Request $request)
    {
        $type = session('restore_account_type');
        $id   = session('restore_account_id');

        if (!$type || !$id) {
            return redirect()->route('login')->with('error', 'Restore session expired.');
        }

        $account = $type === 'campus' ? CampusStudent::find($id) : User::find($id);
        if (!$account || !$account->deleted_at) {
            return redirect()->route('login');
        }

        if ($account->permanent_delete_at && now()->gt($account->permanent_delete_at)) {
            self::purgeSingleAccount($type, $account);
            session()->forget(['restore_account_type', 'restore_account_id']);
            return redirect()->route($type === 'campus' ? 'campus.login' : 'login')
                ->with('error', 'Your 30-day restore period has expired and your data has been permanently deleted.');
        }

        $account->update([
            'deleted_at'          => null,
            'permanent_delete_at' => null,
        ]);

        session()->forget(['restore_account_type', 'restore_account_id']);

        if ($type === 'campus') {
            Auth::guard('campus')->login($account);
            $request->session()->regenerate();
            return redirect()->route('campus.dashboard')->with('success', 'Welcome back! Your account has been restored.');
        }

        Auth::login($account);
        $request->session()->regenerate();
        return redirect()->route('dashboard')->with('success', 'Welcome back! Your account has been restored.');
    }

    /**
     * Permanently delete all accounts past their 30-day window.
     */
    public static function purgeExpiredAccounts(): int
    {
        $purged = 0;
        try {
            if (Schema::hasTable('users') && Schema::hasColumn('users', 'permanent_delete_at')) {
                $expiredUsers = User::whereNotNull('deleted_at')
                    ->where('permanent_delete_at', '<=', now())
                    ->get();
                foreach ($expiredUsers as $u) {
                    self::purgeSingleAccount('web', $u);
                    $purged++;
                }
            }

            if (Schema::hasTable('campus_students') && Schema::hasColumn('campus_students', 'permanent_delete_at')) {
                $expiredCampus = CampusStudent::whereNotNull('deleted_at')
                    ->where('permanent_delete_at', '<=', now())
                    ->get();
                foreach ($expiredCampus as $cs) {
                    self::purgeSingleAccount('campus', $cs);
                    $purged++;
                }
            }
        } catch (\Throwable $e) {
            // Safe no-op if columns not migrated yet
        }
        return $purged;
    }

    public static function purgeSingleAccount(string $type, $account): void
    {
        DB::transaction(function () use ($type, $account) {
            if ($type === 'campus') {
                if (Schema::hasTable('campus_enrollments')) {
                    DB::table('campus_enrollments')->where('campus_student_id', $account->id)->delete();
                }
                if (Schema::hasTable('college_exam_attempts')) {
                    $attemptIds = DB::table('college_exam_attempts')->where('campus_student_id', $account->id)->pluck('id');
                    if ($attemptIds->isNotEmpty() && Schema::hasTable('college_exam_answers')) {
                        DB::table('college_exam_answers')->whereIn('attempt_id', $attemptIds)->delete();
                    }
                    DB::table('college_exam_attempts')->where('campus_student_id', $account->id)->delete();
                }
                if (Schema::hasTable('exam_result_inquiries')) {
                    DB::table('exam_result_inquiries')->where('campus_student_id', $account->id)->delete();
                }
                if (Schema::hasTable('student_feedbacks')) {
                    DB::table('student_feedbacks')->where('campus_student_id', $account->id)->delete();
                }
                $account->delete();
                return;
            }

            // Web user permanent cleanup
            foreach (['course_user', 'task_submissions', 'user_notifications', 'support_tickets', 'chat_messages', 'student_feedbacks', 'course_feedbacks'] as $tbl) {
                if (Schema::hasTable($tbl)) {
                    DB::table($tbl)->where('user_id', $account->id)->delete();
                }
            }
            $account->delete();
        });
    }
}
