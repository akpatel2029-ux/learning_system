@extends('admin.layout')

@section('title', 'Team Collaboration')
@section('page-title', 'Team Collaboration Hub')
@section('page-subtitle', 'Coordinate tasks, handoffs & shared work across Admin, Staff & Finance teams')

@section('content')
<div class="space-y-6">

    {{-- Summary --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-amber-200 p-5 shadow-sm">
            <div class="text-xs font-bold uppercase text-amber-600">Open Tasks</div>
            <div class="text-3xl font-black text-slate-900 mt-1">{{ $counts['open'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-sky-200 p-5 shadow-sm">
            <div class="text-xs font-bold uppercase text-sky-600">In Progress</div>
            <div class="text-3xl font-black text-slate-900 mt-1">{{ $counts['in_progress'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-emerald-200 p-5 shadow-sm">
            <div class="text-xs font-bold uppercase text-emerald-600">Completed</div>
            <div class="text-3xl font-black text-slate-900 mt-1">{{ $counts['completed'] }}</div>
        </div>
    </div>

    {{-- New Collaboration Task --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <h3 class="text-base font-extrabold text-slate-900 mb-4 flex items-center gap-2">
            <i class="fa-solid fa-people-group text-emerald-600"></i> Create Shared Collaboration Task
        </h3>
        <form method="POST" action="{{ route('collaboration.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            @csrf
            <div class="md:col-span-2">
                <label class="block text-xs font-bold text-slate-600 mb-1">Task Title *</label>
                <input type="text" name="title" required placeholder="e.g. Verify Q4 Staff Salary Sheet"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm outline-none focus:border-emerald-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Department</label>
                <select name="department" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                    <option value="all">All Teams</option>
                    <option value="admin">Main Admin</option>
                    <option value="staff">Staff</option>
                    <option value="finance">Finance</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Priority</label>
                <select name="priority" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                    <option value="medium">Medium</option>
                    <option value="high">High</option>
                    <option value="urgent">Urgent</option>
                    <option value="low">Low</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-bold text-slate-600 mb-1">Notes / Coordination Details</label>
                <input type="text" name="description" placeholder="Context for the team..."
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm outline-none focus:border-emerald-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Assign To</label>
                <select name="assigned_to" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                    <option value="">-- Any Member --</option>
                    @foreach($teamMembers as $tm)
                        <option value="{{ $tm->id }}">{{ $tm->name }} ({{ ucfirst($tm->role) }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Due Date</label>
                <input type="date" name="due_date" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
            </div>
            <div class="md:col-span-4 flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm">
                    <i class="fa-solid fa-plus mr-1"></i> Add Task
                </button>
            </div>
        </form>
    </div>

    {{-- Tasks List --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <h3 class="text-base font-extrabold text-slate-900">Team Coordination Board</h3>
            <form method="GET" class="flex flex-wrap items-center gap-2">
                <select name="department" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs">
                    <option value="all">All Depts</option>
                    <option value="admin" {{ request('department')==='admin'?'selected':'' }}>Admin</option>
                    <option value="staff" {{ request('department')==='staff'?'selected':'' }}>Staff</option>
                    <option value="finance" {{ request('department')==='finance'?'selected':'' }}>Finance</option>
                </select>
                <select name="status" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs">
                    <option value="">All Status</option>
                    <option value="open" {{ request('status')==='open'?'selected':'' }}>Open</option>
                    <option value="in_progress" {{ request('status')==='in_progress'?'selected':'' }}>In Progress</option>
                    <option value="completed" {{ request('status')==='completed'?'selected':'' }}>Completed</option>
                </select>
                <button class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-bold">Filter</button>
            </form>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($items as $item)
            <div class="p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-extrabold text-slate-900 text-sm">{{ $item->title }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-slate-100 text-slate-700">{{ $item->department }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $item->priority==='urgent'?'bg-rose-100 text-rose-700':($item->priority==='high'?'bg-amber-100 text-amber-700':'bg-sky-100 text-sky-700') }}">{{ $item->priority }}</span>
                    </div>
                    @if($item->description)
                    <p class="text-xs text-slate-600 mt-1">{{ $item->description }}</p>
                    @endif
                    <div class="text-[11px] text-slate-400 mt-1">
                        By {{ $item->creator?->name ?? 'Team' }}
                        @if($item->assignee) &bull; Assigned to <strong>{{ $item->assignee->name }}</strong> @endif
                        @if($item->due_date) &bull; Due {{ $item->due_date->format('d M Y') }} @endif
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <form method="POST" action="{{ route('collaboration.status', $item) }}" class="flex items-center gap-1.5">
                        @csrf
                        <select name="status" onchange="this.form.submit()" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-bold">
                            <option value="open" {{ $item->status==='open'?'selected':'' }}>Open</option>
                            <option value="in_progress" {{ $item->status==='in_progress'?'selected':'' }}>In Progress</option>
                            <option value="completed" {{ $item->status==='completed'?'selected':'' }}>Completed</option>
                        </select>
                    </form>
                    @if($user->isAdmin() || $item->created_by === $user->id)
                    <form method="POST" action="{{ route('collaboration.destroy', $item) }}" onsubmit="return confirm('Remove task?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-rose-200 text-rose-600 text-xs font-bold">Delete</button>
                    </form>
                    @endif
                </div>
            </div>
            @empty
            <div class="p-8 text-center text-slate-400 text-sm">No collaboration tasks yet.</div>
            @endforelse
        </div>
        @if($items->hasPages())
        <div class="p-4 border-t border-slate-100">{{ $items->links() }}</div>
        @endif
    </div>
</div>
@endsection
