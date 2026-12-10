@extends('college.layout')

@section('title', 'Departments')
@section('page-title', 'College Departments')
@section('page-subtitle', 'Create and manage departments for {{ $college->college_name }}')

@section('content')
<div class="space-y-6">

    {{-- Add Department --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <h3 class="text-base font-extrabold text-slate-900 mb-4 flex items-center gap-2">
            <i class="fa-solid fa-building-user text-emerald-600"></i> Add New Department
        </h3>
        <form method="POST" action="{{ route('college.departments.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Department Name *</label>
                <input type="text" name="name" required placeholder="e.g. Computer Science (BCA)"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm outline-none focus:border-emerald-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Dept Code</label>
                <input type="text" name="code" placeholder="e.g. CS / BCA"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm outline-none focus:border-emerald-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Head of Department</label>
                <input type="text" name="head_name" placeholder="e.g. Prof. A. Mehta"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm outline-none focus:border-emerald-500">
            </div>
            <div>
                <button type="submit" class="w-full px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition">
                    <i class="fa-solid fa-plus mr-1.5"></i> Add Department
                </button>
            </div>
        </form>
    </div>

    {{-- Departments List --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-base font-extrabold text-slate-900">Managed Departments ({{ $departments->count() }})</h3>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($departments as $dept)
            <div class="p-5">
                <form method="POST" action="{{ route('college.departments.update', $dept) }}" class="grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 mb-1">Name</label>
                        <input type="text" name="name" value="{{ $dept->name }}" required class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 mb-1">Code</label>
                        <input type="text" name="code" value="{{ $dept->code }}" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 mb-1">HOD</label>
                        <input type="text" name="head_name" value="{{ $dept->head_name }}" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 mb-1">Status</label>
                        <select name="is_active" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm">
                            <option value="1" {{ $dept->is_active ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ !$dept->is_active ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="px-3.5 py-2 rounded-lg bg-emerald-600 text-white text-xs font-bold">Update</button>
                        <span class="text-xs font-bold text-slate-500 ml-auto">{{ $studentCounts[$dept->name] ?? 0 }} students</span>
                    </div>
                </form>
                <div class="mt-2 flex justify-end">
                    <form method="POST" action="{{ route('college.departments.delete', $dept) }}" onsubmit="return confirm('Delete this department?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs font-bold text-rose-600 hover:underline">Delete</button>
                    </form>
                </div>
            </div>
            @empty
            <div class="p-8 text-center text-slate-400 text-sm">No departments created yet. Add one above to assign to students.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
