<?php

namespace App\Http\Controllers;

use App\Models\CollegeExam;
use App\Models\CollegeExamAnswer;
use App\Models\CollegeExamAttempt;
use App\Models\CollegeExamQuestion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CampusExamController extends Controller
{
    private function student()
    {
        return Auth::guard('campus')->user();
    }

    // ── Student: All exams of my college ────────────────────────────────
    public function index()
    {
        $student = $this->student();

        // Resolve college_admin_id — direct or via college_name lookup (exact + partial)
        $collegeAdminId = $student->college_admin_id;
        if (!$collegeAdminId && $student->college_name) {
            try {
                // 1. Exact case-insensitive match
                $admin = \App\Models\CollegeAdmin::whereRaw('LOWER(TRIM(college_name)) = LOWER(TRIM(?))', [$student->college_name])->first();

                // 2. Partial match — if exact fails
                if (!$admin) {
                    $admin = \App\Models\CollegeAdmin::where('college_name', 'ILIKE', '%' . trim($student->college_name) . '%')->first();
                }

                // 3. Only one college exists — auto-link
                if (!$admin) {
                    $count = \App\Models\CollegeAdmin::count();
                    if ($count === 1) {
                        $admin = \App\Models\CollegeAdmin::first();
                    }
                }

                $collegeAdminId = $admin?->id;
                // Backfill so future queries are fast
                if ($collegeAdminId) {
                    try { $student->update(['college_admin_id' => $collegeAdminId]); } catch (\Throwable $e) {}
                }
            } catch (\Throwable $e) {}
        }

        // Also try: if student has no college_name but has college_admin_id via another lookup
        if (!$collegeAdminId) {
            try {
                // Last resort — link to only college if there's just one
                $count = \App\Models\CollegeAdmin::count();
                if ($count === 1) {
                    $admin = \App\Models\CollegeAdmin::first();
                    $collegeAdminId = $admin?->id;
                    if ($collegeAdminId) {
                        try { $student->update(['college_admin_id' => $collegeAdminId]); } catch (\Throwable $e) {}
                    }
                }
            } catch (\Throwable $e) {}
        }

        if ($collegeAdminId) {
            try { CollegeExam::syncStatuses($collegeAdminId); } catch (\Throwable $e) {}
        }

        try {
            $exams = $collegeAdminId
                ? CollegeExam::where('college_admin_id', $collegeAdminId)
                    ->withCount('attempts')->latest('exam_date')->get()
                : collect();
        } catch (\Throwable $e) { $exams = collect(); }

        try {
            $myAttempts = CollegeExamAttempt::where('campus_student_id', $student->id)
                ->get()->keyBy('exam_id');
        } catch (\Throwable $e) { $myAttempts = collect(); }

        return view('campus.exams', compact('student', 'exams', 'myAttempts'));
    }

    // ── Student: Take exam (only when live) ─────────────────────────────
    public function take(CollegeExam $exam)
    {
        $student = $this->student();
        CollegeExam::syncStatuses();

        abort_if($exam->status !== 'live', 403, 'This exam is not live right now.');
        abort_if($this->studentCollege($student) !== $exam->college_admin_id, 403);

        // Existing attempt?
        $attempt = CollegeExamAttempt::where('exam_id', $exam->id)
            ->where('campus_student_id', $student->id)
            ->first();

        $now = now();
        $end = $exam->endAt();

        if (!$attempt) {
            $attempt = CollegeExamAttempt::create([
                'exam_id'           => $exam->id,
                'campus_student_id' => $student->id,
                'started_at'        => $now,
                'status'            => 'in_progress',
            ]);
        } else {
            abort_if($attempt->status === 'submitted', 403, 'You have already submitted this exam.');
            // Resume — if time is over, auto-submit
            if ($now->gte($end)) {
                $this->gradeAttempt($attempt, true);
                return redirect()->route('campus.exams')->with('info', 'Time was over — your exam was auto-submitted.');
            }
        }

        $exam->load('questions');

        $answered = CollegeExamAnswer::where('attempt_id', $attempt->id)->get()->keyBy('question_id');

        $secondsLeft = max(0, $now->diffInSeconds($end));

        return view('campus.exam-take', compact('exam', 'attempt', 'answered', 'secondsLeft'));
    }

    // ── Student: Save one answer (AJAX, keep-alive) ────────────────────
    public function saveAnswer(Request $request, CollegeExam $exam)
    {
        $student = $this->student();
        $attempt = CollegeExamAttempt::where('exam_id', $exam->id)
            ->where('campus_student_id', $student->id)
            ->where('status', 'in_progress')
            ->firstOrFail();

        $request->validate([
            'question_id' => 'required|exists:college_exam_questions,id',
            'selected_option' => 'nullable|in:a,b,c,d',
            'answer_text' => 'nullable|string|max:5000',
        ]);

        CollegeExamAnswer::updateOrCreate(
            ['attempt_id' => $attempt->id, 'question_id' => $request->question_id],
            [
                'selected_option' => $request->selected_option,
                'answer_text'     => $request->answer_text,
            ]
        );

        return response()->json(['ok' => true]);
    }

    // ── Student: Submit exam ────────────────────────────────────────────
    public function submit(CollegeExam $exam)
    {
        $student = $this->student();
        $attempt = CollegeExamAttempt::where('exam_id', $exam->id)
            ->where('campus_student_id', $student->id)
            ->where('status', 'in_progress')
            ->firstOrFail();

        $this->gradeAttempt($attempt, now()->gte($exam->endAt()));

        return redirect()->route('campus.exams')
            ->with('success', 'Exam submitted! Your answers have been recorded. Results will appear once your college publishes them.');
    }

    // ── Student: View result (only when published) ───────────────────────
    public function result(CollegeExam $exam)
    {
        $student = $this->student();
        abort_if($exam->status !== 'results_published', 403, 'Results are not published yet.');

        $attempt = CollegeExamAttempt::where('exam_id', $exam->id)
            ->where('campus_student_id', $student->id)
            ->with(['answers.question', 'student'])
            ->first();

        // Student may not have attempted the exam at all
        if (!$attempt) {
            return redirect()->route('campus.exams')
                ->with('info', 'You did not attempt this exam.');
        }

        $attempt->load(['answers.question', 'exam']);

        $rank = $attempt->rank();

        $top5 = CollegeExamAttempt::where('exam_id', $exam->id)
            ->where('status', 'submitted')
            ->with('student')
            ->get()
            ->sortByDesc(fn($a) => [$a->total_score, -$a->submitted_at?->timestamp])
            ->take(5);

        $totalStudents = CollegeExamAttempt::where('exam_id', $exam->id)->where('status', 'submitted')->count();

        $college = $exam->college;

        return view('campus.exam-result', compact('exam', 'attempt', 'rank', 'top5', 'totalStudents', 'college'));
    }

    // ── Grading engine (auto results) ───────────────────────────────────
    private function gradeAttempt(CollegeExamAttempt $attempt, bool $auto): int
    {
        $questions = CollegeExamQuestion::where('exam_id', $attempt->exam_id)->get();
        $score = 0;

        foreach ($questions as $q) {
            $ans = CollegeExamAnswer::where('attempt_id', $attempt->id)
                ->where('question_id', $q->id)->first();

            $correct = false;
            $awarded = 0;

            if ($ans) {
                if ($q->isMcq()) {
                    $correct = $ans->selected_option === trim((string)$q->correct_answer);
                } elseif ($q->isBlank()) {
                    $correct = $ans->answer_text !== null
                        && trim(mb_strtolower($ans->answer_text)) === trim(mb_strtolower((string)$q->correct_answer));
                }
                // Descriptive: awarded full marks are entered; auto-award model marks if matches
                elseif ($q->isDescriptive()) {
                    if ($ans->answer_text !== null && trim(mb_strtolower($ans->answer_text)) === trim(mb_strtolower((string)($q->correct_answer ?? '')))) {
                        $correct = true;
                    } else {
                        // Pending manual review — award zero for now, college can later adjust
                        $correct = false;
                    }
                }
                if ($correct) $awarded = (int) $q->marks;
            }

            if ($ans) {
                $ans->update(['is_correct' => $correct, 'marks_awarded' => $awarded]);
            } else {
                $ans = CollegeExamAnswer::create([
                    'attempt_id'  => $attempt->id,
                    'question_id' => $q->id,
                    'is_correct'  => false,
                    'marks_awarded' => 0,
                ]);
            }
            $score += $awarded;
        }

        $attempt->update([
            'total_score'  => $score,
            'status'       => 'submitted',
            'submitted_at' => $attempt->submitted_at ?? now(),
            'auto_submitted' => $auto,
        ]);

        return $score;
    }

    private function studentCollege($student): ?int
    {
        if ($student->college_admin_id) return $student->college_admin_id;
        try {
            $admin = \App\Models\CollegeAdmin::whereRaw('LOWER(TRIM(college_name)) = LOWER(TRIM(?))', [$student->college_name ?? ''])->first();
            $id = $admin?->id;
            if ($id) {
                try { $student->update(['college_admin_id' => $id]); } catch (\Throwable $e) {}
            }
            return $id;
        } catch (\Throwable $e) { return null; }
    }
}
