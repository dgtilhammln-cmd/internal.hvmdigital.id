<!DOCTYPE html>
<html lang="id" data-theme="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="HVM Internal">
    <meta name="theme-color" content="#060709" id="loginThemeMeta">
    <title>Masuk | HVM Digital Internal</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="shortcut icon" href="{{ asset('uploads/icon.png') }}" type="image/x-icon">
    <link rel="apple-touch-icon" href="{{ asset('uploads/icon.png') }}">
    <script>
        (function () {
            var t = localStorage.getItem('hvm_theme') || 'dark';
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&display=swap"
        rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --bg-outer: #050608;
            --bg-card: #08090c;
            --glow-top: rgba(184, 248, 59, 0.22);
            --text-main: #ffffff;
            --text-sub: #9ca3af;
            --pill-input: #1b1c21;
            --pill-border: rgba(255, 255, 255, 0.07);
            --lime: #c6f832;
            --lime-ink: #111318;
            --divider: rgba(255, 255, 255, 0.1);
        }

        html[data-theme="light"] {
            --bg-outer: #eef1f5;
            --bg-card: #ffffff;
            --glow-top: rgba(184, 248, 59, 0.35);
            --text-main: #111318;
            --text-sub: #6b7280;
            --pill-input: #f3f5f8;
            --pill-border: rgba(17, 24, 39, 0.08);
            --lime: #b8f83b;
            --lime-ink: #111318;
            --divider: rgba(17, 24, 39, 0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
        }

        body {
            font-family: 'Montserrat', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg-outer);
            color: var(--text-main);
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            transition: background-color 0.25s ease, color 0.25s ease;
        }

        .login-shell {
            width: 100%;
            max-width: 420px;
            background: var(--bg-card);
            background-image: radial-gradient(ellipse 85% 45% at 15% 0%, var(--glow-top) 0%, transparent 65%);
            border: 1px solid var(--pill-border);
            border-radius: 34px;
            padding: 28px 26px 32px;
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.45);
            display: flex;
            flex-direction: column;
            position: relative;
            overflow: hidden;
        }

        html[data-theme="light"] .login-shell {
            box-shadow: 0 24px 60px rgba(17, 24, 39, 0.08);
        }

        .top-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 36px;
        }

        .brand-mark {
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .brand-mark img {
            width: 32px;
            height: 32px;
            object-fit: contain;
            border-radius: 9px;
        }

        .brand-mark span {
            font-size: 0.86rem;
            font-weight: 800;
            letter-spacing: 0.4px;
            color: var(--text-main);
        }

        .theme-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--pill-input);
            border: 1px solid var(--pill-border);
            color: var(--text-main);
            padding: 7px 13px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
        }

        .theme-pill i {
            color: var(--lime);
        }

        html[data-theme="light"] .theme-pill i {
            color: #111318;
        }

        .hero-text {
            margin-bottom: 28px;
        }

        .hero-text h1 {
            font-size: 1.75rem;
            font-weight: 800;
            line-height: 1.2;
            color: var(--text-main);
            margin-bottom: 6px;
            letter-spacing: -0.3px;
        }

        .hero-text p {
            font-size: 0.84rem;
            color: var(--text-sub);
            font-weight: 500;
            line-height: 1.45;
        }

        .error-alert {
            background: rgba(255, 77, 77, 0.12);
            border: 1px solid rgba(255, 77, 77, 0.32);
            color: #ff6b6b;
            padding: 11px 16px;
            border-radius: 16px;
            font-size: 0.78rem;
            font-weight: 600;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 9px;
        }

        .pill-field {
            display: flex;
            align-items: center;
            gap: 12px;
            background: var(--pill-input);
            border: 1px solid var(--pill-border);
            border-radius: 999px;
            height: 54px;
            padding: 0 18px;
            margin-bottom: 14px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .pill-field:focus-within {
            border-color: var(--lime);
            box-shadow: 0 0 0 3px rgba(198, 248, 50, 0.14);
        }

        .pill-ico {
            color: var(--lime);
            font-size: 0.98rem;
            width: 20px;
            text-align: center;
            flex-shrink: 0;
        }

        html[data-theme="light"] .pill-ico {
            color: #65a30d;
        }

        .pill-input {
            flex: 1;
            min-width: 0;
            background: transparent;
            border: none;
            outline: none;
            color: var(--text-main);
            font-size: 16px;
            font-weight: 500;
            font-family: inherit;
        }

        .pill-input::placeholder {
            color: var(--text-sub);
            opacity: 0.75;
            font-size: 0.88rem;
        }

        /* Override Chrome white autofill box */
        .pill-input:-webkit-autofill,
        .pill-input:-webkit-autofill:hover,
        .pill-input:-webkit-autofill:focus {
            -webkit-box-shadow: 0 0 0 1000px var(--pill-input) inset !important;
            -webkit-text-fill-color: var(--text-main) !important;
            caret-color: var(--text-main);
            transition: background-color 9999s ease-out 0s;
        }

        .eye-btn {
            background: none;
            border: none;
            color: var(--text-sub);
            font-size: 0.92rem;
            cursor: pointer;
            padding: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .meta-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 6px 6px 24px;
            font-size: 0.78rem;
            color: var(--text-sub);
        }

        .remember-lbl {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            cursor: pointer;
            font-weight: 600;
            user-select: none;
        }

        .remember-lbl input {
            appearance: none;
            -webkit-appearance: none;
            width: 18px;
            height: 18px;
            border-radius: 6px;
            border: 1.5px solid var(--text-sub);
            background: transparent;
            cursor: pointer;
            position: relative;
        }

        .remember-lbl input:checked {
            background: var(--lime);
            border-color: var(--lime);
        }

        .remember-lbl input:checked::after {
            content: '✓';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 11px;
            font-weight: 900;
            color: var(--lime-ink);
        }

        .btn-login-pill {
            width: 100%;
            height: 54px;
            border-radius: 999px;
            border: none;
            background: var(--lime);
            color: var(--lime-ink);
            font-size: 0.95rem;
            font-weight: 800;
            font-family: inherit;
            cursor: pointer;
            box-shadow: 0 8px 26px rgba(198, 248, 50, 0.28);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .btn-login-pill:hover {
            transform: translateY(-1px);
            box-shadow: 0 12px 32px rgba(198, 248, 50, 0.38);
        }

        .btn-login-pill:active {
            transform: scale(0.99);
        }

        .or-divider {
            display: flex;
            align-items: center;
            gap: 14px;
            margin: 26px 0 18px;
            color: var(--text-sub);
            font-size: 0.74rem;
            font-weight: 600;
        }

        .or-divider::before,
        .or-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--divider);
        }

        .bottom-note {
            text-align: center;
            font-size: 0.74rem;
            color: var(--text-sub);
            font-weight: 500;
        }

        .bottom-note strong {
            color: var(--lime);
            font-weight: 700;
        }

        html[data-theme="light"] .bottom-note strong {
            color: #4d7c0f;
        }

        @media (max-width: 520px) {
            body {
                padding: 0;
                background: var(--bg-card);
                align-items: stretch;
            }

            .login-shell {
                max-width: 100%;
                min-height: 100dvh;
                border-radius: 0;
                border: none;
                box-shadow: none !important;
                padding: calc(20px + env(safe-area-inset-top, 0px)) 22px calc(28px + env(safe-area-inset-bottom, 0px));
                justify-content: center;
            }

            .top-row {
                position: absolute;
                top: calc(18px + env(safe-area-inset-top, 0px));
                left: 22px;
                right: 22px;
                margin-bottom: 0;
            }
        }
    </style>
