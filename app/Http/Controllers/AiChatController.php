<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AiChatController extends Controller
{
    /**
     * Route the query to the correct role-aware brain.
     * Guards: web (student/staff/admin/finance), college, campus
     */
    public function ask(Request $request)
    {
        $request->validate(['message' => 'required|string|max:1000']);
        $q = trim($request->message);

        // Detect which guard is active
        if (Auth::guard('campus')->check()) {
            $result = $this->campusBrain($q, Auth::guard('campus')->user());
        } elseif (Auth::guard('college')->check()) {
            $result = $this->collegeBrain($q, Auth::guard('college')->user());
        } elseif (Auth::check()) {
            $user = Auth::user();
            $result = match (true) {
                $user->isAdmin()   => $this->adminBrain($q, $user),
                $user->isStaff()   => $this->staffBrain($q, $user),
                $user->isFinance() => $this->financeBrain($q, $user),
                default            => $this->studentBrain($q, $user),
            };
        } else {
            $result = $this->guestBrain($q);
        }

        return response()->json([
            'ok'            => true,
            'reply'         => $result['reply'],
            'suggest_agent' => $result['suggest_agent'] ?? false,
            'quick_actions' => $result['quick_actions'] ?? [],
        ]);
    }

    // ══════════════════════════════════════════════════════════════
    //  STUDENT BRAIN
    // ══════════════════════════════════════════════════════════════
    private function studentBrain(string $q, $user): array
    {
        $name = $user->name;

        if ($this->matches($q, 'hi|hello|hey|namaste|greetings')) {
            return $this->reply(
                "Hi **{$name}**! I'm your Learning Curve AI assistant.\n\nI can help you with courses, assignments, certificates, progress tracking, support tickets, and your personal data export. What would you like to do?",
                [
                    ['label' => 'My Progress',       'prompt' => 'Show my course progress'],
                    ['label' => 'Browse Courses',     'url'    => route('courses.public')],
                    ['label' => 'Demo Certificates',  'url'    => route('certificates.demo')],
                    ['label' => 'Talk to Support',    'action' => 'connect_agent'],
                ]
            );
        }

        if ($this->matches($q, 'progress|my course|enrolled|learning|hours|analytics|snapshot')) {
            $courses = $user->courses;
            $count = $courses->count();
            $completed = $courses->filter(fn($c) => ($c->pivot->progress ?? 0) >= 100)->count();
            $lines = "You are enrolled in **{$count} course(s)** with **{$completed} completed**.\n\n";
            foreach ($courses->take(4) as $c) {
                $p = $c->pivot->progress ?? 0;
                $lines .= "• **{$c->title}**: {$p}%\n";
            }
            return $this->reply($lines . "\nOpen the Progress Tracker for detailed analytics.", [
                ['label' => 'Progress Tracker', 'url' => route('progress.index')],
                ['label' => 'My Courses',        'url' => route('courses.mine')],
            ]);
        }

        if ($this->matches($q, 'certificate|cert|graduation|100%|completed course|earn cert')) {
            return $this->reply(
                "**Certificates on Learning Curve**\n\n• You automatically earn an official **Certificate of Achievement** when your course progress reaches 100%.\n• Progress increases as instructors grade your submitted assignments.\n• View and download all your certificates from **My Courses**.\n• You can also explore **Demo Certificates** for sample designs anytime.",
                [
                    ['label' => 'My Courses & Certs', 'url' => route('courses.mine')],
                    ['label' => 'Demo Certificates',  'url' => route('certificates.demo')],
                ]
            );
        }

        if ($this->matches($q, 'assignment|task|submit|upload|grade|score|marks|homework')) {
            return $this->reply(
                "**Assignments & Tasks**\n\n• Find all your pending and completed assignments under **Assignments** in the sidebar.\n• Submit answers as text or upload a file (PDF/ZIP, max 10 MB).\n• Once graded by your instructor, your course progress score updates automatically.",
                [['label' => 'View Assignments', 'url' => route('tasks.index')]]
            );
        }

        if ($this->matches($q, 'course|courses|catalog|browse|available|subjects|lesson|video')) {
            $courses = Course::published()->latest()->take(5)->get();
            $list = "**Published Courses on Learning Curve**\n\n";
            foreach ($courses as $c) {
                $list .= "• **{$c->title}** — {$c->category}, {$c->level}\n";
            }
            return $this->reply($list . "\nEnroll in any course from the catalog — all courses are free!", [
                ['label' => 'Browse All Courses', 'url' => route('courses.public')],
                ['label' => 'My Enrolled Courses','url' => route('courses.mine')],
            ]);
        }

        if ($this->matches($q, 'data|download|export|pdf report|my data|sheet|receive on mail')) {
            return $this->reply(
                "**Personal Data Export**\n\nExport your complete learning report (profile, courses, progress, submissions, certificates) as a PDF.\n\n• **Download** — instant PDF download.\n• **Email** — sent directly to {$user->email} with PDF attachment.",
                [
                    ['label' => 'Download PDF',      'url'    => route('profile.data.download')],
                    ['label' => 'Email My Data',      'action' => 'email_data'],
                    ['label' => 'Profile Settings',   'url'    => route('profile')],
                ]
            );
        }

        if ($this->matches($q, 'password|security|otp|forgot|reset|date password|profile|setting')) {
            return $this->reply(
                "**Security & Profile Settings**\n\n• Update your name and account details under **Profile**.\n• Set up **Date-Password** protection — configure a secondary password for any day of the month (1-31) for extra security.\n• Reset your password anytime via **Forgot Password** on the login page.",
                [['label' => 'Profile & Security', 'url' => route('profile')]]
            );
        }

        if ($this->matches($q, 'ticket|helpdesk|complaint|issue|bug|problem|support ticket|help center')) {
            return $this->reply(
                "**Help Center & Support Tickets**\n\n• Open a support ticket from the **Help Center**.\n• Choose a category: Course, Payment, Technical, Account, or Assignment.\n• Our team responds within 24 hours directly on your ticket thread.",
                [
                    ['label' => 'Open Help Ticket', 'url' => route('help.index')],
                    ['label' => 'Chat with Agent',  'action' => 'connect_agent'],
                ]
            );
        }

        if ($this->matches($q, 'agent|human|staff|talk|contact|live chat|chat|support')) {
            return $this->reply(
                "**Connect to Live Support**\n\nOur support team is available for live 1-on-1 chat. Click below to connect instantly.",
                [
                    ['label' => 'Connect to Live Agent', 'action' => 'connect_agent'],
                    ['label' => 'Raise Support Ticket',  'url'    => route('help.index')],
                ],
                true
            );
        }

        // Fallback
        $total = Course::published()->count();
        return $this->reply(
            "I'm your **Learning Curve AI** — trained on all LMS student features.\n\nWe have **{$total} active courses**, assignments, PDF certificates, demo certificates, date-passwords, live support chat, and email data exports. What can I help you with?",
            [
                ['label' => 'Browse Courses',    'url'    => route('courses.public')],
                ['label' => 'My Progress',        'url'    => route('progress.index')],
                ['label' => 'Demo Certificates',  'url'    => route('certificates.demo')],
                ['label' => 'Talk to Support',    'action' => 'connect_agent'],
            ],
            true
        );
    }

    // ══════════════════════════════════════════════════════════════
    //  ADMIN BRAIN
    // ══════════════════════════════════════════════════════════════
    private function adminBrain(string $q, $user): array
    {
        if ($this->matches($q, 'hi|hello|hey')) {
            return $this->reply(
                "Hi **{$user->name}**! I'm your **Admin AI Assistant**.\n\nI can help you with user management, courses, analytics, campus/college management, staff, finance exports, announcements, support tickets, and system settings.",
                [
                    ['label' => 'User Management',  'url' => route('admin.users')],
                    ['label' => 'Analytics',         'url' => route('admin.analytics')],
                    ['label' => 'Campus Program',    'url' => route('admin.campus.index')],
                    ['label' => 'Colleges',          'url' => route('admin.colleges.index')],
                ]
            );
        }

        if ($this->matches($q, 'user|students|block|unblock|delete user|manage user|impersonate')) {
            return $this->reply(
                "**User Management**\n\n• View, search, filter, and manage all users from the Users panel.\n• Block/unblock users instantly — blocked users cannot log in.\n• Delete users individually or in bulk.\n• Impersonate any student to see their view directly.\n• Change roles: Student, Instructor, Staff, Finance.",
                [
                    ['label' => 'Manage Users', 'url' => route('admin.users')],
                    ['label' => 'Enrollments',  'url' => route('admin.enrollments')],
                ]
            );
        }

        if ($this->matches($q, 'course|publish|create course|lesson|video|task|assignment')) {
            return $this->reply(
                "**Course & Content Management**\n\n• Create and publish courses with video links (YouTube/direct), thumbnails, categories, and levels.\n• Add tasks/assignments to each course — students submit and instructors grade them.\n• Publish or unpublish courses with one click.\n• View enrollments per course from the Courses panel.",
                [
                    ['label' => 'Manage Courses', 'url' => route('admin.courses')],
                    ['label' => 'Create Course',   'url' => route('admin.courses.create')],
                ]
            );
        }

        if ($this->matches($q, 'campus|campus student|college student|domain')) {
            return $this->reply(
                "**Campus Learning Program**\n\n• Manage college student registrations — approve or reject applications.\n• Add/remove allowed email domains (e.g. @lju.ac.in).\n• View per-college enrollment analytics.\n• Campus students get access to free courses after approval.",
                [
                    ['label' => 'Campus Dashboard', 'url' => route('admin.campus.index')],
                    ['label' => 'Campus Students',   'url' => route('admin.campus.students')],
                    ['label' => 'Manage Domains',    'url' => route('admin.campus.domains')],
                ]
            );
        }

        if ($this->matches($q, 'college|institute|college admin|exam')) {
            return $this->reply(
                "**College Institute Management**\n\n• Create college admin accounts and set their status (active/pending/inactive).\n• Each college admin manages their own students and can create/publish exams.\n• View student count per college — counts update in real time.",
                [
                    ['label' => 'Manage Colleges', 'url' => route('admin.colleges.index')],
                    ['label' => 'Add College',      'url' => route('admin.colleges.create')],
                ]
            );
        }

        if ($this->matches($q, 'staff|hire|staff management|salary|work log')) {
            return $this->reply(
                "**Staff Management**\n\n• Create staff accounts with positions, salary rates, and joining dates.\n• Monitor daily clock-in/clock-out attendance from the Admin Attendance panel.\n• Finance team handles salary processing based on days present.",
                [
                    ['label' => 'Staff Roster',    'url' => route('admin.staff.index')],
                    ['label' => 'Add Staff',        'url' => route('admin.staff.create')],
                    ['label' => 'Attendance',       'url' => route('admin.attendance.index')],
                ]
            );
        }

        if ($this->matches($q, 'analytic|report|chart|growth|enrollment|mail sent|activity')) {
            return $this->reply(
                "**Analytics & Reports**\n\n• View platform-wide analytics: user growth, enrollment trends, mail activity, top courses, role distribution.\n• Export the complete master data sheet (all users, courses, finance, campus) to email.\n• Activity logs track every admin action with timestamps.",
                [
                    ['label' => 'Analytics Dashboard', 'url' => route('admin.analytics')],
                    ['label' => 'Activity Logs',        'url' => route('admin.activity-logs')],
                    ['label' => 'Email Master Export',  'url' => route('admin.dashboard')],
                ]
            );
        }

        if ($this->matches($q, 'announcement|notice|broadcast|notify')) {
            return $this->reply(
                "**Announcements**\n\n• Create platform-wide announcements that appear on all student dashboards.\n• Set active/inactive status and expiry.\n• Target all users instantly.",
                [['label' => 'Manage Announcements', 'url' => route('admin.announcements')]]
            );
        }

        if ($this->matches($q, 'support|ticket|help|complaint')) {
            return $this->reply(
                "**Support Tickets**\n\n• View all student support tickets — filter by status, priority, and category.\n• Reply directly on ticket threads and update statuses.\n• Transfer tickets to specific staff members.",
                [['label' => 'Support Tickets', 'url' => route('admin.support.index')]]
            );
        }

        if ($this->matches($q, 'setting|maintenance|mail config|system')) {
            return $this->reply(
                "**System Settings**\n\n• Toggle maintenance mode (redirects all users to a maintenance page).\n• Update site name, tagline, and system configurations.\n• Mail logs show every email sent — success/failure, recipient, timestamp.",
                [
                    ['label' => 'Settings',   'url' => route('admin.settings')],
                    ['label' => 'Mail Logs',   'url' => route('admin.mail-logs')],
                ]
            );
        }

        return $this->reply(
            "**Admin AI — Learning Curve**\n\nI can assist with users, courses, campus, college institutes, staff, analytics, announcements, support tickets, finance exports, system settings, and activity logs.\n\nWhat do you need help with?",
            [
                ['label' => 'Main Dashboard',   'url' => route('admin.dashboard')],
                ['label' => 'Campus Program',   'url' => route('admin.campus.index')],
                ['label' => 'Analytics',         'url' => route('admin.analytics')],
            ]
        );
    }

    // ══════════════════════════════════════════════════════════════
    //  STAFF BRAIN
    // ══════════════════════════════════════════════════════════════
    private function staffBrain(string $q, $user): array
    {
        if ($this->matches($q, 'hi|hello|hey')) {
            return $this->reply(
                "Hi **{$user->name}**! I'm your **Staff AI Assistant**.\n\nI can help you with attendance, support tickets, live chat, tech reports, salary, and the game zone.",
                [
                    ['label' => 'My Dashboard',      'url' => route('staff.dashboard')],
                    ['label' => 'Support Tickets',    'url' => route('staff.tickets.index')],
                    ['label' => 'Calendar',           'url' => route('staff.calendar')],
                ]
            );
        }

        if ($this->matches($q, 'attendance|clock in|clock out|present|work session|check in')) {
            return $this->reply(
                "**Attendance & Work Sessions**\n\n• Click **Clock In** on your dashboard when you start work.\n• Click **Clock Out** to end the session — your hours are logged automatically.\n• Mark yourself present for the day using the **Mark Present** button.\n• The Finance team uses your attendance to calculate your monthly salary.",
                [['label' => 'Staff Dashboard', 'url' => route('staff.dashboard')]]
            );
        }

        if ($this->matches($q, 'salary|pay|payment|earning|my salary')) {
            return $this->reply(
                "**Salary Information**\n\n• Your salary is calculated by the Finance Department based on days present each month.\n• Once processed, you receive a salary receipt via email.\n• Contact the Finance team or Main Admin for any salary queries.\n• Bank account details can be updated from your Staff Dashboard.",
                [['label' => 'Staff Dashboard', 'url' => route('staff.dashboard')]]
            );
        }

        if ($this->matches($q, 'ticket|support|complaint|help center|reply ticket')) {
            return $this->reply(
                "**Support Tickets**\n\n• View all tickets assigned to you or unassigned from the Tickets panel.\n• Reply to student queries and update ticket statuses.\n• Transfer tickets to other staff or admin if needed.",
                [['label' => 'My Tickets', 'url' => route('staff.tickets.index')]]
            );
        }

        if ($this->matches($q, 'chat|live chat|student chat')) {
            return $this->reply(
                "**Live Chat**\n\nYou can handle live student chat sessions from the Chat panel. Students can connect with you in real-time for quick support.",
                [['label' => 'Live Chat', 'url' => route('staff.chat.index')]]
            );
        }

        if ($this->matches($q, 'technical|tech report|bug report|issue')) {
            return $this->reply(
                "**Technical Reports**\n\n• View bug reports and technical issues submitted by students.\n• Update status: Pending → In Progress → Solved.\n• Add notes visible to the student on their report page.",
                [['label' => 'Tech Reports', 'url' => route('staff.tech.index')]]
            );
        }

        if ($this->matches($q, 'game|game zone|chess|play')) {
            return $this->reply(
                "**Staff Game Zone**\n\nTake a break and challenge your colleagues to a game of Chess in the Staff Game Zone. Available during work hours!",
                [['label' => 'Game Zone', 'url' => route('staff.gamezone.lobby')]]
            );
        }

        if ($this->matches($q, 'holiday|calendar|schedule|leave')) {
            return $this->reply(
                "**Staff Calendar & Holidays**\n\nView the official holiday schedule and your work calendar from the Staff Calendar section.",
                [['label' => 'Staff Calendar', 'url' => route('staff.calendar')]]
            );
        }

        return $this->reply(
            "**Staff AI — Learning Curve**\n\nI can assist with attendance, salary, support tickets, live chat, tech reports, game zone, and calendar.\n\nWhat do you need?",
            [
                ['label' => 'Staff Dashboard',  'url' => route('staff.dashboard')],
                ['label' => 'Support Tickets',   'url' => route('staff.tickets.index')],
            ]
        );
    }

    // ══════════════════════════════════════════════════════════════
    //  FINANCE BRAIN
    // ══════════════════════════════════════════════════════════════
    private function financeBrain(string $q, $user): array
    {
        if ($this->matches($q, 'hi|hello|hey')) {
            return $this->reply(
                "Hi **{$user->name}**! I'm your **Finance AI Assistant**.\n\nI can help you with salary payments, transactions, bank accounts, scheduled payments, finance reports, and budget management.",
                [
                    ['label' => 'Finance Dashboard', 'url' => route('finance.dashboard')],
                    ['label' => 'History',            'url' => route('finance.history')],
                    ['label' => 'Reports',            'url' => route('finance.report')],
                ]
            );
        }

        if ($this->matches($q, 'salary|pay staff|process salary|pay|payment')) {
            return $this->reply(
                "**Salary Payments**\n\n• Select a staff member from the Finance Dashboard to view their attendance and calculate salary.\n• Days present × daily rate = salary amount.\n• Confirm and process payment — the staff member receives a receipt via email instantly.\n• All salary transactions appear in the transaction history.",
                [['label' => 'Finance Dashboard', 'url' => route('finance.dashboard')]]
            );
        }

        if ($this->matches($q, 'transaction|history|transfer|income|expense|receipt')) {
            return $this->reply(
                "**Transaction History**\n\n• View all transactions: salary payments, deposits, transfers, client payments, and expenses.\n• Filter by type, date range, and status.\n• Export the complete finance sheet to email (Google Sheets format).",
                [
                    ['label' => 'Transaction History', 'url' => route('finance.history')],
                    ['label' => 'Export Sheet',         'url' => route('finance.dashboard')],
                ]
            );
        }

        if ($this->matches($q, 'scheduled|auto payment|recurring|schedule')) {
            return $this->reply(
                "**Scheduled Payments**\n\n• Set up recurring payments that run automatically on a specified day of the month.\n• Name, amount, recipient, day, and category are configurable.\n• Enable/disable or delete scheduled payments anytime.\n• Run all pending scheduled payments manually with one click.",
                [['label' => 'Finance Dashboard', 'url' => route('finance.dashboard')]]
            );
        }

        if ($this->matches($q, 'report|budget|balance|account|bank')) {
            return $this->reply(
                "**Finance Reports & Budgets**\n\n• View the main bank account balance — opening balance is ₹2,00,000.\n• Monthly report shows income vs. expenses with category breakdown.\n• Budget tracker for different expense categories.",
                [
                    ['label' => 'Finance Report', 'url' => route('finance.report')],
                    ['label' => 'Budgets',          'url' => route('finance.budgets')],
                ]
            );
        }

        return $this->reply(
            "**Finance AI — Learning Curve**\n\nI can assist with salary processing, transaction history, scheduled payments, reports, budgets, and finance exports.\n\nWhat do you need?",
            [
                ['label' => 'Finance Dashboard', 'url' => route('finance.dashboard')],
                ['label' => 'Reports',            'url' => route('finance.report')],
            ]
        );
    }

    // ══════════════════════════════════════════════════════════════
    //  COLLEGE ADMIN BRAIN
    // ══════════════════════════════════════════════════════════════
    private function collegeBrain(string $q, $college): array
    {
        $name = $college->college_name;

        if ($this->matches($q, 'hi|hello|hey')) {
            return $this->reply(
                "Hi! I'm the **{$name} AI Assistant** on Learning Curve.\n\nI can help you manage students, create exams, publish results, and update your college profile.",
                [
                    ['label' => 'College Dashboard', 'url' => route('college.dashboard')],
                    ['label' => 'Manage Students',    'url' => route('college.students')],
                    ['label' => 'Exams',              'url' => route('college.exams')],
                ]
            );
        }

        if ($this->matches($q, 'student|add student|import|csv|approve|reject')) {
            return $this->reply(
                "**Student Management — {$name}**\n\n• Add students manually or bulk-import via CSV.\n• Approve or reject self-registered applications.\n• Edit student details, enroll them into courses, or remove them.\n• Imported students automatically get a welcome email with login credentials.",
                [
                    ['label' => 'Students Panel', 'url' => route('college.students')],
                ]
            );
        }

        if ($this->matches($q, 'exam|create exam|question|mcq|live|schedule|result|publish')) {
            return $this->reply(
                "**Exam Management — {$name}**\n\n• Create exams with MCQ, Fill-in-the-blank, and Descriptive questions.\n• Set date, time, and duration — the exam goes live automatically at the scheduled time.\n• After the exam closes, all in-progress attempts are auto-submitted and graded.\n• Click **Publish Results** to make scores visible to students — they receive an email notification.",
                [
                    ['label' => 'All Exams',    'url' => route('college.exams')],
                    ['label' => 'Create Exam',   'url' => route('college.exams.create')],
                ]
            );
        }

        if ($this->matches($q, 'course|enroll student|course access')) {
            return $this->reply(
                "**Course Enrollment**\n\nYou can enroll individual students into specific Learning Curve courses directly from their profile page. Go to Students → Select student → Courses.",
                [['label' => 'Students Panel', 'url' => route('college.students')]]
            );
        }

        if ($this->matches($q, 'profile|logo|contact|update college')) {
            return $this->reply(
                "**College Profile**\n\nUpdate your college name, contact person, phone, address, website, and logo. Your logo appears on official exam result cards sent to students.",
                [['label' => 'College Profile', 'url' => route('college.profile')]]
            );
        }

        return $this->reply(
            "**College Admin AI — {$name}**\n\nI can assist with student management, exam creation, result publishing, course enrollment, and college profile settings.\n\nWhat do you need?",
            [
                ['label' => 'Dashboard',         'url' => route('college.dashboard')],
                ['label' => 'Students',           'url' => route('college.students')],
                ['label' => 'Exams',              'url' => route('college.exams')],
            ]
        );
    }

    // ══════════════════════════════════════════════════════════════
    //  CAMPUS STUDENT BRAIN
    // ══════════════════════════════════════════════════════════════
    private function campusBrain(string $q, $student): array
    {
        $name = $student->name;
        $college = $student->college_name ?? 'your college';

        if ($this->matches($q, 'hi|hello|hey|namaste')) {
            return $this->reply(
                "Hi **{$name}**! I'm your **College Student AI Assistant** for **{$college}**.\n\nI can help you with your Digital College ID Card, upcoming & live exams, result inquiries, feedback, courses, and progress.",
                [
                    ['label' => 'College ID Card', 'url' => route('campus.id-card')],
                    ['label' => 'My Exams',        'url' => route('campus.exams')],
                    ['label' => 'Result Inquiry',  'url' => route('campus.inquiries')],
                    ['label' => 'Feedback',        'url' => route('campus.feedback')],
                ]
            );
        }

        if ($this->matches($q, 'id card|id-card|identity|qr|download id')) {
            return $this->reply(
                "**Digital College ID Card — {$college}**\n\n• View your official Digital College ID Card with QR verification, department, course, semester, and validity.\n• You can download it as a **PNG Image** or **PDF** anytime.",
                [
                    ['label' => 'View ID Card', 'url' => route('campus.id-card')],
                    ['label' => 'Download PDF', 'url' => route('campus.id-card.pdf')],
                ]
            );
        }

        if ($this->matches($q, 'inquiry|recheck|recount|feedback|complaint')) {
            return $this->reply(
                "**Result Inquiries & Feedback**\n\n• Have a question about a published exam result? Submit a **Result Inquiry** and track your College Admin's response.\n• Want to share feedback? Use the **Feedback** page.",
                [
                    ['label' => 'Result Inquiries', 'url' => route('campus.inquiries')],
                    ['label' => 'Submit Feedback',  'url' => route('campus.feedback')],
                ]
            );
        }

        if ($this->matches($q, 'exam|test|live exam|appear|appear now|my exam|result|score|rank')) {
            return $this->reply(
                "**College Exams — {$college}**\n\n• View all upcoming, live, and completed exams on the **Exams** page.\n• When an exam is **Live**, a red alert appears on your dashboard — appear before the timer runs out.\n• After the exam closes and your college publishes results, you can view your **score, rank, percentage, and answer breakdown**.",
                [['label' => 'My Exams', 'url' => route('campus.exams')]]
            );
        }

        if ($this->matches($q, 'course|enroll|browse|available course|lesson')) {
            try {
                $count = \App\Models\Course::where('is_published', true)->count();
            } catch (\Throwable $e) { $count = 0; }
            return $this->reply(
                "**Courses — Free for Campus Students**\n\n{$count} courses are available for you to enroll. All courses are completely free for verified campus students.\n\nOpen a course to access lessons and video content, then submit assignments to track your progress.",
                [
                    ['label' => 'Browse Courses',  'url' => route('campus.courses')],
                    ['label' => 'My Progress',      'url' => route('campus.progress')],
                ]
            );
        }

        if ($this->matches($q, 'progress|completion|certificate|percent|how am i doing')) {
            return $this->reply(
                "**Your Learning Progress**\n\nTrack your progress for each enrolled course from the Progress page. Complete a course (100%) to earn an official Certificate of Achievement.",
                [
                    ['label' => 'Progress Tracker', 'url' => route('campus.progress')],
                    ['label' => 'My Courses',         'url' => route('campus.courses')],
                ]
            );
        }

        if ($this->matches($q, 'leaderboard|rank|top student|ranking')) {
            return $this->reply(
                "**Campus Leaderboard**\n\nSee where you rank among all campus students across your college. Rankings are based on number of completed courses and overall progress.",
                [['label' => 'Leaderboard', 'url' => route('campus.leaderboard')]]
            );
        }

        if ($this->matches($q, 'profile|password|update|change password|my details')) {
            return $this->reply(
                "**Profile Settings**\n\nUpdate your name, student ID, department, semester, phone, and password from your Profile page.",
                [['label' => 'My Profile', 'url' => route('campus.profile')]]
            );
        }

        return $this->reply(
            "**Campus AI — {$college}**\n\nI can help you with courses, live exams, results, progress tracking, leaderboard, and profile settings.\n\nWhat can I help you with?",
            [
                ['label' => 'Dashboard',   'url' => route('campus.dashboard')],
                ['label' => 'My Exams',    'url' => route('campus.exams')],
                ['label' => 'Courses',     'url' => route('campus.courses')],
            ]
        );
    }

    // ══════════════════════════════════════════════════════════════
    //  GUEST BRAIN
    // ══════════════════════════════════════════════════════════════
    private function guestBrain(string $q): array
    {
        return $this->reply(
            "Hi! I'm the **Learning Curve AI Assistant**.\n\nPlease log in to access personalised help for your account. You can register as a student, or if you're a college student, use the Campus Portal.",
            [
                ['label' => 'Login',         'url' => route('login')],
                ['label' => 'Register',      'url' => route('register')],
                ['label' => 'Campus Portal', 'url' => route('campus.login')],
                ['label' => 'Browse Courses','url' => route('courses.public')],
            ]
        );
    }

    // ══════════════════════════════════════════════════════════════
    //  HELPERS
    // ══════════════════════════════════════════════════════════════
    private function matches(string $input, string $pattern): bool
    {
        $words = array_map('trim', explode('|', $pattern));
        foreach ($words as $w) {
            if (mb_stripos($input, $w) !== false) return true;
        }
        return false;
    }

    private function reply(string $text, array $actions = [], bool $suggestAgent = false): array
    {
        return [
            'reply'         => $text,
            'quick_actions' => $actions,
            'suggest_agent' => $suggestAgent,
        ];
    }
}
