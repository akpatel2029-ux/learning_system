<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class CollegeExam extends Model
{
    protected $table = 'college_exams';

    protected $fillable = [
        'college_admin_id', 'title', 'subject', 'description', 'instructions', 'exam_date',
        'start_time', 'duration_minutes', 'total_marks', 'status',
        'faculty_name', 'principal_name', 'live_at', 'closed_at', 'results_published_at',
    ];

    protected $casts = [
        'exam_date' => 'date',
        'live_at'   => 'datetime',
        'closed_at' => 'datetime',
        'results_published_at' => 'datetime',
    ];

    public static array $statuses = [
        'scheduled'         => ['label' => 'Upcoming',        'badge' => 'bg-amber-50 text-amber-800 border-amber-200',    'icon' => 'fa-calendar-plus'],
        'live'              => ['label' => 'Live Now',        'badge' => 'bg-emerald-50 text-emerald-800 border-emerald-200','icon' => 'fa-tower-broadcast'],
        'closed'            => ['label' => 'Closed',          'badge' => 'bg-slate-50 text-slate-700 border-slate-200',   'icon' => 'fa-lock'],
        'results_progress'  => ['label' => 'Results In Progress', 'badge' => 'bg-blue-50 text-blue-800 border-blue-200',   'icon' => 'fa-spinner'],
        'results_published' => ['label' => 'Results Published','badge' => 'bg-violet-50 text-violet-800 border-violet-200','icon' => 'fa-trophy'],
    ];

    public function college()   { return $this->belongsTo(CollegeAdmin::class, 'college_admin_id'); }
    public function questions() { return $this->hasMany(CollegeExamQuestion::class, 'exam_id')->orderByRaw('"order" ASC'); }
    public function attempts() { return $this->hasMany(CollegeExamAttempt::class, 'exam_id'); }

    /** Exam start & end timestamps (IST-aware via server tz config) */
    public function startAt(): Carbon
    {
        $s = Carbon::parse($this->exam_date->format('Y-m-d') . ' ' . $this->start_time);
        return $s;
    }

    public function endAt(): Carbon
    {
        return $this->startAt()->copy()->addMinutes((int)$this->duration_minutes);
    }

    public function isLive(): bool
    {
        $now = now();
        return $now->gte($this->startAt()) && $now->lt($this->endAt());
    }

    /**
     * Automatic status engine — call on any exam listing.
     *
     * Transitions:
     *   scheduled → live             when start time reaches
     *   live/scheduled → closed      when end time passes (auto-submits in-progress attempts)
     *   closed → results_progress    only after there are no more in_progress attempts
     *                                (college admin then manually publishes results)
     */
    public static function syncStatuses(?int $collegeAdminId = null): void
    {
        try {
            $q = static::query()->whereIn('status', ['scheduled', 'live', 'closed']);
            if ($collegeAdminId) $q->where('college_admin_id', $collegeAdminId);
            $exams = $q->get();
            $now = now();

            foreach ($exams as $exam) {
                $start = $exam->startAt();
                $end   = $exam->endAt();

                if ($exam->status === 'scheduled' && $now->gte($start) && $now->lt($end)) {
                    // Exam starts
                    $exam->update(['status' => 'live', 'live_at' => $now]);

                } elseif (in_array($exam->status, ['scheduled', 'live']) && $now->gte($end)) {
                    // Exam time is over — close it and auto-submit hanging attempts
                    $exam->update(['status' => 'closed', 'closed_at' => $now]);

                    // Auto-submit all in-progress attempts so scores can be graded
                    $hangingAttempts = $exam->attempts()->where('status', 'in_progress')->get();
                    foreach ($hangingAttempts as $attempt) {
                        try {
                            // Grade the attempt before marking submitted
                            $questions = \App\Models\CollegeExamQuestion::where('exam_id', $exam->id)->get();
                            $score = 0;
                            foreach ($questions as $q2) {
                                $ans = \App\Models\CollegeExamAnswer::where('attempt_id', $attempt->id)
                                    ->where('question_id', $q2->id)->first();
                                $correct = false; $awarded = 0;
                                if ($ans) {
                                    if ($q2->isMcq()) {
                                        $correct = $ans->selected_option === trim((string)$q2->correct_answer);
                                    } elseif ($q2->isBlank()) {
                                        $correct = $ans->answer_text !== null &&
                                            trim(mb_strtolower($ans->answer_text)) === trim(mb_strtolower((string)$q2->correct_answer));
                                    }
                                    if ($correct) $awarded = (int)$q2->marks;
                                    $ans->update(['is_correct' => $correct, 'marks_awarded' => $awarded]);
                                } else {
                                    \App\Models\CollegeExamAnswer::create([
                                        'attempt_id'    => $attempt->id,
                                        'question_id'   => $q2->id,
                                        'is_correct'    => false,
                                        'marks_awarded' => 0,
                                    ]);
                                }
                                $score += $awarded;
                            }
                            $attempt->update([
                                'status'         => 'submitted',
                                'auto_submitted'  => true,
                                'submitted_at'    => $now,
                                'total_score'     => $score,
                            ]);
                        } catch (\Throwable $inner) {
                            // best-effort grade, still mark submitted
                            $attempt->update(['status' => 'submitted', 'auto_submitted' => true, 'submitted_at' => $now]);
                        }
                    }

                } elseif ($exam->status === 'closed') {
                    // Only move to results_progress when no hanging attempts remain
                    $remaining = $exam->attempts()->where('status', 'in_progress')->count();
                    if ($remaining === 0) {
                        $exam->update(['status' => 'results_progress']);
                    }
                }
            }
        } catch (\Throwable $e) {
            // never block page on status sync
        }
    }
}
