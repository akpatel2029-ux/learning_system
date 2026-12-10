<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Restore Account — Learning Curve</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-4">
<div class="w-full max-w-md bg-white rounded-3xl border border-slate-200 shadow-xl p-7 text-center">
    <div class="w-16 h-16 rounded-2xl bg-amber-100 text-amber-600 flex items-center justify-center mx-auto text-3xl mb-4">
        <i class="fa-solid fa-rotate-left"></i>
    </div>
    <h1 class="text-xl font-black text-slate-900">Restore Your Account?</h1>
    <p class="text-xs text-slate-600 mt-2 leading-relaxed">
        Hi <strong>{{ $account->name }}</strong>, your account was scheduled for deletion on
        <strong>{{ \Carbon\Carbon::parse($account->deleted_at)->format('d M Y') }}</strong>.
    </p>
    <div class="mt-4 p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-800 font-bold">
        {{ $daysLeft }} day(s) remaining before permanent deletion
        ({{ \Carbon\Carbon::parse($account->permanent_delete_at)->format('d M Y, h:i A') }}).
    </div>

    <form method="POST" action="{{ route('account.restore.confirm') }}" class="mt-6 space-y-3">
        @csrf
        <button type="submit" class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-extrabold shadow-md transition">
            <i class="fa-solid fa-check mr-1.5"></i> Restore My Account Now
        </button>
    </form>
    <a href="{{ $type === 'campus' ? route('campus.login') : route('login') }}" class="inline-block mt-4 text-xs font-bold text-slate-500 hover:text-slate-700">
        Cancel &amp; Back to Login
    </a>
</div>
</body>
</html>
