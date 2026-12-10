<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ID Verification — Learning Curve</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-4">
<div class="w-full max-w-md bg-white rounded-3xl border border-slate-200 shadow-xl p-7 text-center">
    @if($verified && $record)
        <div class="w-16 h-16 rounded-2xl bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto text-3xl mb-4">
            <i class="fa-solid fa-shield-check"></i>
        </div>
        <h1 class="text-xl font-black text-slate-900">Verified Official ID</h1>
        <p class="text-xs text-emerald-700 font-bold mt-1">{{ $record['status'] }}</p>

        <div class="mt-5 text-left bg-slate-50 rounded-2xl p-4 space-y-2 text-xs border border-slate-100">
            <div><span class="text-slate-400 font-bold">Name:</span> <span class="font-bold text-slate-900">{{ $record['name'] }}</span></div>
            <div><span class="text-slate-400 font-bold">ID Number:</span> <span class="font-mono font-bold text-slate-900">{{ $record['id_number'] }}</span></div>
            <div><span class="text-slate-400 font-bold">Organization:</span> <span class="font-bold text-slate-900">{{ $record['organization'] }}</span></div>
            <div><span class="text-slate-400 font-bold">Department:</span> <span class="font-bold text-slate-900">{{ $record['department'] }}</span></div>
            @if(!empty($record['validity']))
            <div><span class="text-slate-400 font-bold">Valid Until:</span> <span class="font-bold text-emerald-700">{{ $record['validity'] }}</span></div>
            @endif
        </div>
    @else
        <div class="w-16 h-16 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center mx-auto text-3xl mb-4">
            <i class="fa-solid fa-circle-xmark"></i>
        </div>
        <h1 class="text-xl font-black text-slate-900">ID Not Verified</h1>
        <p class="text-xs text-slate-500 mt-2">This ID card ({{ $type }} / {{ $code }}) is either invalid, expired, or suspended.</p>
    @endif
</div>
</body>
</html>
