@extends('admin.layout')

@section('title', 'Website Data Management')
@section('page-title', 'Complete Website Data (A to Z)')
@section('page-subtitle', 'Searchable, organized access to every database section across Learning Curve')

@section('content')
<div class="space-y-6">

    {{-- Google Sheets & Apps Script Full Sync Bar --}}
    <div class="bg-white rounded-2xl border border-emerald-200 p-4 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-table text-emerald-600"></i> Google Sheets &amp; Apps Script A–Z Database Sync
            </h3>
            <p class="text-xs text-slate-500">Syncs Users, College Students, Colleges, Departments, Exams, Results, Inquiries, Feedback, Finance, Payments &amp; Logs.</p>
        </div>
        <form method="POST" action="{{ route('admin.sheets.sync') }}">
            @csrf
            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
                <i class="fa-solid fa-rotate mr-1.5"></i> Sync All Databases to Google Sheets
            </button>
        </form>
    </div>

    {{-- Section Selector Grid --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
        @php
            $labels = [
                'students'         => ['Normal Students', 'fa-user-graduate', 'emerald'],
                'college_students' => ['College Students', 'fa-building-columns', 'teal'],
                'admins'           => ['Main Admins', 'fa-user-shield', 'violet'],
                'staff'            => ['Staff Data', 'fa-user-tie', 'sky'],
                'finance'          => ['Finance Team', 'fa-coins', 'amber'],
                'departments'      => ['Departments', 'fa-sitemap', 'indigo'],
                'exams'            => ['Exams', 'fa-file-pen', 'rose'],
                'results'          => ['Exam Results', 'fa-trophy', 'purple'],
                'payments'         => ['Salary Payments', 'fa-money-check-dollar', 'emerald'],
                'transactions'     => ['Transactions', 'fa-arrow-right-arrow-left', 'amber'],
                'feedback'         => ['Feedback', 'fa-comments', 'pink'],
                'inquiries'        => ['Result Inquiries', 'fa-circle-question', 'cyan'],
                'chats'            => ['Chat Records', 'fa-message', 'slate'],
                'activity'         => ['Activity & Login Logs', 'fa-clock-rotate-left', 'slate'],
            ];
        @endphp
        @foreach($labels as $key => [$label, $icon, $color])
        <a href="{{ route('admin.website-data', ['section' => $key]) }}"
           class="p-4 rounded-2xl border transition flex items-center justify-between {{ $section === $key ? 'bg-slate-900 text-white border-slate-900 shadow-lg' : 'bg-white text-slate-800 border-slate-200 hover:border-emerald-400' }}">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider {{ $section === $key ? 'text-slate-300' : 'text-slate-400' }} truncate">{{ $label }}</div>
                <div class="text-2xl font-black mt-0.5">{{ number_format($counts[$key] ?? 0) }}</div>
            </div>
            <i class="fa-solid {{ $icon }} text-lg {{ $section === $key ? 'text-emerald-400' : 'text-slate-300' }}"></i>
        </a>
        @endforeach
    </div>

    {{-- Search + Data Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">{{ $labels[$section][0] ?? ucfirst($section) }} Records</h3>
                <p class="text-xs text-slate-500">Showing latest {{ $records->count() }} records</p>
            </div>
            <form method="GET" class="flex items-center gap-2">
                <input type="hidden" name="section" value="{{ $section }}">
                <input type="text" name="search" value="{{ $search }}" placeholder="Search records..."
                    class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs outline-none focus:border-emerald-500">
                <button class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">Search</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase font-bold border-b border-slate-100">
                    <tr>
                        <th class="px-4 py-3">ID</th>
                        <th class="px-4 py-3">Primary Info</th>
                        <th class="px-4 py-3">Details</th>
                        <th class="px-4 py-3">Status / Meta</th>
                        <th class="px-4 py-3 text-right">Created</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($records as $r)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3 font-mono font-bold text-slate-500">#{{ $r->id }}</td>
                        <td class="px-4 py-3 font-bold text-slate-900">
                            {{ $r->name ?? $r->title ?? $r->subject ?? $r->transaction_code ?? $r->action ?? ('Record #' . $r->id) }}
                        </td>
                        <td class="px-4 py-3 text-slate-600">
                            {{ $r->email ?? $r->college_email ?? $r->receiver_name ?? $r->message ?? $r->description ?? '-' }}
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-bold text-[10px]">
                                {{ $r->status ?? $r->role ?? ($r->is_blocked ?? false ? 'Blocked' : 'Active') }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right text-slate-400">
                            {{ $r->created_at ? $r->created_at->format('d M Y, h:i A') : '-' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-400">No records found in this section.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
