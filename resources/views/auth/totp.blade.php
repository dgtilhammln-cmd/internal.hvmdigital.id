<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#060709">
    <title>Verifikasi 2FA | HVM Digital Internal</title>
    <link rel="shortcut icon" href="{{ asset('uploads/icon.png') }}" type="image/x-icon">
    <script>
        (function(){
            var t = localStorage.getItem('hvm_theme') || 'dark';
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css" rel="stylesheet">
    <style>
        :root { --bg-outer:#050608; --bg-card:#0e1015; --text-main:#fff; --text-sub:#9ca3af; --pill-input:#1b1c21; --pill-border:rgba(255,255,255,0.08); --lime:#c6f832; --lime-ink:#111318; }
        html[data-theme="light"] { --bg-outer:#eef1f5; --bg-card:#fff; --text-main:#111318; --text-sub:#6b7280; --pill-input:#f3f5f8; --pill-border:rgba(17,24,39,0.08); --lime:#b8f83b; }
        * { box-sizing:border-box; margin:0; padding:0; }
        body { font-family:'Montserrat',sans-serif; background:var(--bg-outer); color:var(--text-main); min-height:100dvh; display:flex; align-items:center; justify-content:center; padding:18px; }
        .card { width:100%; max-width:400px; background:var(--bg-card); border:1px solid var(--pill-border); border-radius:26px; padding:28px 24px; text-align:center; box-shadow:0 24px 50px rgba(0,0,0,0.35); }
        .ico { width:54px; height:54px; border-radius:18px; background:rgba(184,248,59,0.14); color:var(--lime); display:inline-flex; align-items:center; justify-content:center; font-size:1.4rem; margin-bottom:14px; }
        h1 { font-size:1.25rem; font-weight:800; margin-bottom:6px; }
        p { font-size:0.8rem; color:var(--text-sub); line-height:1.5; margin-bottom:18px; }
        .err { background:rgba(248,113,113,0.14); border:1px solid rgba(248,113,113,0.35); color:#f87171; padding:10px 12px; border-radius:12px; font-size:0.78rem; font-weight:700; margin-bottom:14px; }
        .otp-inp { width:100%; background:var(--pill-input); border:1px solid var(--pill-border); border-radius:16px; padding:14px; color:var(--text-main); font-size:1.5rem; font-weight:800; letter-spacing:8px; text-align:center; font-family:inherit; outline:none; margin-bottom:14px; }
        .otp-inp:focus { border-color:var(--lime); }
        .btn { width:100%; background:var(--lime); color:var(--lime-ink); border:none; border-radius:999px; padding:13px; font-size:0.86rem; font-weight:800; cursor:pointer; font-family:inherit; }
        .back-link { display:inline-block; margin-top:14px; font-size:0.76rem; color:var(--text-sub); text-decoration:none; font-weight:600; }
    </style>
</head>
<body>
    <div class="card">
        <div class="ico"><i class="fa-solid fa-shield-halved"></i></div>
        <h1>Verifikasi 2FA</h1>
        <p>Masukkan 6 digit kode dari aplikasi Authenticator Anda untuk melanjutkan masuk.</p>

        @if(session('totp_error'))
            <div class="err">{{ session('totp_error') }}</div>
        @endif

        <form method="POST" action="{{ route('login.2fa.verify') }}">
            @csrf
            <input type="text" name="code" class="otp-inp" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code" placeholder="000000" autofocus required>
            <button type="submit" class="btn">Verifikasi &amp; Masuk</button>
        </form>
        <a href="{{ route('login') }}" class="back-link"><i class="fa-solid fa-arrow-left"></i> Kembali ke Login</a>
    </div>
</body>
</html>
