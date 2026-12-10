<?php

namespace App\Http\Controllers;

use App\Models\CourseFeedback;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FeedbackController extends Controller
{
    /**
     * Submit or update feedback for a course.
     */
    public function store(Request $request, Course $course)
    {
        $request->validate([
            'emoji_rating' => ['required', 'integer', 'between:1,5'],
            'comment'      => ['nullable', 'string', 'max:1000'],
        ]);

        $user = Auth::user();

        // Verify user is enrolled in this course
        $enrolled = $user->courses()->where('courses.id', $course->id)->exists();
        if (!$enrolled) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => 'You must be enrolled to leave feedback.'], 403);
            }
            return back()->withErrors(['feedback' => 'You must be enrolled in this course to submit feedback.']);
        }

        CourseFeedback::updateOrCreate(
            ['user_id' => $user->id, 'course_id' => $course->id],
            ['emoji_rating' => $request->emoji_rating, 'comment' => $request->comment]
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Feedback submitted! Thank you 🎉']);
        }

        return back()->with('success', 'Feedback submitted! Thank you 🎉');
    }

    /**
     * Admin view: all feedbacks with stats.
     */
    public function adminIndex(Request $request)
    {
        $query = CourseFeedback::with(['user', 'course'])
            ->latest();

        // Filter by rating
        if ($request->filled('rating')) {
            $query->where('emoji_rating', $request->rating);
        }

        // Filter by course
        if ($request->filled('course_id')) {
            $query->where('course_id', $request->course_id);
        }

        // Search by student name
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('user', fn($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"));
        }

        $feedbacks = $query->paginate(20)->withQueryString();

        // Stats
        $stats = [
            'total'   => CourseFeedback::count(),
            'average' => round(CourseFeedback::avg('emoji_rating') ?? 0, 1),
            'by_rating' => CourseFeedback::selectRaw('emoji_rating, count(*) as cnt')
                ->groupBy('emoji_rating')
                ->pluck('cnt', 'emoji_rating')
                ->toArray(),
        ];

        $courses = Course::orderBy('title')->pluck('title', 'id');

        $studentFeedbacks = collect();
        try {
            $sfQuery = \App\Models\StudentFeedback::with(['user', 'campusStudent'])->latest();
            if ($request->filled('student_type')) {
                $sfQuery->where('student_type', $request->student_type);
            }
            $studentFeedbacks = $sfQuery->take(50)->get();
        } catch (\Throwable $e) {}

        return view('admin.feedbacks.index', compact('feedbacks', 'stats', 'courses', 'studentFeedbacks'));
    }

    public function studentForm()
    {
        $user = Auth::user();
        $myFeedbacks = \App\Models\StudentFeedback::where('user_id', $user->id)->latest()->get();
        return view('feedback.student', compact('user', 'myFeedbacks'));
    }

    public function studentSubmit(Request $request)
    {
        $request->validate([
            'category' => 'required|string|max:80',
            'rating'   => 'required|integer|between:1,5',
            'subject'  => 'required|string|max:200',
            'message'  => 'required|string|max:2000',
        ]);

        \App\Models\StudentFeedback::create([
            'user_id'      => Auth::id(),
            'student_type' => 'normal',
            'category'     => $request->category,
            'rating'       => $request->rating,
            'subject'      => $request->subject,
            'message'      => $request->message,
            'status'       => 'new',
        ]);

        return back()->with('success', 'Thank you! Your feedback has been submitted to Admin.');
    }

    public function campusForm()
    {
        $student = Auth::guard('campus')->user();
        $myFeedbacks = \App\Models\StudentFeedback::where('campus_student_id', $student->id)->latest()->get();
        return view('campus.feedback', compact('student', 'myFeedbacks'));
    }

    public function campusSubmit(Request $request)
    {
        $student = Auth::guard('campus')->user();
        $request->validate([
            'category' => 'required|string|max:80',
            'rating'   => 'required|integer|between:1,5',
            'subject'  => 'required|string|max:200',
            'message'  => 'required|string|max:2000',
        ]);

        \App\Models\StudentFeedback::create([
            'campus_student_id' => $student->id,
            'student_type'      => 'college',
            'category'          => $request->category,
            'rating'            => $request->rating,
            'subject'           => $request->subject,
            'message'           => $request->message,
            'status'            => 'new',
        ]);

        return back()->with('success', 'Thank you! Your feedback has been submitted to Admin.');
    }

    public function adminReplyStudentFeedback(Request $request, \App\Models\StudentFeedback $feedback)
    {
        $request->validate([
            'status'      => 'required|in:new,reviewed,resolved',
            'admin_reply' => 'nullable|string|max:2000',
        ]);

        $feedback->update([
            'status'      => $request->status,
            'admin_reply' => $request->admin_reply,
        ]);

        return back()->with('success', 'Student feedback updated.');
    }
}
