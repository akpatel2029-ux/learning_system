<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Verify Email — Campus Portal</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800;900&family=Outfit:wght@700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
body { font-family: 'Plus Jakarta Sans', sans-serif; }
.glass { background: rgba(255,255,255,0.08); backdrop-filter: blur(16px); border: 1px solid rgba(255,255,255,0.15); }
.inp { width:100%; padding:.7rem 1rem; border-radius:.875rem; border:1px solid #d1fae5; font-size:.85rem; background:rgba(255,255,255,0.9); color:#0f172a; transition:all .2s; outline:none; letter-spacing:.35em; text-align:center; font-weight:800; font-size:1.25rem; }
.inp:focus { border-color:#059669; box-shadow:0 0 0 3px rgba(5,150,105,.15); background:#fff; }
.btn-primary { width:100%; padding:.85rem; border-radius:.875rem; background:linear-gradient(135deg,#059669,#0d9488); color:#fff; font-weight:800; font-size:.875rem; border:none; cursor:pointer; transition:all .2s; }
.btn-primary:hover { background:linear-gradient(135deg,#047857,#0f766e); transform:translateY(-1px); }
</style>
</head>
<body class="min-h-screen bg-gradient-to-br from-emerald-900 via-teal-900 to-slate-900 flex items-center justify-center p-4">

<div class="fixed inset-0 overflow-hidden pointer-events-none">
    <div class="absolute top-20 left-20 w-96 h-96 bg-emerald-500/10 rounded-full blur-3xl animate-pulse"></div>
    <div class="absolute bottom-20 right-20 w-80 h-80 bg-teal-500/10 rounded-full blur-3xl animate-pulse" style="animation-delay:1.5s"></div>
</div>

<div class="relative z-10 w-full max-w-md">
    <div class="text-center mb-8">
        <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-gradient-to-br from-emerald-400 to-teal-500 shadow-2xl shadow-emerald-500/30 mb-4">
            <i class="fa-solid fa-envelope-circle-check text-white text-2xl"></i>
        </div>
        <h1 class="text-2xl font-black text-white font-outfit">Verify Your Email</h1>
        <p class="text-emerald-300 text-sm mt-1">We sent a 6-digit OTP to your college email</p>
        @if(isset($email))
        <p class="text-emerald-400 text-xs mt-1 font-semibold">{{ $email }}</p>
        @endif
    </div>

    @if(session('success'))
    <div class="glass rounded-2xl p-4 mb-4 text-emerald-200 text-sm flex items-center gap-2">
        <i class="fa-solid fa-circle-check text-emerald-400"></i> {{ session('success') }}
    </div>
    @endif
    @if(session('error') || session('info'))
    <div class="glass rounded-2xl p-4 mb-4 text-amber-200 text-sm flex items-center gap-2">
        <i class="fa-solid fa-circle-info text-amber-400"></i> {{ session('error') ?? session('info') }}
    </div>
    @endif

    <div class="glass rounded-3xl p-7">
        <form method="POST" action="{{ route('campus.verify-email.post') }}">
            @csrf
            <div class="space-y-5">
                <div>
                    <label class="block text-xs font-bold text-emerald-300 mb-2 text-center">Enter 6-Digit OTP</label>
                    <input type="text" name="otp" maxlength="6" pattern="\d{6}"
                           class="inp" placeholder="000000" required autofocus
                           autocomplete="one-time-code">
                    @error('otp')
                    <p class="text-rose-400 text-xs mt-1.5 text-center">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-primary">
                    <i class="fa-solid fa-check-circle mr-2"></i> Verify Email
                </button>
            </div>
        </form>

        <div class="mt-5 pt-4 border-t border-white/10 text-center">
            <p class="text-emerald-300/70 text-xs mb-3">Didn't receive the OTP?</p>
            <form method="POST" action="{{ route('campus.resend-otp') }}">
                @csrf
                <button type="submit" class="text-emerald-300 hover:text-white text-xs font-bold transition">
                    <i class="fa-solid fa-rotate-right mr-1"></i> Resend OTP
                </button>
            </form>
        </div>
    </div>

    <p class="text-center mt-5">
        <a href="{{ route('campus.login') }}" class="text-emerald-400/60 hover:text-emerald-300 text-xs transition">
            ← Back to Login
        </a>
    </p>
</div>
</body>
</html>
