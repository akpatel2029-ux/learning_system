@extends('admin.layout')

@section('title', 'Advanced Technical Dashboard')
@section('page-title', 'Advanced Technical Dashboard')
@section('page-subtitle', 'Live architecture overview, database structure, code metrics, APIs, performance & error logs')

@section('content')
<div class="space-y-6">

    {{-- Top Server & Performance Metrics --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-5 gap-3">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="text-[10px] font-bold uppercase text-slate-400">Server Status</div>
            <div class="text-lg font-black text-emerald-600 mt-1 flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span> Online
            </div>
            <div class="text-[11px] text-slate-500 mt-0.5">{{ $server['os'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="text-[10px] font-bold uppercase text-slate-400">PHP / Laravel</div>
            <div class="text-lg font-black text-slate-900 mt-1">{{ $server['php_version'] }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">Laravel {{ $server['laravel_version'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="text-[10px] font-bold uppercase text-slate-400">Database</div>
            <div class="text-lg font-black text-indigo-600 mt-1">{{ $server['db_driver'] }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">{{ count($tables) }} tables</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="text-[10px] font-bold uppercase text-slate-400">Memory Usage</div>
            <div class="text-lg font-black text-amber-600 mt-1">{{ $server['memory_mb'] }} MB</div>
            <div class="text-[11px] text-slate-500 mt-0.5">Disk Free: {{ $server['disk_free_gb'] }} GB</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="text-[10px] font-bold uppercase text-slate-400">Environment</div>
            <div class="text-lg font-black text-slate-900 mt-1 uppercase">{{ $server['app_env'] }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">Debug: {{ $server['app_debug'] }}</div>
        </div>
    </div>

    {{-- Code Structure (Frontend & Backend) --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <h3 class="text-base font-extrabold text-slate-900 mb-4 flex items-center justify-between gap-2">
                <span><i class="fa-solid fa-layer-group text-emerald-600"></i> Website Code Structure</span>
                <a href="{{ Auth::user()->isAdmin() ? route('admin.live-code') : route('staff.live-code') }}"
                   class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold">
                    <i class="fa-solid fa-code mr-1"></i> Open Live Code
                </a>
            </h3>
            <div class="grid grid-cols-3 gap-3 text-center">
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                    <div class="text-2xl font-black text-slate-900">{{ $codeStats['controllers'] }}</div>
                    <div class="text-[11px] font-bold text-slate-500">Controllers</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                    <div class="text-2xl font-black text-slate-900">{{ $codeStats['models'] }}</div>
                    <div class="text-[11px] font-bold text-slate-500">Models</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                    <div class="text-2xl font-black text-slate-900">{{ $codeStats['middlewares'] }}</div>
                    <div class="text-[11px] font-bold text-slate-500">Middlewares</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                    <div class="text-2xl font-black text-slate-900">{{ $codeStats['migrations'] }}</div>
                    <div class="text-[11px] font-bold text-slate-500">Migrations</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                    <div class="text-2xl font-black text-slate-900">{{ $codeStats['views'] }}</div>
                    <div class="text-[11px] font-bold text-slate-500">Blade Views</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                    <div class="text-2xl font-black text-slate-900">{{ $codeStats['routes'] }}</div>
                    <div class="text-[11px] font-bold text-slate-500">Total Routes</div>
                </div>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-3 text-xs">
                <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100">
                    <div class="font-extrabold text-emerald-800">Backend Stack</div>
                    <p class="text-emerald-700 mt-1">Laravel 12, PHP {{ $server['php_version'] }}, Multi-Guard Auth, DomPDF, Session ({{ $server['session_driver'] }}), Cache ({{ $server['cache_driver'] }})</p>
                </div>
                <div class="p-3 rounded-xl bg-indigo-50 border border-indigo-100">
                    <div class="font-extrabold text-indigo-800">Frontend Stack</div>
                    <p class="text-indigo-700 mt-1">Blade Templates, Tailwind CSS, FontAwesome 6.5, Vanilla JS Polling, QRCodeJS, html2canvas</p>
                </div>
            </div>
        </div>

        {{-- API & Real-time Endpoints --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm overflow-hidden">
            <h3 class="text-base font-extrabold text-slate-900 mb-4 flex items-center gap-2">
                <i class="fa-solid fa-plug text-indigo-600"></i> API &amp; Real-Time Endpoints
            </h3>
            <div class="max-h-72 overflow-y-auto divide-y divide-slate-100 text-xs">
                @foreach($apiRoutes as $rt)
                <div class="py-2 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="px-2 py-0.5 rounded bg-slate-900 text-white font-mono text-[10px] font-bold">{{ $rt['methods'] }}</span>
                        <span class="font-mono text-slate-800 truncate">{{ $rt['uri'] }}</span>
                    </div>
                    <span class="text-[10px] text-slate-400 font-mono flex-shrink-0">{{ $rt['name'] }}</span>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Database Tables & Structure Inspector --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <h3 class="text-base font-extrabold text-slate-900 mb-3">Database Tables ({{ count($tables) }})</h3>
            <div class="max-h-80 overflow-y-auto divide-y divide-slate-100 text-xs">
                @foreach($tables as $t)
                <a href="{{ request()->fullUrlWithQuery(['table' => $t['name']]) }}"
                   class="py-2 px-2 rounded-lg flex items-center justify-between hover:bg-slate-50 {{ $selectedTable === $t['name'] ? 'bg-emerald-50 text-emerald-800 font-bold' : 'text-slate-700' }}">
                    <span class="font-mono">{{ $t['name'] }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold text-[10px]">{{ $t['rows'] }} rows</span>
                </a>
                @endforeach
            </div>
        </div>

        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <h3 class="text-base font-extrabold text-slate-900 mb-3">
                Table Structure {{ $selectedTable ? "— {$selectedTable}" : '(Click any table to inspect)' }}
            </h3>
            @if(!empty($tableColumns))
            <div class="overflow-x-auto max-h-80">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase font-bold">
                        <tr>
                            <th class="px-3 py-2">Column</th>
                            <th class="px-3 py-2">Type</th>
                            <th class="px-3 py-2">Nullable</th>
                            <th class="px-3 py-2">Default</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($tableColumns as $col)
                        <tr>
                            <td class="px-3 py-2 font-mono font-bold text-slate-900">{{ $col['name'] ?? '-' }}</td>
                            <td class="px-3 py-2 font-mono text-indigo-600">{{ $col['type_name'] ?? $col['type'] ?? '-' }}</td>
                            <td class="px-3 py-2">{{ !empty($col['nullable']) ? 'YES' : 'NO' }}</td>
                            <td class="px-3 py-2 font-mono text-slate-500">{{ $col['default'] ?? 'NULL' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <p class="text-xs text-slate-400 py-8 text-center">Select a table from the left list to inspect its columns and schema.</p>
            @endif
        </div>
    </div>

    {{-- Error Logs & Technical Activity --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-slate-950 text-slate-200 rounded-2xl p-5 shadow-sm">
            <h3 class="text-sm font-extrabold text-emerald-400 mb-3 flex items-center gap-2">
                <i class="fa-solid fa-terminal"></i> Recent Error &amp; System Logs
            </h3>
            <pre class="text-[11px] font-mono overflow-x-auto max-h-72 leading-relaxed text-slate-300">@forelse($logLines as $line){{ $line }}
@empty No log entries found.@endforelse</pre>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <h3 class="text-sm font-extrabold text-slate-900 mb-3 flex items-center gap-2">
                <i class="fa-solid fa-wave-square text-emerald-600"></i> Technical Activity Monitor ({{ $techReportsCount }} reports)
            </h3>
            <div class="max-h-72 overflow-y-auto divide-y divide-slate-100 text-xs">
                @forelse($recentActivity as $act)
                <div class="py-2 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <span class="font-bold text-slate-800">{{ $act->action }}</span>
                        <span class="text-slate-500">— {{ $act->description }}</span>
                    </div>
                    <span class="text-[10px] text-slate-400 flex-shrink-0">{{ $act->created_at?->diffForHumans() }}</span>
                </div>
                @empty
                <p class="text-slate-400 text-center py-6">No recent activity logged.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
