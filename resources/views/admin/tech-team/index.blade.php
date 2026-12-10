@extends('admin.layout')

@section('title', 'Our Technical Team')
@section('page-title', 'Our Technical Team')
@section('page-subtitle', 'Official Developer ID Cards & Responsibilities — 3 Full Stack Developers (LJ University)')

@section('content')
<div class="space-y-6">

    {{-- Banner --}}
    <div class="rounded-3xl bg-gradient-to-r from-slate-900 via-emerald-950 to-slate-900 text-white p-6 lg:p-8 shadow-xl flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-white p-2 flex items-center justify-center shadow-lg flex-shrink-0">
                <img src="/favicon.svg" alt="Learning Curve" class="w-full h-full object-contain">
            </div>
            <div>
                <span class="px-2.5 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-[10px] font-extrabold uppercase tracking-widest border border-emerald-500/30">
                    LJ University &bull; 5th Semester
                </span>
                <h2 class="text-2xl font-black font-outfit mt-1.5">Learning Curve Core Engineering Team</h2>
                <p class="text-xs text-slate-300 mt-0.5">3 Full Stack Developers building, maintaining &amp; scaling the platform</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 self-start md:self-auto">
            <a href="{{ route('admin.live-code') }}" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold shadow transition inline-flex items-center gap-2">
                <i class="fa-solid fa-code"></i> View Live Website Code
            </a>
            <a href="{{ route('admin.tech-dashboard') }}" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow transition inline-flex items-center gap-2">
                <i class="fa-solid fa-microchip"></i> Open Technical Dashboard
            </a>
        </div>
    </div>

    {{-- 3 Developer Digital ID Cards --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @foreach($developers as $dev)
        <div class="bg-white rounded-3xl border border-slate-200 shadow-lg overflow-hidden flex flex-col">
            {{-- Card Header --}}
            <div class="p-5 text-white relative" style="background: linear-gradient(135deg, {{ $dev['accent'] }}, #0f172a);">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <img src="/favicon.svg" alt="Learning Curve" class="w-8 h-8 rounded-lg bg-white p-1 object-contain">
                        <div>
                            <div class="text-xs font-black tracking-tight">Learning Curve</div>
                            <div class="text-[9px] uppercase tracking-widest opacity-80">Developer ID Card</div>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-white/20 text-[10px] font-mono font-bold">{{ $dev['id'] }}</span>
                </div>
            </div>

            {{-- Developer Photo & Identity --}}
            <div class="p-6 flex-1 flex flex-col">
                <div class="flex items-center gap-4">
                    <img src="{{ $dev['photo'] }}" alt="{{ $dev['name'] }}"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                         class="w-20 h-20 rounded-2xl object-cover border-2 shadow-md flex-shrink-0" style="border-color: {{ $dev['accent'] }};">
                    <div class="hidden w-20 h-20 rounded-2xl items-center justify-center text-white font-black text-2xl flex-shrink-0" style="background: {{ $dev['accent'] }};">
                        {{ strtoupper(substr($dev['name'], 0, 2)) }}
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-lg font-black text-slate-900 truncate">{{ $dev['name'] }}</h3>
                        <p class="text-xs font-bold" style="color: {{ $dev['accent'] }};">{{ $dev['designation'] }}</p>
                        <div class="mt-1 inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">
                            <i class="fa-solid fa-circle-check"></i> Verified Developer
                        </div>
                    </div>
                </div>

                {{-- Academic & Role Details --}}
                <div class="mt-5 grid grid-cols-2 gap-3 text-xs border-t border-b border-slate-100 py-4">
                    <div>
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">University</span>
                        <span class="font-bold text-slate-800">{{ $dev['university'] }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Semester</span>
                        <span class="font-bold text-slate-800">{{ $dev['semester'] }}</span>
                    </div>
                    <div class="col-span-2">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Technical Role</span>
                        <span class="font-bold text-slate-800">{{ $dev['role'] }}</span>
                    </div>
                </div>

                {{-- Responsibilities --}}
                <div class="mt-4 flex-1">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">Core Responsibilities</div>
                    <ul class="space-y-1.5 text-xs text-slate-600">
                        @foreach($dev['responsibilities'] as $resp)
                        <li class="flex items-start gap-2">
                            <i class="fa-solid fa-check text-emerald-500 mt-0.5 text-[10px]"></i>
                            <span>{{ $resp }}</span>
                        </li>
                        @endforeach
                    </ul>
                </div>

                {{-- Verification Footer --}}
                <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-between text-[10px] font-mono text-slate-400">
                    <span>{{ $dev['verify_code'] }}</span>
                    <span class="font-bold text-slate-600">Team: Learning Curve</span>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endsection
