<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Otorisasi MCP | HVM Digital</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&display=swap" rel="stylesheet">
<style>
* { box-sizing:border-box; }
body {
    margin:0; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px;
    background:#07090d; color:#f8fafc; font-family:'Montserrat',sans-serif;
}
.card {
    width:100%; max-width:440px; background:#0f1218; border:1px solid rgba(255,255,255,0.1);
    border-radius:22px; padding:28px; box-shadow:0 24px 60px rgba(0,0,0,0.55);
}
.logo { height:30px; width:auto; display:block; margin:0 auto 18px; }
.badge {
    display:inline-flex; align-items:center; gap:6px; padding:4px 12px; border-radius:999px;
    background:rgba(184,248,59,0.14); border:1px solid rgba(184,248,59,0.35); color:#b8f83b;
    font-size:0.7rem; font-weight:800; letter-spacing:0.6px; text-transform:uppercase; margin-bottom:14px;
}
h1 { margin:0 0 8px; font-size:1.22rem; font-weight:800; }
p { margin:0 0 18px; font-size:0.82rem; color:#94a3b8; line-height:1.55; }
.box {
    background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.08);
    border-radius:14px; padding:12px 14px; font-size:0.78rem; margin-bottom:20px; line-height:1.6;
}
.btn {
    width:100%; padding:13px 18px; border:none; border-radius:12px; cursor:pointer;
    background:#b8f83b; color:#0f172a; font-family:inherit; font-size:0.88rem; font-weight:800;
}
.btn:hover { filter:brightness(1.04); }
</style>
</head>
<body>
<div class="card">
    <img src="{{ asset('uploads/logohvm.png') }}" alt="HVM Digital" class="logo">
    <div style="text-align:center;">
        <span class="badge"><i class="fa-solid fa-shield-halved"></i> Super Admin Only</span>
    </div>
    <h1>Otorisasi Voice-to-MCP</h1>
    <p>Aplikasi <strong>{{ $clientId }}</strong> meminta izin terhubung ke MCP Gateway internal HVM Digital atas nama akun <strong>{{ $adminName }}</strong>.</p>
    <div class="box">
        <div><i class="fa-solid fa-check" style="color:#b8f83b;margin-right:6px;"></i> Catat &amp; revisi transaksi (dengan batas aman)</div>
        <div><i class="fa-solid fa-check" style="color:#b8f83b;margin-right:6px;"></i> Kelola CRM prospek, milestone, &amp; draf invoice</div>
        <div><i class="fa-solid fa-lock" style="color:#b8f83b;margin-right:6px;"></i> Terproteksi Audit Log &amp; Soft Delete</div>
    </div>
    <form method="POST" action="{{ route('oauth.approve') }}">
        @csrf
        <input type="hidden" name="redirect_uri" value="{{ $redirectUri }}">
        <input type="hidden" name="state" value="{{ $state }}">
        <input type="hidden" name="client_id" value="{{ $clientId }}">
        <input type="hidden" name="code_challenge" value="{{ $codeChallenge }}">
        <input type="hidden" name="code_challenge_method" value="{{ $codeChallengeMethod }}">
        <button type="submit" class="btn">Izinkan Koneksi MCP</button>
    </form>
</div>
</body>
</html>