</head>

<body>
    <div class="login-shell">
        <div class="top-row">
            <div class="brand-mark">
                <img src="{{ asset('uploads/icon.png') }}" alt="HVM">
                <span>HVM Digital</span>
            </div>
            <button type="button" class="theme-pill" onclick="toggleLoginTheme()">
                <i class="fa-solid fa-sun" id="ltIcon"></i>
                <span id="ltLabel">Light</span>
            </button>
        </div>

        <div class="hero-text">
            <h1>Welcome Back!</h1>
            <p>Masuk untuk mengelola operasional HVM Digital.</p>
        </div>

        @if(session('login_error'))
            <div class="error-alert">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span>{{ session('login_error') }}</span>
            </div>
        @endif
        @if($errors->any())
            <div class="error-alert">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}">
            @csrf
            <input type="text" name="hvm_hp_x9" tabindex="-1" autocomplete="new-password" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0;pointer-events:none;">
            <div class="pill-field">
                <i class="fa-solid fa-envelope pill-ico"></i>
                <input type="text" name="username" class="pill-input" value="{{ old('username') }}"
                    placeholder="Your Email or Username" required autocomplete="username">
            </div>

            <div class="pill-field">
                <i class="fa-solid fa-key pill-ico"></i>
                <input type="password" name="password" id="passInput" class="pill-input" placeholder="Your Password"
                    required autocomplete="current-password">
                <button type="button" class="eye-btn" onclick="togglePass()" aria-label="Lihat Password">
                    <i class="fa-regular fa-eye" id="passEye"></i>
                </button>
            </div>

            <div class="meta-row">
                <label class="remember-lbl">
                    <input type="checkbox" name="remember" checked>
                    <span>Remember Me</span>
                </label>
                <a href="{{ route('password.forgot') }}" style="color:inherit;text-decoration:none;font-weight:500;">Ganti Password</a>
            </div>

            <button type="submit" class="btn-login-pill">Login</button>
            <button type="button" id="btnPasskeyLogin" onclick="loginWithPasskey()" style="display:none;width:100%;margin-top:10px;padding:11px;border-radius:999px;border:1px solid var(--pill-border);background:transparent;color:var(--text-main);font-size:0.8rem;font-weight:600;cursor:pointer;align-items:center;justify-content:center;gap:8px;font-family:inherit;">
                <i class="fa-solid fa-fingerprint" style="color:#b8f83b;"></i>
                <span>Login dengan Biometrik</span>
            </button>
            <div id="passkeyMsg" style="font-size:0.72rem;color:#f87171;text-align:center;margin-top:6px;"></div>
        </form>

        <div class="or-divider">HVM Secure Gateway</div>

        <div class="bottom-note">
            Ekosistem Internal &bull; &copy; <span id="loginYear">{{ date('Y') }}</span>
        </div>
    </div>

    <script>
        (function(){ var y = document.getElementById('loginYear'); if (y) y.textContent = new Date().getFullYear(); })();
        if (window.PublicKeyCredential) {
            var pkBtn = document.getElementById('btnPasskeyLogin');
            if (pkBtn) pkBtn.style.display = 'inline-flex';
        }
        function b64uToBuf(s) {
            s = s.replace(/-/g, '+').replace(/_/g, '/');
            while (s.length % 4) s += '=';
            var bin = atob(s), arr = new Uint8Array(bin.length);
            for (var i = 0; i < bin.length; i++) arr[i] = bin.charCodeAt(i);
            return arr.buffer;
        }
        function bufToB64u(buf) {
            var bin = '', bytes = new Uint8Array(buf);
            for (var i = 0; i < bytes.byteLength; i++) bin += String.fromCharCode(bytes[i]);
            return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
        }
        async function loginWithPasskey() {
            var msg = document.getElementById('passkeyMsg');
            var csrf = document.querySelector('input[name="_token"]')?.value || '';
            msg.textContent = '';
            try {
                var r1 = await fetch('{{ route('passkey.login.options') }}', { method: 'POST', headers: {'Accept':'application/json','X-CSRF-TOKEN':csrf} });
                var j1 = await r1.json();
                if (!r1.ok || !j1.ok) { msg.textContent = j1.message || 'Gagal memulai biometrik.'; return; }
                var opts = j1.options;
                opts.challenge = b64uToBuf(opts.challenge);
                var cred = await navigator.credentials.get({ publicKey: opts });
                if (!cred) { msg.textContent = 'Verifikasi dibatalkan.'; return; }
                var payload = {
                    credentialId: bufToB64u(cred.rawId),
                    clientDataJSON: bufToB64u(cred.response.clientDataJSON),
                    authenticatorData: bufToB64u(cred.response.authenticatorData),
                    signature: bufToB64u(cred.response.signature),
                };
                var r2 = await fetch('{{ route('passkey.login.verify') }}', {
                    method: 'POST',
                    headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},
                    body: JSON.stringify(payload)
                });
                var j2 = await r2.json();
                if (!r2.ok || !j2.ok) { msg.textContent = j2.message || 'Verifikasi biometrik gagal.'; return; }
                window.location.href = j2.redirect || '/dashboard';
            } catch (e) {
                msg.textContent = 'Verifikasi biometrik dibatalkan atau belum terdaftar di perangkat ini.';
            }
        }
        function togglePass() {
            var inp = document.getElementById('passInput');
            var eye = document.getElementById('passEye');
            if (inp.type === 'password') {
                inp.type = 'text';
                eye.className = 'fa-regular fa-eye-slash';
            } else {
                inp.type = 'password';
                eye.className = 'fa-regular fa-eye';
            }
        }
        function syncLT() {
            var t = document.documentElement.getAttribute('data-theme') || 'dark';
            var l = t === 'light';
            document.getElementById('ltIcon').className = 'fa-solid ' + (l ? 'fa-moon' : 'fa-sun');
            document.getElementById('ltLabel').textContent = l ? 'Dark' : 'Light';
            var m = document.getElementById('loginThemeMeta');
            if (m) m.setAttribute('content', l ? '#ffffff' : '#060709');
        }
        function toggleLoginTheme() {
            var t = document.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
            document.documentElement.setAttribute('data-theme', t);
            localStorage.setItem('hvm_theme', t);
            syncLT();
        }
        syncLT();
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/sw.js').catch(function () { });
            });
        }
    </script>
</body>

</html>