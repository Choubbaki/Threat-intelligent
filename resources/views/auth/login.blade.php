<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="ThreatBoard Admin Login — Cybersecurity Intelligence Platform" />
    <title>ThreatBoard — Secure Login</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet" />

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #0a0f1e;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        /* ── Animated grid background ── */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(rgba(239,68,68,0.04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(239,68,68,0.04) 1px, transparent 1px);
            background-size: 40px 40px;
            z-index: 0;
        }

        /* ── Glowing orb behind card ── */
        body::after {
            content: '';
            position: fixed;
            width: 600px; height: 600px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(239,68,68,0.07) 0%, transparent 70%);
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            z-index: 0;
            pointer-events: none;
        }

        /* ── Card ── */
        .login-card {
            position: relative;
            z-index: 1;
            background: rgba(13, 21, 38, 0.95);
            border: 1px solid rgba(239,68,68,0.2);
            border-radius: 20px;
            padding: 40px 44px;
            width: 100%;
            max-width: 420px;
            box-shadow:
                0 0 0 1px rgba(239,68,68,0.05),
                0 24px 64px rgba(0,0,0,0.6),
                0 0 80px rgba(239,68,68,0.05);
            backdrop-filter: blur(12px);
        }

        /* ── Shield scan animation ── */
        @keyframes scanLine {
            0%   { top: 0;   opacity: 0; }
            10%  { opacity: 1; }
            90%  { opacity: 1; }
            100% { top: 100%; opacity: 0; }
        }
        .shield-wrap { position: relative; display: inline-block; }
        .shield-scan {
            position: absolute;
            left: 0; right: 0; height: 2px;
            background: linear-gradient(90deg, transparent, #ef4444, transparent);
            animation: scanLine 2.5s ease-in-out infinite;
            border-radius: 1px;
        }

        /* ── Pulse badge ── */
        @keyframes pulse-dot {
            0%, 100% { opacity: 1; transform: scale(1); }
            50%       { opacity: 0.4; transform: scale(1.5); }
        }
        .pulse-dot { animation: pulse-dot 1.5s ease-in-out infinite; }

        /* ── Input ── */
        .tb-input {
            width: 100%;
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 10px;
            padding: 11px 14px 11px 42px;
            color: #e2e8f0;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
            font-family: 'Inter', sans-serif;
        }
        .tb-input:focus {
            border-color: rgba(239,68,68,0.5);
            box-shadow: 0 0 0 3px rgba(239,68,68,0.08);
        }
        .tb-input::placeholder { color: #475569; }

        /* ── Eye toggle ── */
        #toggle-pw { cursor: pointer; transition: color 0.15s; }
        #toggle-pw:hover { color: #ef4444 !important; }

        /* ── Submit button ── */
        .tb-btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%);
            border: none;
            border-radius: 10px;
            color: white;
            font-weight: 700;
            font-size: 14px;
            letter-spacing: 0.04em;
            cursor: pointer;
            transition: all 0.2s ease;
            position: relative;
            overflow: hidden;
        }
        .tb-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 28px rgba(239,68,68,0.4);
        }
        .tb-btn:active { transform: translateY(1px); }
        .tb-btn::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(255,255,255,0.1), transparent);
        }

        /* ── Error alert ── */
        .tb-error {
            background: rgba(239,68,68,0.08);
            border: 1px solid rgba(239,68,68,0.3);
            border-radius: 10px;
            padding: 10px 14px;
            color: #fca5a5;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* ── Fade in animation ── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .login-card { animation: fadeUp 0.5s ease forwards; }

        /* ── Checkbox ── */
        input[type="checkbox"] { accent-color: #ef4444; }

        /* ── Security indicators ── */
        .sec-badge {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 10px;
            color: #475569;
            font-family: 'JetBrains Mono', monospace;
        }
        .sec-dot { width: 5px; height: 5px; border-radius: 50%; background: #22c55e; }
    </style>
</head>
<body>

<div class="login-card">

    <!-- Header -->
    <div class="text-center mb-8">
        <!-- Shield logo with scan effect -->
        <div class="flex justify-center mb-4">
            <div class="shield-wrap">
                <div class="shield-scan"></div>
                <svg width="52" height="52" viewBox="0 0 36 36" fill="none">
                    <path d="M18 2L4 8v10c0 8.3 5.9 16 14 18 8.1-2 14-9.7 14-18V8L18 2Z" fill="rgba(239,68,68,0.12)" stroke="#ef4444" stroke-width="1.5"/>
                    <path d="M13 18l3 3 7-7" stroke="#ef4444" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
        </div>

        <h1 class="text-2xl font-extrabold tracking-wide text-white mb-1">
            Threat<span class="text-red-500">Board</span>
        </h1>
        <p class="text-slate-500 text-xs font-medium tracking-widest uppercase mb-3">Cybersecurity Intelligence</p>

        <!-- Status badge -->
        <div class="inline-flex items-center gap-2 bg-[#0a0f1e] border border-green-500/20 rounded-full px-3 py-1">
            <span class="pulse-dot inline-block w-1.5 h-1.5 rounded-full bg-green-400"></span>
            <span class="text-green-400 text-[10px] font-semibold tracking-widest uppercase">System Online</span>
        </div>
    </div>

    <!-- Access restricted label -->
    <div class="text-center mb-6">
        <span class="text-slate-500 text-xs font-mono tracking-wider">⚠ RESTRICTED ACCESS — ADMIN ONLY</span>
    </div>

    <!-- Error messages -->
    @if ($errors->any())
        <div class="tb-error mb-5">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            {{ $errors->first() }}
        </div>
    @endif

    <!-- Login form -->
    <form method="POST" action="/login" autocomplete="off" id="login-form">
        @csrf

        <!-- Email -->
        <div class="mb-4 relative">
            <label class="block text-xs font-semibold text-slate-400 mb-1.5 tracking-wider uppercase">Email Address</label>
            <div class="relative">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-600" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>
                </svg>
                <input
                    id="email"
                    name="email"
                    type="email"
                    class="tb-input"
                    placeholder="admin@threatboard.io"
                    value="{{ old('email') }}"
                    required
                    autofocus
                />
            </div>
        </div>

        <!-- Password -->
        <div class="mb-5 relative">
            <label class="block text-xs font-semibold text-slate-400 mb-1.5 tracking-wider uppercase">Password</label>
            <div class="relative">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-600" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
                <input
                    id="password"
                    name="password"
                    type="password"
                    class="tb-input pr-10"
                    placeholder="••••••••••••••••"
                    required
                />
                <!-- Eye toggle -->
                <span id="toggle-pw" onclick="togglePw()" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-600">
                    <svg id="eye-open" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" style="display:none"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg id="eye-closed" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                </span>
            </div>
        </div>

        <!-- Remember me -->
        <div class="flex items-center gap-2 mb-6">
            <input type="checkbox" id="remember" name="remember" class="w-3.5 h-3.5 rounded" />
            <label for="remember" class="text-slate-400 text-xs cursor-pointer">Keep me signed in for 30 days</label>
        </div>

        <!-- Submit -->
        <button type="submit" class="tb-btn" id="submit-btn">
            <span id="btn-text">ACCESS DASHBOARD</span>
        </button>
    </form>

    <!-- Security footer -->
    <div class="mt-8 pt-5 border-t border-white/5 flex items-center justify-between">
        <div class="sec-badge"><span class="sec-dot"></span> TLS 1.3 Encrypted</div>
        <div class="sec-badge"><span class="sec-dot"></span> Rate Limited</div>
        <div class="sec-badge"><span class="sec-dot"></span> CSRF Protected</div>
    </div>
</div>

<script>
function togglePw() {
    const pw = document.getElementById('password');
    const open = document.getElementById('eye-open');
    const closed = document.getElementById('eye-closed');
    if (pw.type === 'password') {
        pw.type = 'text';
        open.style.display = 'block';
        closed.style.display = 'none';
    } else {
        pw.type = 'password';
        open.style.display = 'none';
        closed.style.display = 'block';
    }
}

// Button loading state on submit
document.getElementById('login-form').addEventListener('submit', function() {
    const btn = document.getElementById('submit-btn');
    const txt = document.getElementById('btn-text');
    btn.disabled = true;
    txt.innerHTML = '<svg class="inline animate-spin mr-2" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>AUTHENTICATING...';
});
</script>
</body>
</html>
