<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="HVM Internal">
    <meta name="theme-color" content="#050505" id="metaThemeColor">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'HVM Digital Internal')</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="shortcut icon" href="{{ asset('uploads/icon.png') }}" type="image/x-icon">
    <link rel="apple-touch-icon" href="{{ asset('uploads/icon.png') }}">
    <script>
        (function(){
            var t = localStorage.getItem('hvm_theme') || 'dark';
            document.documentElement.setAttribute('data-theme', t);
            var m = document.getElementById('metaThemeColor');
            if (m) m.setAttribute('content', t === 'light' ? '#f3f5f8' : '#050505');
        })();
    </script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/hvm-theme.css') }}?v={{ filemtime(public_path('css/hvm-theme.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v={{ filemtime(public_path('css/sidebar.css')) }}">
    <style>
        html, body { touch-action: manipulation; }
        body.hvm-modal-open { overflow: hidden !important; overscroll-behavior: none !important; }
    </style>
    @stack('styles')
</head>
<body>
    <div class="dashboard-wrapper">
        @include('partials.sidebar')
        <main class="main-content">
            @yield('content')
        </main>
    </div>

    <script>
        function syncThemeUI() {
            var theme = document.documentElement.getAttribute('data-theme') || 'dark';
            var isLight = theme === 'light';
            document.querySelectorAll('.theme-icon').forEach(function(el) {
                el.classList.remove('fa-sun', 'fa-moon');
                el.classList.add(isLight ? 'fa-moon' : 'fa-sun');
            });
            document.querySelectorAll('.theme-label').forEach(function(el) {
                el.textContent = isLight ? 'Dark' : 'Light';
            });
            var m = document.getElementById('metaThemeColor');
            if (m) m.setAttribute('content', isLight ? '#f3f5f8' : '#050505');
        }
        function toggleTheme() {
            var curr = document.documentElement.getAttribute('data-theme') || 'dark';
            var next = curr === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            localStorage.setItem('hvm_theme', next);
            syncThemeUI();
            window.dispatchEvent(new CustomEvent('hvm:themechange', { detail: { theme: next } }));
        }
        function openMobileMenu() {
            var el = document.getElementById('mobileMenuSheet');
            if (el) el.classList.add('open');
        }
        function closeMobileMenu() {
            var el = document.getElementById('mobileMenuSheet');
            if (el) el.classList.remove('open');
        }
        syncThemeUI();

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('/sw.js').catch(function(){});
            });
        }

        window.hvmRequestPush = async function(showAlert) {
            if (!('Notification' in window)) {
                if (showAlert) alert('Browser/perangkat ini belum mendukung Push Notification.');
                return 'unsupported';
            }
            const perm = await Notification.requestPermission();
            const statusEl = document.getElementById('pushPermStatus');
            if (statusEl) {
                statusEl.textContent = perm === 'granted' ? 'Status: Aktif (Notifikasi diizinkan)' : (perm === 'denied' ? 'Status: Diblokir di pengaturan browser' : 'Status: Belum diizinkan');
            }
            if (perm === 'granted' && showAlert) {
                try {
                    const reg = await navigator.serviceWorker.ready;
                    reg.showNotification('HVM Internal', {
                        body: 'Push Notification aktif! Anda akan menerima notif Client, Prospek, Income & Expense baru.',
                        icon: '/uploads/icon.png'
                    });
                } catch(e) {
                    new Notification('HVM Internal', { body: 'Push Notification aktif!', icon: '/uploads/icon.png' });
                }
            }
            return perm;
        };

        (function initNotifPoller() {
            const urlMap = {
                'payment': '/dashboard/payment',
                'alert': '/dashboard/payment',
                'info': '/dashboard/clients'
            };
            async function pollNotif() {
                if (document.hidden) return;
                try {
                    const res = await fetch(@json(route('notifications.latest')), { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    const latestId = parseInt(data.latest_id || 0, 10);
                    if (!latestId) return;
                    const lastSeen = parseInt(localStorage.getItem('hvm_last_notif_id') || '0', 10);
                    if (!lastSeen) {
                        localStorage.setItem('hvm_last_notif_id', String(latestId));
                        return;
                    }
                    if (latestId > lastSeen) {
                        localStorage.setItem('hvm_last_notif_id', String(latestId));
                        if ('Notification' in window && Notification.permission === 'granted' && Array.isArray(data.items)) {
                            const fresh = data.items.filter(it => parseInt(it.id, 10) > lastSeen).slice(0, 3);
                            for (const it of fresh) {
                                const tl = (it.title || '').toLowerCase();
                                const targetUrl = tl.includes('prospek') ? '/dashboard/prospects'
                                    : (tl.includes('invoice') ? '/dashboard/invoice'
                                    : (tl.includes('payment') || tl.includes('pengeluaran') ? '/dashboard/payment'
                                    : (tl.includes('client') ? '/dashboard/clients'
                                    : (tl.includes('meeting') ? '/dashboard'
                                    : (urlMap[it.type] || '/dashboard')))));
                                try {
                                    const reg = await navigator.serviceWorker.ready;
                                    await reg.showNotification(it.title || 'HVM Internal', {
                                        body: it.message || '',
                                        icon: '/uploads/icon.png',
                                        badge: '/uploads/icon.png',
                                        tag: 'hvm-notif-' + it.id,
                                        renotify: true,
                                        data: { url: targetUrl }
                                    });
                                } catch(e) {
                                    new Notification(it.title || 'HVM Internal', { body: it.message || '', icon: '/uploads/icon.png' });
                                }
                            }
                        }
                    }
                } catch(e) {}
            }
            setTimeout(pollNotif, 4000);
            setInterval(pollNotif, 20000);
        })();
        document.addEventListener('gesturestart', function(e) { e.preventDefault(); }, { passive: false });
        (function() {
            function syncBodyModalLock() {
                var anyOpen = document.querySelector('.modal-overlay.active, .drv-modal.active, .mobile-menu-sheet.open');
                document.body.classList.toggle('hvm-modal-open', !!anyOpen);
                document.documentElement.style.overflow = anyOpen ? 'hidden' : '';
            }
            var obs = new MutationObserver(syncBodyModalLock);
            obs.observe(document.body, { attributes: true, subtree: true, attributeFilter: ['class'] });
        })();
    </script>

    @if(($hvmLockType ?? 'none') !== 'none')
    <div id="hvmLockOverlay" style="display:none;position:fixed;inset:0;z-index:99999;background:var(--bg-main,#050505);color:var(--text-main,#fff);flex-direction:column;align-items:center;justify-content:center;padding:calc(20px + env(safe-area-inset-top,0px)) 20px calc(24px + env(safe-area-inset-bottom,0px));backdrop-filter:blur(24px);-webkit-backdrop-filter:blur(24px);">
        <div style="width:100%;max-width:340px;display:flex;flex-direction:column;align-items:center;text-align:center;">
            <img src="{{ asset('uploads/icon.png') }}" alt="HVM" style="width:48px;height:48px;border-radius:14px;margin-bottom:12px;object-fit:contain;">
            <div style="font-size:1.05rem;font-weight:800;letter-spacing:-0.3px;">HVM Internal Terkunci</div>
            <div id="hvmLockMsg" style="font-size:0.78rem;color:var(--text-muted,#9ca3af);margin-top:4px;min-height:20px;">
                {{ ($hvmLockType ?? 'none') === 'pin' ? 'Masukkan PIN keamanan Anda' : 'Gambar pola keamanan Anda' }}
            </div>

            @if(($hvmLockType ?? 'none') === 'pin')
            <div id="hvmPinDots" style="display:flex;gap:10px;margin:20px 0 18px;">
                @for($d = 0; $d < 6; $d++)
                    <span class="hvm-pin-dot" style="width:13px;height:13px;border-radius:50%;border:2px solid var(--border-strong,#3f3f46);transition:all 0.15s;"></span>
                @endfor
            </div>
            <div id="hvmPinPad" style="display:grid;grid-template-columns:repeat(3,72px);gap:12px;justify-content:center;">
                @foreach([1,2,3,4,5,6,7,8,9] as $num)
                    <button type="button" class="hvm-key" onclick="hvmPinKey('{{ $num }}')" style="width:72px;height:72px;border-radius:50%;border:1px solid var(--border-subtle,rgba(255,255,255,0.1));background:var(--bg-card,#111215);color:var(--text-main,#fff);font-size:1.35rem;font-weight:700;cursor:pointer;transition:transform 0.1s;">{{ $num }}</button>
                @endforeach
                <button type="button" class="hvm-key" onclick="hvmPinBackspace()" style="width:72px;height:72px;border-radius:50%;border:1px solid var(--border-subtle,rgba(255,255,255,0.1));background:transparent;color:var(--text-muted,#9ca3af);font-size:1.05rem;cursor:pointer;"><i class="fa-solid fa-delete-left"></i></button>
                <button type="button" class="hvm-key" onclick="hvmPinKey('0')" style="width:72px;height:72px;border-radius:50%;border:1px solid var(--border-subtle,rgba(255,255,255,0.1));background:var(--bg-card,#111215);color:var(--text-main,#fff);font-size:1.35rem;font-weight:700;cursor:pointer;">0</button>
                <button type="button" id="hvmPinSubmitBtn" class="hvm-key" onclick="hvmSubmitPin()" style="width:72px;height:72px;border-radius:50%;border:none;background:#b8f83b;color:#050505;font-size:1.1rem;font-weight:800;cursor:pointer;"><i class="fa-solid fa-check"></i></button>
            </div>
            @else
            <div id="hvmUnlockPatternPad" style="position:relative;width:240px;height:240px;margin:18px auto 8px;touch-action:none;user-select:none;">
                <svg id="hvmUnlockSvg" viewBox="0 0 240 240" style="position:absolute;inset:0;width:100%;height:100%;pointer-events:none;"></svg>
                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:24px;width:100%;height:100%;padding:16px;">
                    @for($i = 1; $i <= 9; $i++)
                        <div class="hvm-ul-dot" data-node="{{ $i }}" style="width:46px;height:46px;border-radius:50%;border:2px solid var(--border-strong,#3f3f46);background:var(--bg-card,#111215);display:flex;align-items:center;justify-content:center;margin:auto;transition:all 0.15s;">
                            <span style="width:12px;height:12px;border-radius:50%;background:var(--text-dim,#6b7280);transition:all 0.15s;"></span>
                        </div>
                    @endfor
                </div>
            </div>
            @endif

            <form method="POST" action="{{ route('logout') }}" style="margin-top:22px;">
                @csrf
                <button type="submit" style="background:transparent;border:none;color:var(--text-muted,#9ca3af);font-size:0.78rem;font-weight:600;cursor:pointer;text-decoration:underline;">Ganti Akun / Keluar</button>
            </form>
        </div>
    </div>

    <script>
    (function() {
        const lockType = @json($hvmLockType ?? 'none');
        const serverLocked = @json((bool)($hvmServerLocked ?? false));
        const overlay = document.getElementById('hvmLockOverlay');
        const msgEl = document.getElementById('hvmLockMsg');
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        let pinVal = '';
        let cooldownTimer = null;
        let isCoolingDown = false;

        function setLockMsg(text, isErr) {
            if (!msgEl) return;
            msgEl.textContent = text;
            msgEl.style.color = isErr ? '#f87171' : 'var(--text-muted, #9ca3af)';
        }

        function startCooldown(seconds) {
            if (cooldownTimer) clearInterval(cooldownTimer);
            let rem = parseInt(seconds, 10) || 0;
            if (rem <= 0) {
                isCoolingDown = false;
                return;
            }
            isCoolingDown = true;
            setLockMsg('Terlalu banyak percobaan. Tunggu ' + rem + ' detik...', true);
            cooldownTimer = setInterval(function() {
                rem--;
                if (rem <= 0) {
                    clearInterval(cooldownTimer);
                    isCoolingDown = false;
                    setLockMsg(lockType === 'pin' ? 'Silakan masukkan PIN Anda' : 'Silakan gambar pola Anda', false);
                } else {
                    setLockMsg('Terlalu banyak percobaan. Tunggu ' + rem + ' detik...', true);
                }
            }, 1000);
        }

        function showLockOverlay() {
            if (!overlay) return;
            overlay.style.display = 'flex';
            fetch(@json(route('lock.status')), { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(d => { if (d.retry_after > 0) startCooldown(d.retry_after); })
                .catch(() => {});
        }

        window.hvmEngageLock = function() {
            sessionStorage.removeItem('hvm_unlocked');
            fetch(@json(route('lock.engage')), {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
            }).finally(showLockOverlay);
        };

        async function verifySecret(secret, onFailReset) {
            if (isCoolingDown) return;
            try {
                const res = await fetch(@json(route('lock.verify')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ secret: secret })
                });
                const data = await res.json();
                if (res.ok && data.ok) {
                    sessionStorage.setItem('hvm_unlocked', '1');
                    overlay.style.display = 'none';
                    if (onFailReset) onFailReset();
                    return;
                }
                if (onFailReset) onFailReset();
                if (data.retry_after && data.retry_after > 0) {
                    startCooldown(data.retry_after);
                } else {
                    setLockMsg(data.message || 'Kode salah!', true);
                }
            } catch (e) {
                if (onFailReset) onFailReset();
                setLockMsg('Gagal memverifikasi. Coba lagi.', true);
            }
        }

        function renderPinDots() {
            document.querySelectorAll('.hvm-pin-dot').forEach((d, idx) => {
                const filled = idx < pinVal.length;
                d.style.background = filled ? '#b8f83b' : 'transparent';
                d.style.borderColor = filled ? '#b8f83b' : 'var(--border-strong, #3f3f46)';
            });
        }
        window.hvmPinKey = function(ch) {
            if (isCoolingDown || pinVal.length >= 6) return;
            pinVal += ch;
            renderPinDots();
        };
        window.hvmPinBackspace = function() {
            if (isCoolingDown || !pinVal.length) return;
            pinVal = pinVal.slice(0, -1);
            renderPinDots();
        };
        window.hvmSubmitPin = function() {
            if (isCoolingDown || !pinVal.length) return;
            const attempt = pinVal;
            verifySecret(attempt, function() {
                pinVal = '';
                renderPinDots();
            });
        };

        // Pattern unlock pad
        const patPad = document.getElementById('hvmUnlockPatternPad');
        if (patPad) {
            let nodes = [], drawing = false;
            const svg = document.getElementById('hvmUnlockSvg');
            function resetPat() {
                nodes = [];
                if (svg) svg.innerHTML = '';
                patPad.querySelectorAll('.hvm-ul-dot').forEach(d => {
                    d.style.borderColor = 'var(--border-strong, #3f3f46)';
                    d.style.background = 'var(--bg-card, #111215)';
                    d.querySelector('span').style.background = 'var(--text-dim, #6b7280)';
                });
            }
            function centerOf(dot) {
                const pr = patPad.getBoundingClientRect(), dr = dot.getBoundingClientRect();
                return { x: dr.left - pr.left + dr.width / 2, y: dr.top - pr.top + dr.height / 2 };
            }
            function renderPatLines(ptr) {
                if (!svg) return;
                let pts = nodes.map(n => {
                    const c = centerOf(patPad.querySelector('.hvm-ul-dot[data-node="' + n + '"]'));
                    return c.x + ',' + c.y;
                });
                if (drawing && ptr && pts.length) {
                    const pr = patPad.getBoundingClientRect();
                    pts.push((ptr.x - pr.left) + ',' + (ptr.y - pr.top));
                }
                svg.innerHTML = pts.length > 1
                    ? `<polyline points="${pts.join(' ')}" fill="none" stroke="#b8f83b" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />`
                    : '';
            }
            function hit(x, y) {
                patPad.querySelectorAll('.hvm-ul-dot').forEach(d => {
                    const r = d.getBoundingClientRect();
                    if (Math.hypot(x - (r.left + r.width / 2), y - (r.top + r.height / 2)) <= 26) {
                        const n = d.dataset.node;
                        if (!nodes.includes(n)) {
                            nodes.push(n);
                            d.style.borderColor = '#b8f83b';
                            d.style.background = 'rgba(184,248,59,0.16)';
                            d.querySelector('span').style.background = '#b8f83b';
                        }
                    }
                });
            }
            patPad.addEventListener('pointerdown', e => {
                if (isCoolingDown) return;
                e.preventDefault();
                resetPat();
                drawing = true;
                patPad.setPointerCapture(e.pointerId);
                hit(e.clientX, e.clientY);
                renderPatLines({ x: e.clientX, y: e.clientY });
            });
            patPad.addEventListener('pointermove', e => {
                if (!drawing) return;
                hit(e.clientX, e.clientY);
                renderPatLines({ x: e.clientX, y: e.clientY });
            });
            function endPat() {
                if (!drawing) return;
                drawing = false;
                renderPatLines(null);
                if (nodes.length >= 2) {
                    const secret = nodes.join('-');
                    verifySecret(secret, resetPat);
                } else {
                    resetPat();
                }
            }
            patPad.addEventListener('pointerup', endPat);
            patPad.addEventListener('pointercancel', endPat);
        }

        if (serverLocked || sessionStorage.getItem('hvm_unlocked') !== '1') {
            if (!serverLocked) {
                fetch(@json(route('lock.engage')), { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf } }).catch(() => {});
            }
            showLockOverlay();
        }
    })();
    </script>
    @endif
    @stack('scripts')
@if(session()->has('impersonator'))
    <div style="position:fixed;bottom:14px;left:50%;transform:translateX(-50%);z-index:99999;background:#0f172a;color:#f8fafc;border:1px solid rgba(184,248,59,.45);border-radius:999px;padding:7px 10px 7px 14px;display:inline-flex;align-items:center;gap:10px;font-size:0.74rem;font-weight:500;box-shadow:0 10px 28px rgba(0,0,0,.35);white-space:nowrap;">
        <span style="display:inline-flex;align-items:center;gap:6px;"><span style="width:7px;height:7px;border-radius:50%;background:#b8f83b;"></span>Melihat sebagai <strong>{{ session('admin') }}</strong></span>
        <form method="POST" action="{{ route('teams.impersonate.leave') }}" style="margin:0;">
            @csrf
            <button type="submit" style="background:#b8f83b;color:#0f172a;border:none;border-radius:999px;padding:5px 12px;font-size:0.7rem;font-weight:600;cursor:pointer;font-family:inherit;">Kembali</button>
        </form>
    </div>
@endif
</body>
</html>
