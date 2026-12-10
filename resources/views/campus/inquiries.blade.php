@extends('campus.layout')

@section('title', 'Result Inquiries')
@section('page-title', 'Exam Result Inquiries')
@section('page-subtitle', 'Submit result-related inquiries and track responses from your college admin')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="glass-card p-6">
        <h3 class="text-base font-extrabold text-slate-900 dark:text-white mb-4 flex items-center gap-2">
            <i class="fa-solid fa-circle-question text-emerald-600"></i> Submit Result Inquiry
        </h3>
        <form method="POST" action="{{ route('campus.inquiries.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Published Exam *</label>
                    <select name="exam_id" required class="inp">
                        <option value="">-- Select Exam --</option>
                        @foreach($exams as $ex)
                            <option value="{{ $ex->id }}">{{ $ex->title }} ({{ $ex->exam_date?->format('d M Y') }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Subject *</label>
                    <input type="text" name="subject" required placeholder="e.g. Marks recounting / Question #4 review" class="inp">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Inquiry Details *</label>
                <textarea name="message" rows="3" required placeholder="Describe your result inquiry clearly..." class="inp"></textarea>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="btn-green"><i class="fa-solid fa-paper-plane"></i> Submit Inquiry</button>
            </div>
        </form>
    </div>

    <div class="glass-card p-6">
        <h3 class="text-base font-extrabold text-slate-900 dark:text-white mb-4">Inquiry History ({{ $inquiries->count() }})</h3>
        <div class="space-y-3">
            @forelse($inquiries as $inq)
            <div class="p-4 rounded-2xl border border-slate-200 dark:border-emerald-900/40 bg-slate-50/70 dark:bg-emerald-950/20">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="font-bold text-sm text-slate-900 dark:text-white">{{ $inq->subject }}</div>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase
                        {{ $inq->status === 'resolved' ? 'bg-emerald-100 text-emerald-700' : ($inq->status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">
                        {{ str_replace('_', ' ', $inq->status) }}
                    </span>
                </div>
                <div class="text-xs text-slate-500 mt-1">Exam: {{ $inq->exam?->title ?? 'Exam' }} &bull; {{ $inq->created_at->format('d M Y, h:i A') }}</div>
                <p class="text-xs text-slate-700 dark:text-slate-300 mt-2">{{ $inq->message }}</p>
                @if($inq->admin_response)
                <div class="mt-3 p-3 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 text-xs">
                    <span class="font-bold text-emerald-800 dark:text-emerald-300">Admin Response:</span>
                    <p class="text-slate-700 dark:text-slate-200 mt-0.5">{{ $inq->admin_response }}</p>
                </div>
                @endif
            </div>
            @empty
            <p class="text-sm text-slate-400 text-center py-6">No result inquiries submitted yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
