<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>HVM Digital - Internal Access</title>
    <script>
        (function(){
            var t = localStorage.getItem('hvm_theme') || 'dark';
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
    <link rel="shortcut icon" href="{{ asset('uploads/icon.png') }}" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --bg-color: #050505;
            --neon-1: #a1ff5a;
            --neon-2: #4efdc4;
            --glass-border: rgba(255, 255, 255, 0.07);
            --text-white: #ffffff;
            --text-muted: #8b8b93;
            --gradient-main: linear-gradient(135deg, var(--neon-1), var(--neon-2));
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Montserrat', sans-serif; }
        body {
            background-color: var(--bg-color);
            background-image:
                radial-gradient(ellipse 55% 50% at 5% 50%, rgba(161,255,90,0.06) 0%, transparent 70%),
                radial-gradient(ellipse 45% 55% at 95% 50%, rgba(78,253,196,0.05) 0%, transparent 70%);
            color: var(--text-white);
            height: 100vh;
            height: 100dvh;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100vw;
        }
        .split-wrapper {
            display: flex;
            width: 88%;
            max-width: 980px;
            height: 580px;
            border-radius: 28px;
            overflow: hidden;
            box-shadow:
                0 0 0 1px rgba(161,255,90,0.10),
                0 40px 100px rgba(0,0,0,0.75),
                0 0 60px rgba(161,255,90,0.03);
            animation: popIn 0.75s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        .left-panel {
            flex: 1.1;
            background:
                radial-gradient(ellipse 90% 60% at 15% 15%, rgba(161,255,90,0.11) 0%, transparent 55%),
                radial-gradient(ellipse 70% 70% at 85% 85%, rgba(78,253,196,0.09) 0%, transparent 55%),
                linear-gradient(155deg, #0c160c 0%, #080e08 45%, #050505 100%);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 42px 38px;
            position: relative;
            overflow: hidden;
            border-right: 1px solid rgba(161,255,90,0.07);
        }
        .left-top, .left-bottom { position: relative; z-index: 1; }
        .left-logo { height: 36px; width: auto; object-fit: contain; margin-bottom: 28px; display: block; }
        .badge-pill {
            background: rgba(161,255,90,0.08);
            border: 1px solid rgba(161,255,90,0.22);
            padding: 6px 16px;
            border-radius: 50px;
            font-size: 0.68rem;
            color: var(--neon-1);
            display: inline-flex; align-items: center; gap: 7px;
            letter-spacing: 1.5px; text-transform: uppercase;
            margin-bottom: 22px;
        }
        .accent-line { width: 44px; height: 3px; background: var(--gradient-main); border-radius: 2px; margin-bottom: 20px; }
        .left-title { font-size: 2.1rem; font-weight: 800; line-height: 1.18; color: #fff; margin-bottom: 14px; }
        .left-title span {
            display: block;
            background: var(--gradient-main);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 0 14px rgba(161,255,90,0.35));
        }
        .left-desc { font-size: 0.82rem; color: var(--text-muted); line-height: 1.7; max-width: 258px; }
        .left-bottom { display: flex; flex-direction: column; gap: 10px; }
        .info-card {
            background: rgba(161,255,90,0.04);
            border: 1px solid rgba(161,255,90,0.09);
            border-radius: 14px; padding: 13px 16px;
            display: flex; align-items: center; gap: 14px;
            transition: background 0.3s, border-color 0.3s;
        }
        .info-card:first-child { border-left: 2px solid var(--neon-1); }
        .info-card:last-child  { border-left: 2px solid var(--neon-2); }
        .info-card i {
            font-size: 1.2rem;
            background: var(--gradient-main);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            width: 20px; text-align: center;
        }
        .info-card h4 { font-size: 0.82rem; font-weight: 700; color: #d4ffd4; margin: 0; }
        .info-card p  { font-size: 0.62rem; color: #5b8c5b; margin: 0; text-transform: uppercase; letter-spacing: 1px; }
        .right-panel {
            flex: 1;
            background: #070707;
            display: flex; flex-direction: column; justify-content: center;
            padding: 50px 44px;
            position: relative;
        }
        .right-panel::before {
            content: '';
            position: absolute; top: 0; left: 50%;
            transform: translateX(-50%);
            width: 55%; height: 2px;
            background: var(--gradient-main);
            box-shadow: 0 0 20px rgba(161,255,90,0.7), 0 0 50px rgba(78,253,196,0.35);
            border-radius: 0 0 8px 8px;
        }
        .right-logo { height: 30px; width: auto; object-fit: contain; margin-bottom: 24px; display: block; }
        .login-title    { font-size: 1.65rem; font-weight: 800; color: #fff; margin-bottom: 5px; }
        .login-subtitle { font-size: 0.78rem; color: #666; margin-bottom: 28px; }
        .error-msg {
            background: rgba(255,69,96,0.08); border: 1px solid rgba(255,69,96,0.35);
            color: #ff4560; padding: 11px 14px; border-radius: 10px;
            margin-bottom: 18px; font-size: 0.82rem; font-weight: 600;
            display: flex; align-items: center; gap: 9px;
        }
        .input-group { margin-bottom: 16px; }
        .input-group label {
            display: block; color: #666;
            font-size: 0.7rem; font-weight: 700;
            margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.8px;
        }
        .glass-input {
            width: 100%; padding: 13px 15px;
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 11px; color: #fff; outline: none;
            font-size: 0.92rem; transition: border-color 0.25s, background 0.25s, box-shadow 0.25s;
        }
        .glass-input::placeholder { color: #3a3a3a; }
        .glass-input:focus {
            border-color: rgba(161,255,90,0.45);
            background: rgba(161,255,90,0.04);
            box-shadow: 0 0 0 3px rgba(161,255,90,0.06);
        }
        .btn-submit {
            width: 100%; padding: 14px;
            background: var(--gradient-main);
            color: #040804; border: none; border-radius: 11px;
            font-weight: 800; font-size: 0.9rem; cursor: pointer;
            margin-top: 6px; transition: transform 0.25s, box-shadow 0.25s;
            letter-spacing: 0.8px; text-transform: uppercase;
            box-shadow: 0 4px 28px rgba(161,255,90,0.28);
            display: flex; align-items: center; justify-content: center; gap: 10px;
        }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 10px 38px rgba(78,253,196,0.38); }
        .footer-text { margin-top: 22px; color: #555; font-size: 0.68rem; text-align: center; }
        .login-theme-btn {
            position: absolute; top: 18px; right: 18px;
            background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1);
            color: #ddd; border-radius: 50px; padding: 7px 12px; font-size: 0.72rem; font-weight: 700;
            cursor: pointer; display: inline-flex; align-items: center; gap: 6px;
        }
        html[data-theme="light"] body { background: #f3f5f8; color: #111318; }
        html[data-theme="light"] .split-wrapper { box-shadow: 0 24px 70px rgba(17,24,39,0.08); border: 1px solid rgba(17,24,39,0.06); }
        html[data-theme="light"] .left-panel { background: linear-gradient(155deg, #f7fce9 0%, #eef7db 100%); border-right-color: rgba(17,24,39,0.06); }
        html[data-theme="light"] .left-title { color: #111318; }
        html[data-theme="light"] .left-title span { background: linear-gradient(135deg, #4d7c0f, #0d9488); -webkit-background-clip: text; -webkit-text-fill-color: transparent; filter: none; }
        html[data-theme="light"] .left-logo, html[data-theme="light"] .right-logo { filter: invert(1) contrast(1.2); }
        html[data-theme="light"] .badge-pill { background: #b8f83b; color: #111318; border-color: transparent; }
        html[data-theme="light"] .info-card { background: #ffffff; border-color: rgba(17,24,39,0.06); }
        html[data-theme="light"] .info-card h4 { color: #111318; }
        html[data-theme="light"] .info-card p { color: #6b7280; }
        html[data-theme="light"] .right-panel { background: #ffffff; }
        html[data-theme="light"] .login-title { color: #111318; }
        html[data-theme="light"] .login-subtitle, html[data-theme="light"] .input-group label { color: #6b7280; }
        html[data-theme="light"] .glass-input { background: #f4f6f9; border-color: rgba(17,24,39,0.1); color: #111318; font-size: 16px; }
        html[data-theme="light"] .btn-submit { background: #17181e; color: #ffffff; box-shadow: 0 8px 24px rgba(23,24,30,0.2); }
        html[data-theme="light"] .login-theme-btn { background: #f1f3f6; border-color: rgba(17,24,39,0.1); color: #111318; }
        @keyframes popIn {
            from { opacity: 0; transform: scale(0.93) translateY(28px); }
            to   { opacity: 1; transform: scale(1) translateY(0); }
        }
        @media (max-width: 768px) {
            body { align-items: stretch; justify-content: stretch; }
            .split-wrapper { flex-direction: column; width: 100%; height: 100dvh; border-radius: 0; box-shadow: none; }
            .left-panel  { flex: none; padding: 28px 22px 22px; }
            .left-logo   { height: 28px; margin-bottom: 14px; }
            .badge-pill  { display: none; }
            .accent-line { margin-bottom: 10px; }
            .left-title  { font-size: 1.45rem; margin-bottom: 8px; }
            .left-desc   { font-size: 0.78rem; max-width: 100%; }
            .left-bottom { flex-direction: row; gap: 8px; margin-top: 14px; }
            .info-card   { flex: 1; padding: 10px 12px; gap: 8px; }
            .right-panel { flex: 1; padding: 28px 22px; }
            .right-panel::before { display: none; }
            .right-logo  { display: none; }
            .login-title { font-size: 1.35rem; }
        }
    </style>
</head>
<body>
    <div class="split-wrapper">
        <div class="left-panel">
            <div class="left-top">
                <img src="{{ asset('uploads/logohvm.png') }}" alt="HVM Logo" class="left-logo">
                <div class="badge-pill"><i class="fas fa-layer-group"></i> Laravel 13 Engine</div>
                <div class="accent-line"></div>
                <h1 class="left-title">Pusat Data &amp; <span>Operasional Digital.</span></h1>
                <p class="left-desc">Ekosistem terpusat untuk otomasi data, kolaborasi tim, dan pemantauan performa keuangan secara real-time.</p>
            </div>
            <div class="left-bottom">
                <div class="info-card">
                    <i class="fas fa-shield-alt"></i>
                    <div><h4>AMAN</h4><p>CSRF &amp; Session Guard</p></div>
                </div>
                <div class="info-card">
                    <i class="fas fa-bolt"></i>
                    <div><h4>CEPAT</h4><p>Laravel 13 Optimized</p></div>
                </div>
            </div>
        </div>

        <div class="right-panel">
            <button type="button" class="login-theme-btn" onclick="toggleLoginTheme()">
                <i class="fas fa-sun" id="ltIcon"></i><span id="ltLabel">Light</span>
            </button>
            <img src="{{ asset('uploads/logohvm.png') }}" alt="Logo" class="right-logo">
            <h2 class="login-title">Masuk ke Sistem</h2>
            <p class="login-subtitle">Masukkan kredensial akun Anda untuk melanjutkan</p>

            @if(session('login_error'))
                <div class="error-msg">
                    <i class="fas fa-exclamation-triangle"></i> {{ session('login_error') }}
                </div>
            @endif
            @if($errors->any())
                <div class="error-msg">
                    <i class="fas fa-exclamation-triangle"></i> {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}">
                @csrf
                <div class="input-group">
                    <label>Email atau Nama Pengguna</label>
                    <input type="text" name="username" class="glass-input" value="{{ old('username') }}" placeholder="Masukkan email atau username" required autocomplete="username">
                </div>
                <div class="input-group">
                    <label>Kata Sandi</label>
                    <input type="password" name="password" class="glass-input" placeholder="••••••••" required autocomplete="current-password">
                </div>
                <button type="submit" class="btn-submit">
                    Masuk ke Dashboard <i class="fas fa-arrow-right"></i>
                </button>
            </form>

            <p class="footer-text">Dilindungi oleh HVM Secure Gateway &copy; {{ date('Y') }}</p>
        </div>
    </div>
    <script>
        function syncLT(){
            var t = document.documentElement.getAttribute('data-theme') || 'dark';
            var l = t === 'light';
            document.getElementById('ltIcon').className = 'fas ' + (l ? 'fa-moon' : 'fa-sun');
            document.getElementById('ltLabel').textContent = l ? 'Dark' : 'Light';
        }
        function toggleLoginTheme(){
            var t = document.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
            document.documentElement.setAttribute('data-theme', t);
            localStorage.setItem('hvm_theme', t);
            syncLT();
        }
        syncLT();
    </script>
</body>
</html>
