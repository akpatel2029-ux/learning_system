<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CampusStudent;
use App\Models\ChatMessage;
use App\Models\CollegeAdmin;
use App\Models\CollegeDepartment;
use App\Models\CollegeExam;
use App\Models\CollegeExamAttempt;
use App\Models\CourseFeedback;
use App\Models\ExamResultInquiry;
use App\Models\FinanceTransaction;
use App\Models\SalaryPayment;
use App\Models\StaffChatMessage;
use App\Models\StudentFeedback;
use App\Models\TechnicalReport;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class AdminSystemController extends Controller
{
    private function safeCount(string $table, ?callable $cb = null): int
    {
        try {
            if (!Schema::hasTable($table)) return 0;
            return $cb ? (int) $cb() : (int) DB::table($table)->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    // ── 12. Main Admin: Complete Website Data Management ───────────────
    public function websiteData(Request $request)
    {
        $section = $request->input('section', 'students');
        $search  = trim((string) $request->input('search', ''));

        $counts = [
            'students'         => $this->safeCount('users', fn() => User::where('role', 'student')->count()),
            'college_students' => $this->safeCount('campus_students'),
            'colleges'         => $this->safeCount('college_admins'),
            'admins'           => $this->safeCount('users', fn() => User::where('role', 'admin')->count()),
            'staff'            => $this->safeCount('users', fn() => User::where('role', 'staff')->count()),
            'finance'          => $this->safeCount('users', fn() => User::where('role', 'finance')->count()),
            'departments'      => $this->safeCount('college_departments'),
            'exams'            => $this->safeCount('college_exams'),
            'results'          => $this->safeCount('college_exam_attempts'),
            'payments'         => $this->safeCount('salary_payments'),
            'transactions'     => $this->safeCount('finance_transactions'),
            'feedback'         => $this->safeCount('student_feedbacks') + $this->safeCount('course_feedbacks'),
            'inquiries'        => $this->safeCount('exam_result_inquiries'),
            'chats'            => $this->safeCount('staff_chat_messages') + $this->safeCount('chat_messages'),
            'activity'         => $this->safeCount('activity_logs'),
        ];

        $records = collect();
        try {
            $records = match ($section) {
                'students' => User::where('role', 'student')
                    ->when($search, fn($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                    ->latest()->take(50)->get(),
                'college_students' => CampusStudent::when($search, fn($q) => $q->where('name', 'like', "%{$search}%")->orWhere('college_email', 'like', "%{$search}%")->orWhere('college_name', 'like', "%{$search}%"))
                    ->latest()->take(50)->get(),
                'admins' => User::where('role', 'admin')->latest()->take(50)->get(),
                'staff' => User::where('role', 'staff')
                    ->when($search, fn($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                    ->latest()->take(50)->get(),
                'finance' => User::where('role', 'finance')
                    ->when($search, fn($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                    ->latest()->take(50)->get(),
                'departments' => Schema::hasTable('college_departments')
                    ? CollegeDepartment::with('college')->when($search, fn($q) => $q->where('name', 'like', "%{$search}%"))->latest()->take(50)->get()
                    : collect(),
                'exams' => Schema::hasTable('college_exams')
                    ? CollegeExam::with('college')->when($search, fn($q) => $q->where('title', 'like', "%{$search}%"))->latest()->take(50)->get()
                    : collect(),
                'results' => Schema::hasTable('college_exam_attempts')
                    ? CollegeExamAttempt::with(['exam', 'student'])->latest()->take(50)->get()
                    : collect(),
                'payments' => Schema::hasTable('salary_payments')
                    ? SalaryPayment::with('staff')->latest()->take(50)->get()
                    : collect(),
                'transactions' => Schema::hasTable('finance_transactions')
                    ? FinanceTransaction::when($search, fn($q) => $q->where('transaction_code', 'like', "%{$search}%")->orWhere('receiver_name', 'like', "%{$search}%"))->latest()->take(50)->get()
                    : collect(),
                'feedback' => Schema::hasTable('student_feedbacks')
                    ? StudentFeedback::with(['user', 'campusStudent'])->latest()->take(50)->get()
                    : collect(),
                'inquiries' => Schema::hasTable('exam_result_inquiries')
                    ? ExamResultInquiry::with(['exam', 'student'])->latest()->take(50)->get()
                    : collect(),
                'chats' => Schema::hasTable('staff_chat_messages')
                    ? StaffChatMessage::with(['sender', 'receiver'])->latest()->take(50)->get()
                    : collect(),
                'activity' => Schema::hasTable('activity_logs')
                    ? ActivityLog::with('user')->when($search, fn($q) => $q->where('action', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%"))->latest()->take(50)->get()
                    : collect(),
                default => collect(),
            };
        } catch (\Throwable $e) {
            $records = collect();
        }

        return view('admin.website-data.index', compact('counts', 'section', 'search', 'records'));
    }

    // ── 13. Main Admin: Our Technical Team (3 Developers) ──────────────
    public function technicalTeam()
    {
        $developers = [
            [
                'id'           => 'LC-DEV-001',
                'name'         => 'Pratik Savaliya',
                'photo'        => '/images/developers/pratik.jpg',
                'designation'  => 'Full Stack Developer',
                'university'   => 'LJ University',
                'semester'     => '5th Semester',
                'role'         => 'Backend Architecture, Database & Auth Security Lead',
                'responsibilities' => [
                    'Laravel Core Architecture & Multi-Guard Authentication',
                    'PostgreSQL / SQLite Schema & Query Optimization',
                    'Finance & Automatic Scheduled Payment Engine',
                ],
                'accent'       => '#059669',
                'verify_code'  => 'VERIFIED-LJ-5TH-PS01',
            ],
            [
                'id'           => 'LC-DEV-002',
                'name'         => 'Hani Boghara',
                'photo'        => '/images/developers/hani.jpg',
                'designation'  => 'Full Stack Developer',
                'university'   => 'LJ University',
                'semester'     => '5th Semester',
                'role'         => 'Frontend UI/UX, Responsive Design & Student Portals',
                'responsibilities' => [
                    'Modern Responsive Blade + Tailwind UI/UX',
                    'College & Campus Student Dashboards & ID Cards',
                    'Real-Time Team Chat & AI Assistant Interfaces',
                ],
                'accent'       => '#4f46e5',
                'verify_code'  => 'VERIFIED-LJ-5TH-HB02',
            ],
            [
                'id'           => 'LC-DEV-003',
                'name'         => 'Arpit Kalathiya',
                'photo'        => '/images/developers/arpit.jpg',
                'designation'  => 'Full Stack Developer',
                'university'   => 'LJ University',
                'semester'     => '5th Semester',
                'role'         => 'System Integration, Exam Engine & Testing Lead',
                'responsibilities' => [
                    'Online Exam Timer, Auto-Submit & Result Release System',
                    'PDF / Export Pipelines & Mail Automation',
                    'System Monitoring, Error Diagnostics & QA',
                ],
                'accent'       => '#7c3aed',
                'verify_code'  => 'VERIFIED-LJ-5TH-AK03',
            ],
        ];

        return view('admin.tech-team.index', compact('developers'));
    }

    // ── 14. Main Admin & Tech Team: Advanced Technical Dashboard ────────
    public function techDashboard(Request $request)
    {
        $driver = DB::getDriverName();

        // List all database tables + row counts
        $tables = [];
        try {
            $tableNames = match ($driver) {
                'pgsql' => array_column(DB::select("SELECT tablename FROM pg_tables WHERE schemaname='public' ORDER BY tablename"), 'tablename'),
                'sqlite' => array_column(DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name"), 'name'),
                default => array_map('current', array_map('get_object_vars', DB::select("SHOW TABLES"))),
            };
            foreach ($tableNames as $t) {
                $tables[] = [
                    'name' => $t,
                    'rows' => $this->safeCount($t),
                ];
            }
        } catch (\Throwable $e) {
            $tables = [];
        }

        // Inspect selected table structure
        $selectedTable = $request->input('table');
        $tableColumns = [];
        if ($selectedTable && Schema::hasTable($selectedTable)) {
            try {
                $tableColumns = Schema::getColumns($selectedTable);
            } catch (\Throwable $e) {
                $tableColumns = [];
            }
        }

        // Code structure stats
        $codeStats = [
            'controllers' => count(glob(app_path('Http/Controllers/*.php')) ?: []),
            'models'      => count(glob(app_path('Models/*.php')) ?: []),
            'middlewares' => count(glob(app_path('Http/Middleware/*.php')) ?: []),
            'migrations'  => count(glob(database_path('migrations/*.php')) ?: []),
            'routes'      => count(Route::getRoutes()),
            'views'       => $this->countViews(resource_path('views')),
        ];

        // Server & environment metrics
        $server = [
            'php_version'     => PHP_VERSION,
            'laravel_version' => app()->version(),
            'os'              => PHP_OS_FAMILY . ' (' . php_uname('s') . ')',
            'app_env'         => config('app.env'),
            'app_debug'       => config('app.debug') ? 'Enabled' : 'Disabled',
            'db_driver'       => strtoupper($driver),
            'cache_driver'    => config('cache.default'),
            'session_driver'  => config('session.driver'),
            'memory_mb'       => round(memory_get_usage(true) / 1048576, 2),
            'disk_free_gb'    => @disk_free_space(base_path()) ? round(disk_free_space(base_path()) / 1073741824, 2) : 'N/A',
        ];

        // Recent logs
        $logLines = [];
        $logFile = storage_path('logs/laravel.log');
        if (file_exists($logFile)) {
            $allLines = @file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            $logLines = array_slice($allLines, -50);
        }

        // Recent technical activity & reports
        $recentActivity = $this->safeCount('activity_logs')
            ? ActivityLog::with('user')->latest()->take(15)->get()
            : collect();
        $techReportsCount = $this->safeCount('technical_reports');

        // Sample routes / API endpoints
        $apiRoutes = collect(Route::getRoutes())
            ->filter(fn($r) => str_contains($r->uri(), 'api') || str_contains($r->uri(), 'poll') || str_contains($r->uri(), 'ai-chat') || str_contains($r->uri(), 'scheduled'))
            ->take(25)
            ->map(fn($r) => [
                'methods' => implode('|', array_diff($r->methods(), ['HEAD'])),
                'uri'     => '/' . ltrim($r->uri(), '/'),
                'name'    => $r->getName() ?? '-',
            ]);

        return view('admin.tech-dashboard.index', compact(
            'tables', 'selectedTable', 'tableColumns', 'codeStats',
            'server', 'logLines', 'recentActivity', 'techReportsCount', 'apiRoutes'
        ));
    }

    private function countViews(string $dir): int
    {
        if (!is_dir($dir)) return 0;
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir));
        $count = 0;
        foreach ($it as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
                $count++;
            }
        }
        return $count;
    }

    // ── Live Website Code Explorer (Technical Team & Main Admin) ────────
    public function liveCode(Request $request)
    {
        $allowedRoots = [
            'app/Http/Controllers'   => app_path('Http/Controllers'),
            'app/Http/Middleware'    => app_path('Http/Middleware'),
            'app/Models'             => app_path('Models'),
            'app/Mail'               => app_path('Mail'),
            'app/Helpers'            => app_path('Helpers'),
            'app/Console/Commands'   => app_path('Console/Commands'),
            'routes'                 => base_path('routes'),
            'resources/views'        => resource_path('views'),
            'resources/apps-script'  => resource_path('apps-script'),
            'database/migrations'    => database_path('migrations'),
            'config'                 => config_path(),
            'docker'                 => base_path('docker'),
            'public'                 => public_path(),
        ];

        // Filter out non-existent dirs
        $allowedRoots = array_filter($allowedRoots, fn($d) => is_dir($d));

        $files = [];
        foreach ($allowedRoots as $prefix => $dir) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if (!$file->isFile()) continue;
                $ext = strtolower($file->getExtension());
                if (!in_array($ext, ['php', 'js', 'css', 'json', 'md', 'yaml', 'yml', 'sh', 'env', 'txt', 'gs', 'blade'])) continue;
                // Skip compiled/cache files in public/build
                $abs = str_replace('\\', '/', $file->getPathname());
                if (str_contains($abs, '/public/build/') || str_contains($abs, '/public/storage/')) continue;
                $rel = str_replace('\\', '/', $prefix . '/' . ltrim(substr($file->getPathname(), strlen($dir)), '\\/'));
                $files[] = [
                    'path' => $rel,
                    'size' => $file->getSize(),
                    'ext'  => $ext,
                ];
            }
        }
        usort($files, fn($a, $b) => strcmp($a['path'], $b['path']));

        $selectedPath = $request->input('file', 'routes/web.php');
        $fileContent  = '';
        $fileMeta     = null;

        $baseReal = realpath(base_path());
        $candidate = realpath(base_path($selectedPath));

        $isAllowed = false;
        if ($candidate && $baseReal && str_starts_with($candidate, $baseReal) && is_file($candidate)) {
            $norm = str_replace('\\', '/', ltrim(substr($candidate, strlen($baseReal)), '\\/'));
            foreach (array_keys($allowedRoots) as $prefix) {
                if (str_starts_with($norm, $prefix . '/') || $norm === $prefix) {
                    $isAllowed = true;
                    $selectedPath = $norm;
                    break;
                }
            }
        }

        if ($isAllowed) {
            $raw = @file_get_contents($candidate);
            $fileContent = $raw !== false ? $raw : 'Unable to read file.';
            $fileMeta = [
                'size'     => filesize($candidate),
                'modified' => date('d M Y, h:i A', filemtime($candidate)),
                'lines'    => substr_count($fileContent, "\n") + 1,
            ];
        }

        return view('admin.tech-dashboard.live-code', compact('files', 'selectedPath', 'fileContent', 'fileMeta'));
    }

    // ── Trigger Full Google Sheets Sync (A to Z) ─────────────────────────
    public function syncSheetsNow()
    {
        try {
            $results = \App\Helpers\GoogleSheetHelper::syncFullDB();
            $summary = collect($results)->map(fn($cnt, $k) => "{$k}: {$cnt}")->implode(', ');
            return back()->with('success', "✅ All databases synced to Google Sheets! ({$summary})");
        } catch (\Throwable $e) {
            return back()->with('error', 'Google Sheets sync failed: ' . $e->getMessage());
        }
    }
}
