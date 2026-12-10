@extends('college.layout')

@section('title', 'Result Inquiries')
@section('page-title', 'Student Result Inquiries')
@section('page-subtitle', 'Review and respond to student exam result inquiries')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="p-5 border-b border-slate-100">
        <h3 class="text-base font-extrabold text-slate-900">All Result Inquiries</h3>
    </div>
    <div class="divide-y divide-slate-100">
        @forelse($inquiries as $inq)
        <div class="p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <div class="font-extrabold text-slate-900 text-sm">{{ $inq->subject }}</div>
                    <div class="text-xs text-slate-500">
                        Student: <strong>{{ $inq->student?->name ?? 'Student' }}</strong> ({{ $inq->student?->student_id }}) &bull;
                        Exam: <strong>{{ $inq->exam?->title ?? 'Exam' }}</strong>
                    </div>
                </div>
                <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase bg-slate-100 text-slate-700">{{ $inq->status }}</span>
            </div>
            <p class="text-xs text-slate-700 mt-2 bg-slate-50 p-3 rounded-xl">{{ $inq->message }}</p>

            <form method="POST" action="{{ route('college.inquiries.respond', $inq) }}" class="mt-3 grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Status</label>
                    <select name="status" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs">
                        @foreach(['pending','in_review','resolved','rejected'] as $st)
                            <option value="{{ $st }}" {{ $inq->status === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_',' ',$st)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Official Response *</label>
                    <input type="text" name="admin_response" required value="{{ $inq->admin_response }}" placeholder="Write response..."
                        class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs">
                </div>
                <div>
                    <button type="submit" class="w-full px-4 py-2 rounded-lg bg-emerald-600 text-white text-xs font-bold">Send Response</button>
                </div>
            </form>
        </div>
        @empty
        <div class="p-8 text-center text-slate-400 text-sm">No result inquiries received yet.</div>
        @endforelse
    </div>
    @if($inquiries->hasPages())
    <div class="p-4 border-t border-slate-100">{{ $inquiries->links() }}</div>
    @endif
</div>
@endsection
