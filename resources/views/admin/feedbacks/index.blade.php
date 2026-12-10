@extends('admin.layout')

@section('title', 'Course Feedbacks')
@section('page-title', 'Course Feedbacks')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-violet-600 via-purple-600 to-indigo-700 p-6 lg:p-8 text-white shadow-xl">
        <div class="absolute right-0 bottom-0 opacity-10 translate-x-8 translate-y-8 hidden md:block">
            <i class="fa-solid fa-comments text-[180px]"></i>
        </div>
        <div class="relative z-10">
            <span class="bg-white/20 text-white text-xs font-semibold px-3 py-1 rounded-full uppercase tracking-wider">
                <i class="fa-solid fa-star mr-1"></i> Student Feedback
            </span>
            <h1 class="text-2xl sm:text-3xl font-black mt-3 font-outfit">Course Feedbacks</h1>
            <p class="text-purple-100 mt-1 text-sm">
                {{ number_format($stats['total']) }} total ratings &bull;
                Average:
                @php
                    $avg = $stats['average'];
                    $emojis = \App\Models\CourseFeedback::$emojis;
                    $avgEmoji = $avg >= 4.5 ? '🤩' : ($avg >= 3.5 ? '😊' : ($avg >= 2.5 ? '😐' : ($avg >= 1.5 ? '😕' : '😞')));
                @endphp
                {{ $avgEmoji }} {{ number_format($avg, 1) }} / 5.0
            </p>
        </div>
    </div>

    {{-- Rating Breakdown --}}
    <div class="grid grid-cols-5 gap-3">
        @foreach(\App\Models\CourseFeedback::$emojis as $val => $meta)
        @php $count = $stats['by_rating'][$val] ?? 0; $pct = $stats['total'] > 0 ? round(($count / $stats['total']) * 100) : 0; @endphp
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 text-center">
            <div class="text-3xl mb-1">{{ $meta['emoji'] }}</div>
            <div class="text-xs font-bold text-slate-500 mb-2">{{ $meta['label'] }}</div>
            <div class="text-xl font-black text-slate-800">{{ number_format($count) }}</div>
            <div class="w-full bg-slate-100 rounded-full h-1.5 mt-2 overflow-hidden">
                <div class="h-full rounded-full {{ str_replace('text-','bg-',$meta['color']) }}" style="width:{{ $pct }}%"></div>
            </div>
            <div class="text-[10px] text-slate-400 font-bold mt-1">{{ $pct }}%</div>
        </div>
        @endforeach
    </div>

    {{-- Filters --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <form method="GET" class="flex flex-wrap gap-3 items-end">
            <div>
                <label class="block text-xs font-bold text-slate-500 mb-1 uppercase tracking-wider">Search Student</label>
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Name or email…"
                    class="border border-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500 w-52">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 mb-1 uppercase tracking-wider">Rating</label>
                <select name="rating" class="border border-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500">
                    <option value="">All Ratings</option>
                    @foreach(\App\Models\CourseFeedback::$emojis as $val => $meta)
                    <option value="{{ $val }}" @selected(request('rating') == $val)>{{ $meta['emoji'] }} {{ $meta['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 mb-1 uppercase tracking-wider">Course</label>
                <select name="course_id" class="border border-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500 max-w-[200px]">
                    <option value="">All Courses</option>
                    @foreach($courses as $id => $title)
                    <option value="{{ $id }}" @selected(request('course_id') == $id)>{{ Str::limit($title, 40) }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-violet-600 text-white text-sm font-bold hover:bg-violet-700 transition">
                <i class="fa-solid fa-filter mr-1"></i> Filter
            </button>
            @if(request()->hasAny(['search','rating','course_id']))
            <a href="{{ route('admin.feedbacks') }}" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-sm font-bold hover:bg-slate-50 transition">
                <i class="fa-solid fa-xmark mr-1"></i> Clear
            </a>
            @endif
        </form>
    </div>

    {{-- Feedback Table --}}
    @if($feedbacks->isEmpty())
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-14 text-center">
        <div class="text-5xl mb-4">💬</div>
        <p class="font-bold text-slate-600">No feedbacks found.</p>
        <p class="text-sm text-slate-400 mt-1">Students who complete courses will leave their feedback here.</p>
    </div>
    @else
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 border-b border-slate-200">
                <tr>
                    <th class="text-left px-5 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider">Student</th>
                    <th class="text-left px-5 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider">Course</th>
                    <th class="text-center px-5 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider">Rating</th>
                    <th class="text-left px-5 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider">Comment</th>
                    <th class="text-right px-5 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider">Date</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($feedbacks as $fb)
                @php $meta = \App\Models\CourseFeedback::$emojis[$fb->emoji_rating] ?? \App\Models\CourseFeedback::$emojis[3]; @endphp
                <tr class="hover:bg-slate-50 transition">
                    <td class="px-5 py-3.5">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-violet-500 to-purple-600 flex items-center justify-center text-white text-xs font-bold flex-shrink-0">
                                {{ strtoupper(substr($fb->user->name ?? '?', 0, 1)) }}
                            </div>
                            <div>
                                <p class="font-semibold text-slate-800 text-xs">{{ $fb->user->name ?? 'Unknown' }}</p>
                                <p class="text-[10px] text-slate-400">{{ $fb->user->email ?? '' }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-5 py-3.5">
                        <p class="text-xs font-semibold text-slate-700 max-w-[180px] truncate">{{ $fb->course->title ?? 'N/A' }}</p>
                    </td>
                    <td class="px-5 py-3.5 text-center">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold {{ $meta['bg'] }} {{ $meta['color'] }} {{ $meta['border'] }} border">
                            <span class="text-base">{{ $meta['emoji'] }}</span> {{ $meta['label'] }}
                        </span>
                    </td>
                    <td class="px-5 py-3.5">
                        @if($fb->comment)
                        <p class="text-xs text-slate-600 max-w-[220px] line-clamp-2">{{ $fb->comment }}</p>
                        @else
                        <span class="text-xs text-slate-300 italic">No comment</span>
                        @endif
                    </td>
                    <td class="px-5 py-3.5 text-right">
                        <span class="text-[11px] text-slate-400 font-medium">{{ $fb->created_at->format('d M Y') }}</span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="px-5 py-4 border-t border-slate-100">
            {{ $feedbacks->links() }}
        </div>
    </div>
    @endif

    {{-- General & College Student Feedbacks --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Student & College Student Feedback</h3>
                <p class="text-xs text-slate-500">Submitted directly by Normal Students and College Students</p>
            </div>
            <div class="flex items-center gap-2 text-xs">
                <a href="{{ route('admin.feedbacks') }}" class="px-3 py-1.5 rounded-lg border font-bold {{ !request('student_type') ? 'bg-slate-900 text-white' : 'text-slate-600' }}">All</a>
                <a href="{{ route('admin.feedbacks', ['student_type' => 'normal']) }}" class="px-3 py-1.5 rounded-lg border font-bold {{ request('student_type')==='normal' ? 'bg-slate-900 text-white' : 'text-slate-600' }}">Normal Students</a>
                <a href="{{ route('admin.feedbacks', ['student_type' => 'college']) }}" class="px-3 py-1.5 rounded-lg border font-bold {{ request('student_type')==='college' ? 'bg-slate-900 text-white' : 'text-slate-600' }}">College Students</a>
            </div>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($studentFeedbacks ?? [] as $sfb)
            <div class="p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-extrabold text-sm text-slate-900">{{ $sfb->subject }}</span>
                        <span class="ml-2 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $sfb->student_type==='college' ? 'bg-emerald-100 text-emerald-700' : 'bg-indigo-100 text-indigo-700' }}">
                            {{ $sfb->student_type === 'college' ? 'College Student' : 'Normal Student' }}
                        </span>
                        <span class="ml-2 text-xs text-amber-500 font-bold">{{ str_repeat('★', (int)$sfb->rating) }}</span>
                    </div>
                    <span class="text-xs text-slate-400">
                        {{ $sfb->student_type === 'college' ? ($sfb->campusStudent?->name ?? 'College Student') : ($sfb->user?->name ?? 'Student') }}
                        &bull; {{ $sfb->created_at->format('d M Y') }}
                    </span>
                </div>
                <p class="text-xs text-slate-600 mt-2">{{ $sfb->message }}</p>
                <form method="POST" action="{{ route('admin.student-feedbacks.reply', $sfb) }}" class="mt-3 grid grid-cols-1 md:grid-cols-4 gap-2 items-end">
                    @csrf
                    <div>
                        <select name="status" class="w-full px-3 py-1.5 rounded-lg border border-slate-200 text-xs">
                            <option value="new" {{ $sfb->status==='new'?'selected':'' }}>New</option>
                            <option value="reviewed" {{ $sfb->status==='reviewed'?'selected':'' }}>Reviewed</option>
                            <option value="resolved" {{ $sfb->status==='resolved'?'selected':'' }}>Resolved</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <input type="text" name="admin_reply" value="{{ $sfb->admin_reply }}" placeholder="Reply to student..." class="w-full px-3 py-1.5 rounded-lg border border-slate-200 text-xs">
                    </div>
                    <div>
                        <button type="submit" class="w-full px-3 py-1.5 rounded-lg bg-violet-600 text-white text-xs font-bold">Save Reply</button>
                    </div>
                </form>
            </div>
            @empty
            <div class="p-8 text-center text-slate-400 text-sm">No direct student feedback submitted yet.</div>
            @endforelse
        </div>
    </div>

</div>
@endsection
