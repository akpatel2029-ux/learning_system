@extends('admin.layout')

@section('title', 'Live Website Code')
@section('page-title', 'Live Website Code Explorer')
@section('page-subtitle', 'Browse & inspect all source files — Controllers, Models, Views, Routes, Migrations, Config, Docker & more')

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/github-dark.min.css">
@endpush

@section('content')
<div class="space-y-4">

    {{-- Top bar --}}
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <div class="flex items-center gap-2 text-xs flex-wrap">
            <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 font-bold">
                <i class="fa-solid fa-file-code mr-1"></i>{{ count($files) }} Source Files
            </span>
            @if($fileMeta)
            <span class="font-mono font-bold text-slate-800 max-w-xs truncate">{{ $selectedPath }}</span>
            <span class="text-slate-400">&bull; {{ number_format($fileMeta['lines']) }} lines &bull; {{ number_format($fileMeta['size'] / 1024, 1) }} KB &bull; {{ $fileMeta['modified'] }}</span>
            @endif
        </div>
        <div class="flex items-center gap-2">
            @if($fileMeta)
            <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-xs font-bold font-mono">
                .{{ strtolower(pathinfo($selectedPath, PATHINFO_EXTENSION)) }}
            </span>
            @endif
            <a href="{{ Auth::user()->isAdmin() ? route('admin.tech-dashboard') : route('staff.tech-dashboard') }}"
               class="px-3.5 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-700 transition">
                <i class="fa-solid fa-arrow-left mr-1"></i> Tech Dashboard
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-4">

        {{-- ── FILE TREE ── --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm flex flex-col" style="height:78vh">
            {{-- Search --}}
            <div class="p-3 border-b border-slate-100">
                <input type="text" id="code-search" onkeyup="filterFiles()"
                       placeholder="🔍 Search files..."
                       class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs outline-none focus:border-emerald-500 bg-slate-50">
            </div>

            {{-- Category tabs --}}
            <div class="flex flex-wrap gap-1 px-3 py-2 border-b border-slate-100 text-[9px]">
                <button onclick="filterByCategory('')"       class="cat-btn active px-2 py-0.5 rounded-full bg-slate-900 text-white font-bold">All</button>
                <button onclick="filterByCategory('app/Http/Controllers')" class="cat-btn px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold hover:bg-slate-200">Controllers</button>
                <button onclick="filterByCategory('app/Models')"           class="cat-btn px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold hover:bg-slate-200">Models</button>
                <button onclick="filterByCategory('app/Helpers')"          class="cat-btn px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold hover:bg-slate-200">Helpers</button>
                <button onclick="filterByCategory('app/Mail')"             class="cat-btn px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold hover:bg-slate-200">Mail</button>
                <button onclick="filterByCategory('app/Http/Middleware')"  class="cat-btn px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold hover:bg-slate-200">Middleware</button>
                <button onclick="filterByCategory('resources/views')"      class="cat-btn px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold hover:bg-slate-200">Views</button>
                <button onclick="filterByCategory('routes')"               class="cat-btn px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold hover:bg-slate-200">Routes</button>
                <button onclick="filterByCategory('database/migrations')"  class="cat-btn px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold hover:bg-slate-200">Migrations</button>
                <button onclick="filterByCategory('config')"               class="cat-btn px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold hover:bg-slate-200">Config</button>
                <button onclick="filterByCategory('docker')"               class="cat-btn px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold hover:bg-slate-200">Docker</button>
                <button onclick="filterByCategory('public')"               class="cat-btn px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold hover:bg-slate-200">Public</button>
                <button onclick="filterByCategory('apps-script')"          class="cat-btn px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold hover:bg-slate-200">Script</button>
            </div>

            {{-- File list --}}
            <div id="file-list" class="flex-1 overflow-y-auto text-[10px] font-mono">
                @php
                    $extColors = [
                        'php'   => 'text-indigo-600',
                        'blade' => 'text-pink-600',
                        'js'    => 'text-amber-600',
                        'css'   => 'text-sky-600',
                        'json'  => 'text-orange-600',
                        'yaml'  => 'text-teal-600',
                        'yml'   => 'text-teal-600',
                        'sh'    => 'text-lime-600',
                        'md'    => 'text-slate-500',
                        'gs'    => 'text-green-600',
                    ];
                    $extIcons = [
                        'php'   => 'fa-code',
                        'blade' => 'fa-leaf',
                        'js'    => 'fa-js',
                        'css'   => 'fa-palette',
                        'json'  => 'fa-brackets-curly',
                        'yaml'  => 'fa-gear',
                        'yml'   => 'fa-gear',
                        'sh'    => 'fa-terminal',
                        'md'    => 'fa-book',
                        'gs'    => 'fa-google',
                    ];
                @endphp
                @foreach($files as $f)
                @php
                    $isActive = $selectedPath === $f['path'];
                    $extKey   = str_contains($f['path'], '.blade.') ? 'blade' : ($f['ext']);
                    $col      = $extColors[$extKey] ?? 'text-slate-500';
                    $icon     = $extIcons[$extKey]  ?? 'fa-file-code';
                    $kb       = round($f['size'] / 1024, 1);
                @endphp
                <a href="{{ request()->url() }}?file={{ urlencode($f['path']) }}"
                   data-path="{{ strtolower($f['path']) }}"
                   class="file-item flex items-center gap-1.5 px-3 py-1.5 hover:bg-slate-50 transition {{ $isActive ? 'bg-emerald-50 border-l-2 border-emerald-500' : '' }}">
                    <i class="fa-solid {{ $icon }} {{ $col }} text-[9px] flex-shrink-0 w-3"></i>
                    <span class="truncate {{ $isActive ? 'font-bold text-emerald-800' : 'text-slate-700' }}">
                        {{ basename($f['path']) }}
                    </span>
                    <span class="ml-auto text-[8px] text-slate-400 flex-shrink-0">{{ $kb }}k</span>
                </a>
                @endforeach
            </div>

            {{-- Stats footer --}}
            <div class="p-2 border-t border-slate-100 text-[9px] text-slate-400 text-center">
                <span id="visible-count">{{ count($files) }}</span> / {{ count($files) }} files
            </div>
        </div>

        {{-- ── CODE VIEWER ── --}}
        <div class="lg:col-span-3 rounded-2xl border border-slate-800 shadow-xl flex flex-col overflow-hidden" style="height:78vh; background:#0d1117">

            {{-- Header bar --}}
            <div class="px-4 py-2.5 flex items-center justify-between gap-3 flex-shrink-0 border-b border-slate-800" style="background:#161b22">
                <div class="flex items-center gap-2 min-w-0">
                    <div class="flex gap-1">
                        <span class="w-3 h-3 rounded-full bg-red-500"></span>
                        <span class="w-3 h-3 rounded-full bg-amber-400"></span>
                        <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
                    </div>
                    <span class="font-mono text-xs text-emerald-400 font-bold truncate">{{ $selectedPath ?: 'Select a file →' }}</span>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0">
                    @if($fileMeta)
                    <span class="text-[10px] text-slate-500">{{ number_format($fileMeta['lines']) }} lines</span>
                    @endif
                    <button onclick="copyCode()" class="px-2.5 py-1 rounded-lg bg-slate-700 hover:bg-slate-600 text-slate-300 text-[10px] font-bold transition">
                        <i class="fa-solid fa-copy mr-1"></i>Copy
                    </button>
                    <button onclick="toggleWrap()" class="px-2.5 py-1 rounded-lg bg-slate-700 hover:bg-slate-600 text-slate-300 text-[10px] font-bold transition">
                        <i class="fa-solid fa-text-width mr-1"></i>Wrap
                    </button>
                </div>
            </div>

            {{-- Code area --}}
            <div class="flex-1 overflow-auto" id="code-scroll-area">
                @if($fileContent)
                <div class="flex text-[11px] font-mono leading-6">
                    {{-- Line numbers --}}
                    <div class="select-none text-right pr-4 pl-3 py-4 text-slate-600 border-r border-slate-800 flex-shrink-0 leading-6" style="background:#161b22;min-width:48px">
                        @php $lineCount = substr_count($fileContent, "\n") + 1; @endphp
                        @for($l = 1; $l <= $lineCount; $l++)
                        <div>{{ $l }}</div>
                        @endfor
                    </div>
                    {{-- Code --}}
                    <div class="flex-1 overflow-x-auto">
                        @php
                            $ext = strtolower(pathinfo($selectedPath, PATHINFO_EXTENSION));
                            if (str_contains($selectedPath, '.blade.')) $ext = 'html';
                            elseif ($ext === 'gs') $ext = 'javascript';
                            elseif ($ext === 'sh') $ext = 'bash';
                            elseif ($ext === 'yml' || $ext === 'yaml') $ext = 'yaml';
                            $hlClass = "language-{$ext}";
                        @endphp
                        <pre id="code-block" class="p-4 m-0 text-slate-200 leading-6" style="background:transparent;white-space:pre;overflow-x:visible"><code class="{{ $hlClass }}" id="code-content">{{ htmlspecialchars($fileContent) }}</code></pre>
                    </div>
                </div>
                @else
                <div class="flex items-center justify-center h-full">
                    <div class="text-center">
                        <i class="fa-solid fa-code text-5xl text-slate-700 mb-4 block"></i>
                        <p class="text-slate-500 text-sm font-bold">Select a file from the left panel</p>
                        <p class="text-slate-600 text-xs mt-1">Browse Controllers, Models, Views, Routes & more</p>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/languages/php.min.js"></script>
<script>
// Syntax highlight
document.addEventListener('DOMContentLoaded', function() {
    var block = document.getElementById('code-content');
    if (block) { hljs.highlightElement(block); }
});

// Filter by search text
function filterFiles() {
    var q = document.getElementById('code-search').value.toLowerCase();
    var items = document.querySelectorAll('.file-item');
    var visible = 0;
    items.forEach(function(el) {
        var show = !q || el.getAttribute('data-path').includes(q);
        el.style.display = show ? 'flex' : 'none';
        if (show) visible++;
    });
    document.getElementById('visible-count').textContent = visible;
}

// Filter by category prefix
var currentCat = '';
function filterByCategory(prefix) {
    currentCat = prefix;
    // Update button styles
    document.querySelectorAll('.cat-btn').forEach(function(btn) {
        btn.classList.remove('active', 'bg-slate-900', 'text-white');
        btn.classList.add('bg-slate-100', 'text-slate-600');
    });
    event.target.classList.add('active', 'bg-slate-900', 'text-white');
    event.target.classList.remove('bg-slate-100', 'text-slate-600');

    var items = document.querySelectorAll('.file-item');
    var visible = 0;
    items.forEach(function(el) {
        var path = el.getAttribute('data-path');
        var show = !prefix || path.startsWith(prefix.toLowerCase());
        el.style.display = show ? 'flex' : 'none';
        if (show) visible++;
    });
    document.getElementById('visible-count').textContent = visible;
    document.getElementById('code-search').value = '';
}

// Copy code
function copyCode() {
    var code = document.getElementById('code-content');
    if (!code) return;
    navigator.clipboard.writeText(code.innerText).then(function() {
        var btn = event.target.closest('button');
        var orig = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-check mr-1"></i>Copied!';
        btn.classList.add('bg-emerald-700');
        setTimeout(function() { btn.innerHTML = orig; btn.classList.remove('bg-emerald-700'); }, 2000);
    });
}

// Toggle word wrap
var wrapped = false;
function toggleWrap() {
    wrapped = !wrapped;
    var pre = document.getElementById('code-block');
    if (pre) pre.style.whiteSpace = wrapped ? 'pre-wrap' : 'pre';
}

// Scroll active file into view
document.addEventListener('DOMContentLoaded', function() {
    var active = document.querySelector('.file-item.bg-emerald-50');
    if (active) active.scrollIntoView({ block: 'center', behavior: 'smooth' });
});
</script>
@endpush
@endsection
