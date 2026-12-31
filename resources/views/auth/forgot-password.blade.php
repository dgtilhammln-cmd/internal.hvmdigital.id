<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Reset Password | HVM Digital</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Montserrat',sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #0a0d12;
            color: #f8fafc;
            padding: 20px;
        }

        .box {
            width: 100%;
            max-width: 400px;
            background: #11151d;
            border: 1px solid rgba(255,255,255,.09);
            border-radius: 26px;
            padding: 28px 24px;
            box-shadow: 0 24px 60px rgba(0,0,0,.45);
        }

        h1 {
            font-size: 1.18rem;
            font-weight: 600;
            margin-bottom: 5px;
        }

        p {
            font-size: 0.76rem;
            color: #94a3b8;
            line-height: 1.5;
            margin-bottom: 18px;
        }

        label {
            display: block;
            font-size: 0.7rem;
            color: #94a3b8;
            margin-bottom: 5px;
            font-weight: 500;
        }

        input {
            width: 100%;
            padding: 11px 13px;
            border-radius: 12px;
            border: 1px solid rgba(255,255,255,.12);
            background: #0c1017;
            color: #f8fafc;
            font-size: 0.84rem;
            outline: none;
            margin-bottom: 12px;
        }

        input:focus {
            border-color: #b8f83b;
        }

        button {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 999px;
            background: #b8f83b;
            color: #0f172a;
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
        }

        button:disabled {
            opacity: .6;
            cursor: not-allowed;
        }

        .msg {
            font-size: 0.74rem;
            margin-top: 10px;
            text-align: center;
            line-height: 1.45;
        }

        .back {
            display: block;
            text-align: center;
            margin-top: 16px;
            font-size: 0.74rem;
            color: #94a3b8;
            text-decoration: none;
        }

        .back:hover {
            color: #fff;
        }
    </style>
</head>
<body>
    <div class="box">
        <h1>Reset Password</h1>
        <p>Masukkan email terdaftar Anda untuk menerima kode OTP 6 digit dan mengatur password baru.</p>

        <div id="step1">
            <label>Email Terdaftar</label>
            <input type="email" id="fpEmail" placeholder="nama@emailanda" autocomplete="email">
            <button type="button" id="btnSendOtp" onclick="sendOtp()">Kirim Kode OTP</button>
        </div>

        <div id="step2" style="display:none;">
            <label>Kode OTP (6 digit dari Email)</label>
            <input type="text" id="fpOtp" inputmode="numeric" maxlength="6" placeholder="123456"
                style="letter-spacing:6px;text-align:center;font-weight:600;">
            <label>Password Baru (min. 6 karakter)</label>
            <input type="password" id="fpNewPass" placeholder="••••••••" autocomplete="new-password">
            <button type="button" id="btnReset" onclick="resetPass()">Simpan Password Baru</button>
        </div>

        <div class="msg" id="fpMsg"></div>
        <a href="{{ route('login') }}" class="back">&larr; Kembali ke Login</a>
    </div>
    <script>
        const csrf = document.querySelector('meta[name="csrf-token"]').content;
        function showMsg(txt, isErr = false) {
            const el = document.getElementById('fpMsg');
            el.textContent = txt;
            el.style.color = isErr ? '#f87171' : '#b8f83b';
        }
        async function sendOtp() {
            const btn = document.getElementById('btnSendOtp');
            const email = document.getElementById('fpEmail').value.trim();
            if (!email) return showMsg('Masukkan email terlebih dahulu.', true);
            btn.disabled = true; btn.textContent = 'Mengirim OTP...';
            try {
                const r = await fetch('{{ route('password.forgot.send') }}', {
                    method: 'POST', headers: {'Content-Type':'application/json','X-CSRF-TOKEN':csrf},
                    body: JSON.stringify({ email })
                });
                const js = await r.json();
                if (!r.ok || !js.ok) { showMsg(js.message || 'Gagal mengirim OTP.', true); return; }
                showMsg(js.message);
                document.getElementById('step1').style.display = 'none';
                document.getElementById('step2').style.display = 'block';
            } catch (_) {
                showMsg('Koneksi gagal. Coba lagi.', true);
            } finally {
                btn.disabled = false; btn.textContent = 'Kirim Kode OTP';
            }
        }
        async function resetPass() {
            const btn = document.getElementById('btnReset');
            const email = document.getElementById('fpEmail').value.trim();
            const otp = document.getElementById('fpOtp').value.trim();
            const password = document.getElementById('fpNewPass').value;
            btn.disabled = true; btn.textContent = 'Menyimpan...';
            try {
                const r = await fetch('{{ route('password.forgot.reset') }}', {
                    method: 'POST', headers: {'Content-Type':'application/json','X-CSRF-TOKEN':csrf},
                    body: JSON.stringify({ email, otp, password })
                });
                const js = await r.json();
                if (!r.ok || !js.ok) { showMsg(js.message || 'Gagal reset password.', true); return; }
                showMsg(js.message);
                setTimeout(() => { window.location.href = '{{ route('login') }}'; }, 1600);
            } catch (_) {
                showMsg('Koneksi gagal. Coba lagi.', true);
            } finally {
                btn.disabled = false; btn.textContent = 'Simpan Password Baru';
            }
        }
    </script>
</body>
</html>
