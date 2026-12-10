@extends($layout)

@section('title', 'Digital ID Card')
@section('page-title', 'Digital ID Card')
@section('page-subtitle', 'Official verified identity card with QR verification & instant download')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    {{-- Action Bar --}}
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-4 shadow-sm">
        <div>
            <h2 class="text-base font-extrabold text-slate-900 dark:text-white">{{ $card['badge'] }}</h2>
            <p class="text-xs text-slate-500">ID: <span class="font-mono font-bold text-slate-700 dark:text-slate-300">{{ $card['id_number'] }}</span> &bull; {{ $card['status'] }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="downloadIdCardPng()" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition flex items-center gap-1.5">
                <i class="fa-solid fa-image"></i> Download Image (PNG)
            </button>
            <a href="{{ $pdfUrl }}" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-sm transition flex items-center gap-1.5">
                <i class="fa-solid fa-file-pdf"></i> Download PDF
            </a>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-200 text-xs font-bold hover:bg-slate-50 dark:hover:bg-slate-700 transition flex items-center gap-1.5">
                <i class="fa-solid fa-print"></i> Print
            </button>
        </div>
    </div>

    {{-- ID Card Preview --}}
    <div class="flex justify-center">
        <div id="digital-id-card" class="w-full max-w-[440px] bg-white rounded-3xl overflow-hidden shadow-2xl border border-slate-200 text-slate-900">
            {{-- Header --}}
            <div class="p-5 text-white relative overflow-hidden" style="background: linear-gradient(135deg, {{ $card['accent'] }}, {{ $card['accent_dark'] }});">
                <div class="flex items-center justify-between gap-3 relative z-10">
                    <div class="flex items-center gap-2.5">
                        <div class="w-10 h-10 rounded-xl bg-white/95 p-1.5 flex items-center justify-center shadow">
                            <img src="/favicon.svg" alt="Learning Curve" class="w-full h-full object-contain">
                        </div>
                        <div>
                            <div class="text-sm font-black tracking-tight leading-tight">Learning Curve</div>
                            <div class="text-[10px] font-bold uppercase tracking-widest opacity-85">{{ $card['organization'] }}</div>
                        </div>
                    </div>
                    @if(!empty($card['org_logo']))
                        <img src="{{ $card['org_logo'] }}" alt="College Logo" class="w-10 h-10 rounded-xl bg-white p-1 object-contain shadow">
                    @endif
                </div>
                <div class="mt-3 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/20 backdrop-blur text-[10px] font-extrabold uppercase tracking-wider">
                    <i class="fa-solid fa-shield-check"></i> {{ $card['badge'] }}
                </div>
            </div>

            {{-- Body --}}
            <div class="p-6">
                <div class="flex items-center gap-4">
                    @if(!empty($card['photo']))
                        <img src="{{ $card['photo'] }}" alt="{{ $card['name'] }}" class="w-20 h-20 rounded-2xl object-cover border-2 shadow-md" style="border-color: {{ $card['accent'] }};">
                    @else
                        <div class="w-20 h-20 rounded-2xl flex items-center justify-center text-white font-black text-2xl shadow-md flex-shrink-0" style="background: linear-gradient(135deg, {{ $card['accent'] }}, {{ $card['accent_dark'] }});">
                            {{ strtoupper(substr($card['name'], 0, 2)) }}
                        </div>
                    @endif
                    <div class="min-w-0">
                        <h3 class="text-lg font-black text-slate-900 truncate">{{ $card['name'] }}</h3>
                        <p class="text-xs font-semibold text-slate-500 truncate">{{ $card['email'] }}</p>
                        <div class="mt-1.5 inline-block px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-800 font-mono text-xs font-extrabold">
                            ID: {{ $card['id_number'] }}
                        </div>
                    </div>
                </div>

                {{-- Details Grid --}}
                <div class="mt-5 grid grid-cols-2 gap-3 text-xs border-t border-b border-slate-100 py-4">
                    @if($card['kind'] === 'campus')
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Department</span>
                            <span class="font-bold text-slate-800">{{ $card['department'] }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Course</span>
                            <span class="font-bold text-slate-800">{{ $card['course'] }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Semester</span>
                            <span class="font-bold text-slate-800">{{ $card['semester'] }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Academic Year</span>
                            <span class="font-bold text-slate-800">{{ $card['academic_year'] }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Valid Until</span>
                            <span class="font-bold text-emerald-700">{{ $card['validity'] }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Issued On</span>
                            <span class="font-bold text-slate-800">{{ $card['issued_at'] }}</span>
                        </div>
                    @else
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Designation</span>
                            <span class="font-bold text-slate-800">{{ $card['designation'] }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Role</span>
                            <span class="font-bold text-slate-800">{{ $card['role_label'] }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Department</span>
                            <span class="font-bold text-slate-800">{{ $card['department'] }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Joining Date</span>
                            <span class="font-bold text-slate-800">{{ $card['joining_date'] }}</span>
                        </div>
                    @endif
                </div>

                {{-- QR Verification Footer --}}
                <div class="mt-4 flex items-center justify-between gap-4">
                    <div class="text-[11px] text-slate-500">
                        <div class="font-extrabold text-emerald-700 flex items-center gap-1">
                            <i class="fa-solid fa-circle-check"></i> {{ $card['status'] }}
                        </div>
                        <p class="mt-0.5 leading-snug">Scan QR code to verify authenticity on Learning Curve.</p>
                        <a href="{{ $card['verify_url'] }}" target="_blank" class="text-[10px] font-bold text-indigo-600 hover:underline mt-1 inline-block">Open Verification Link →</a>
                    </div>
                    <div id="id-qr-code" class="p-1.5 bg-white border border-slate-200 rounded-xl shadow-sm flex-shrink-0"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    new QRCode(document.getElementById('id-qr-code'), {
        text: @json($card['qr_payload']),
        width: 78,
        height: 78,
        colorDark: '#0f172a',
        colorLight: '#ffffff',
        correctLevel: QRCode.CorrectLevel.M
    });
});

function downloadIdCardPng() {
    const el = document.getElementById('digital-id-card');
    html2canvas(el, { scale: 2, useCORS: true, backgroundColor: '#ffffff' }).then(canvas => {
        const a = document.createElement('a');
        a.download = 'ID-Card-{{ $card['id_number'] }}.png';
        a.href = canvas.toDataURL('image/png');
        a.click();
    });
}
</script>
@endsection
