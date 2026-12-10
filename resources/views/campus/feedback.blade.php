@extends('campus.layout')

@section('title', 'Feedback')
@section('page-title', 'College Student Feedback')
@section('page-subtitle', 'Share your feedback about courses, exams, or campus portal with Admin')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="glass-card p-6">
        <h3 class="text-base font-extrabold text-slate-900 dark:text-white mb-4 flex items-center gap-2">
            <i class="fa-solid fa-comment-dots text-emerald-600"></i> Submit Feedback
        </h3>
        <form method="POST" action="{{ route('campus.feedback.submit') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Category</label>
                    <select name="category" class="inp">
                        <option value="exams">Exams & Results</option>
                        <option value="courses">Courses & Content</option>
                        <option value="campus">Campus Portal</option>
                        <option value="general">General Feedback</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Rating (1-5)</label>
                    <select name="rating" class="inp">
                        <option value="5">⭐⭐⭐⭐⭐ (5 - Excellent)</option>
                        <option value="4">⭐⭐⭐⭐ (4 - Good)</option>
                        <option value="3">⭐⭐⭐ (3 - Average)</option>
                        <option value="2">⭐⭐ (2 - Needs Work)</option>
                        <option value="1">⭐ (1 - Poor)</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Subject *</label>
                <input type="text" name="subject" required placeholder="Brief summary..." class="inp">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Message *</label>
                <textarea name="message" rows="3" required placeholder="Write your feedback..." class="inp"></textarea>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="btn-green">Submit Feedback</button>
            </div>
        </form>
    </div>

    <div class="glass-card p-6">
        <h3 class="text-base font-extrabold text-slate-900 dark:text-white mb-4">My Submitted Feedback</h3>
        <div class="space-y-3">
            @forelse($myFeedbacks as $fb)
            <div class="p-4 rounded-xl border border-slate-200 dark:border-emerald-900/40">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-sm text-slate-900 dark:text-white">{{ $fb->subject }}</span>
                    <span class="text-xs font-bold text-amber-500">{{ str_repeat('★', $fb->rating) }}</span>
                </div>
                <p class="text-xs text-slate-600 dark:text-slate-300 mt-1">{{ $fb->message }}</p>
                @if($fb->admin_reply)
                <div class="mt-2 p-2.5 rounded-lg bg-emerald-50 dark:bg-emerald-900/30 text-xs text-emerald-800 dark:text-emerald-200">
                    <strong>Admin Reply:</strong> {{ $fb->admin_reply }}
                </div>
                @endif
            </div>
            @empty
            <p class="text-sm text-slate-400 text-center py-4">No feedback submitted yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
