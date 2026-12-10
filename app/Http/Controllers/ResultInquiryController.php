<?php

namespace App\Http\Controllers;

use App\Models\CollegeExam;
use App\Models\ExamResultInquiry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResultInquiryController extends Controller
{
    // ── Campus Student: View & Submit Result Inquiries ──────────────────
    public function campusIndex()
    {
        $student = Auth::guard('campus')->user();
        $inquiries = ExamResultInquiry::with('exam')
            ->where('campus_student_id', $student->id)
            ->latest()
            ->get();

        $exams = CollegeExam::where('college_admin_id', $student->college_admin_id)
            ->where('status', 'results_published')
            ->latest('exam_date')
            ->get();

        return view('campus.inquiries', compact('student', 'inquiries', 'exams'));
    }

    public function campusStore(Request $request)
    {
        $student = Auth::guard('campus')->user();
        $request->validate([
            'exam_id' => 'required|exists:college_exams,id',
            'subject' => 'required|string|max:200',
            'message' => 'required|string|max:2000',
        ]);

        $exam = CollegeExam::findOrFail($request->exam_id);
        abort_unless($exam->college_admin_id === $student->college_admin_id, 403);

        ExamResultInquiry::create([
            'exam_id'           => $exam->id,
            'campus_student_id' => $student->id,
            'college_admin_id'  => $student->college_admin_id,
            'subject'           => $request->subject,
            'message'           => $request->message,
            'status'            => 'pending',
        ]);

        return back()->with('success', 'Your result inquiry has been submitted. You will be notified once reviewed.');
    }

    // ── College Admin: View & Respond to Result Inquiries ───────────────
    public function collegeIndex()
    {
        $college = Auth::guard('college')->user();
        $inquiries = ExamResultInquiry::with(['exam', 'student'])
            ->where('college_admin_id', $college->id)
            ->latest()
            ->paginate(20);

        return view('college.inquiries', compact('college', 'inquiries'));
    }

    public function collegeRespond(Request $request, ExamResultInquiry $inquiry)
    {
        $college = Auth::guard('college')->user();
        abort_unless($inquiry->college_admin_id === $college->id, 403);

        $request->validate([
            'status'         => 'required|in:pending,in_review,resolved,rejected',
            'admin_response' => 'required|string|max:2000',
        ]);

        $inquiry->update([
            'status'         => $request->status,
            'admin_response' => $request->admin_response,
            'responded_at'   => now(),
        ]);

        return back()->with('success', 'Inquiry response saved.');
    }
}
