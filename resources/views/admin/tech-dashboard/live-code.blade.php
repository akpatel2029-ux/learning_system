@extends('admin.layout')

@section('title', 'Live Website Code')
@section('page-title', 'Live Website Code Explorer')
@section('page-subtitle', 'Inspect live Frontend & Backend source code across Controllers, Models, Routes, Views & Migrations')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <div class="flex items-center gap-2 text-xs">
            <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 font-bold">{{ count($files) }} Source Files</span>
            @if($fileMeta)
            <span class="font-mono font-bold text-slate-800">{{ $selectedPath }}</span>
            <span class="text-slate-400">&bull; {{ $fileMeta['lines'] }} lines &bull; {{ number_format($fileMeta['size'] / 1024, 1) }} KB &bull; Updated {{ $fileMeta['modified'] }}</span>
            @endif
        </div>
        <a href="{{ Auth::user()->isAdmin() ? route('admin.tech-dashboard') : route('staff.tech-dashboard') }}"
           class="px-3.5 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-bold">
            ← Back to Tech Dashboard
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-4">
        {{-- File Tree --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-col h-[72vh]">
            <input type="text" id="code-file-filter" onkeyup="filterCodeFiles()" placeholder="Search file path..."
                class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs mb-3 outline-none focus:border-emerald-500">
            <div id="code-file-list" class="flex-1 overflow-y-auto divide-y divide-slate-100 text-[11px]">
                @foreach($files as $f)
                <a href="{{ request()->url() }}?file={{ urlencode($f['path']) }}"
                   data-path="{{ strtolower($f['path']) }}"
                   class="code-file-item block py-2 px-2 rounded-lg font-mono truncate {{ $selectedPath === $f['path'] ? 'bg-emerald-50 text-emerald-800 font-bold' : 'text-slate-700 hover:bg-slate-50' }}">
                    {{ $f['path'] }}
                </a>
                @endforeach
            </div>
        </div>

        {{-- Live Source Code Viewer --}}
        <div class="lg:col-span-3 bg-slate-950 text-slate-100 rounded-2xl border border-slate-800 shadow-lg flex flex-col h-[72vh] overflow-hidden">
            <div class="px-4 py-3 bg-slate-900 border-b border-slate-800 flex items-center justify-between text-xs">
                <span class="font-mono font-bold text-emerald-400">{{ $selectedPath }}</span>
                <span class="text-[10px] text-slate-400 uppercase font-bold">Read-Only Live Source</span>
            </div>
            <div class="flex-1 overflow-auto p-4 font-mono text-[11px] leading-relaxed">
                @php $lines = explode("\n", $fileContent); @endphp
                <table class="w-full border-collapse">
                    @foreach($lines as $idx => $line)
                    <tr class="hover:bg-slate-900/60">
                        <td class="pr-4 text-right select-none text-slate-600 w-10 align-top">{{ $idx + 1 }}</td>
                        <td class="whitespace-pre text-slate-200">{{ $line }}</td>
                    </tr>
                    @endforeach
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function filterCodeFiles() {
    const q = document.getElementById('code-file-filter').value.toLowerCase();
    document.querySelectorAll('.code-file-item').forEach(el => {
        el.style.display = el.getAttribute('data-path').includes(q) ? 'block' : 'none';
    });
}
</script>
@endsection
