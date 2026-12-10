@extends('admin.layout')

@section('title', 'Finance Team Management')
@section('page-title', 'Finance Team & Credentials')
@section('page-subtitle', 'Create, update, reset passwords & control login access for Finance Team members')

@section('content')
<div class="space-y-6">

    {{-- Stats --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Finance IDs</div>
            <div class="text-3xl font-black text-slate-900 mt-1">{{ $stats['total'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-emerald-200 p-5 shadow-sm">
            <div class="text-xs font-bold uppercase tracking-wider text-emerald-600">Active Access</div>
            <div class="text-3xl font-black text-emerald-700 mt-1">{{ $stats['active'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-rose-200 p-5 shadow-sm">
            <div class="text-xs font-bold uppercase tracking-wider text-rose-600">Blocked / Suspended</div>
            <div class="text-3xl font-black text-rose-700 mt-1">{{ $stats['blocked'] }}</div>
        </div>
    </div>

    {{-- Create New Finance ID --}}
    <div class="bg-white rounded-2xl border border-amber-200 shadow-sm p-6">
        <h3 class="text-base font-extrabold text-slate-900 mb-4 flex items-center gap-2">
            <i class="fa-solid fa-user-plus text-amber-600"></i> Create New Finance Team ID
        </h3>
        <form method="POST" action="{{ route('admin.finance-team.store') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Full Name *</label>
                <input type="text" name="name" required placeholder="e.g. Priya Sharma"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-amber-500 focus:ring-2 focus:ring-amber-200 outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Login Email *</label>
                <input type="email" name="email" required placeholder="finance@learningcurve.com"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-amber-500 focus:ring-2 focus:ring-amber-200 outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Password *</label>
                <input type="password" name="password" required minlength="4" placeholder="Min 4 characters"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-amber-500 focus:ring-2 focus:ring-amber-200 outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Designation</label>
                <input type="text" name="position" value="Finance Officer"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-amber-500 outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Department</label>
                <input type="text" name="department" value="Finance & Accounts"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-amber-500 outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Employee ID (optional)</label>
                <input type="text" name="employee_id" placeholder="Auto-generated if blank"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-amber-500 outline-none">
            </div>
            <div class="md:col-span-3 flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-sm font-bold shadow-sm transition">
                    <i class="fa-solid fa-plus mr-1.5"></i> Create Finance ID
                </button>
            </div>
        </form>
    </div>

    {{-- Search + List --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h3 class="text-base font-extrabold text-slate-900">Finance Team Accounts</h3>
            <form method="GET" class="flex items-center gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, email, ID..."
                    class="px-3.5 py-2 rounded-xl border border-slate-200 text-sm outline-none focus:border-amber-500">
                <button class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">Search</button>
            </form>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($members as $member)
            <div class="p-5">
                <form method="POST" action="{{ route('admin.finance-team.update', $member) }}" class="grid grid-cols-1 md:grid-cols-6 gap-3 items-end">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 mb-1">Name</label>
                        <input type="text" name="name" value="{{ $member->name }}" required
                            class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 mb-1">Email</label>
                        <input type="email" name="email" value="{{ $member->email }}" required
                            class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 mb-1">Designation</label>
                        <input type="text" name="position" value="{{ $member->position }}"
                            class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 mb-1">Employee ID</label>
                        <input type="text" name="employee_id" value="{{ $member->employee_id }}"
                            class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 mb-1">New Password (leave blank to keep)</label>
                        <input type="password" name="password" placeholder="••••••••"
                            class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm">
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                            Save
                        </button>
                    </div>
                </form>

                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-2">
                        @if($member->is_blocked)
                            <span class="px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 font-bold border border-rose-200">Access Blocked</span>
                        @else
                            <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 font-bold border border-emerald-200">Active Access</span>
                        @endif
                        <span class="text-slate-400">Dept: {{ $member->department ?? 'Finance & Accounts' }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <form method="POST" action="{{ route('admin.finance-team.toggle-block', $member) }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg border {{ $member->is_blocked ? 'border-emerald-300 text-emerald-700 hover:bg-emerald-50' : 'border-amber-300 text-amber-700 hover:bg-amber-50' }} font-bold">
                                {{ $member->is_blocked ? 'Enable Login' : 'Block Login' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.finance-team.destroy', $member) }}" onsubmit="return confirm('Delete this Finance Team ID?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 font-bold">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            @empty
            <div class="p-8 text-center text-slate-400 text-sm">No Finance Team members found.</div>
            @endforelse
        </div>

        @if($members->hasPages())
        <div class="p-4 border-t border-slate-100">
            {{ $members->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
