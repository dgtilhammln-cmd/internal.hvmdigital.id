@php
    $isSuper        = session('role') === 'super_admin';
    $isOverview     = request()->routeIs('dashboard');
    $isPerfActive   = request()->routeIs('performance.*');
    $isNeraca       = request()->routeIs('performance.neraca*');
    $isPerfOverview = $isPerfActive && !$isNeraca;
    $isClients      = request()->routeIs('clients.*');
    $isProspects    = request()->routeIs('prospects.*');
    $isPayment      = request()->routeIs('payment.*');
    $isInvoice      = request()->routeIs('invoice.*');
    $isTeams        = request()->routeIs('teams.*');
    $isSettings     = request()->routeIs('settings.*');
    $isMoreMobile   = $isNeraca || $isProspects || $isInvoice || $isTeams || $isSettings;
    $pageTitle      = $isOverview ? 'Overview' : ($isNeraca ? 'Neraca Keuangan' : ($isPerfOverview ? 'Performance' : ($isClients ? 'Clients' : ($isProspects ? 'Prospects' : ($isInvoice ? 'Invoice' : ($isTeams ? 'Teams' : ($isSettings ? 'Settings' : 'Finance Payment')))))));
@endphp

<!-- iOS Sticky Frosted Mobile Header -->
<header class="mobile-app-bar">
    <div class="mab-brand">
        <img src="{{ asset('uploads/icon.png') }}" alt="HVM">
        <div>
            <div class="mab-title">{{ $pageTitle }}</div>
            <div class="mab-sub">HVM Internal</div>
        </div>
    </div>
    <button type="button" class="theme-toggle-btn" onclick="toggleTheme()" aria-label="Ganti Tema">
        <i class="fa-solid fa-sun theme-icon"></i>
        <span class="theme-label">Light</span>
    </button>
</header>

<nav class="sidebar">
    <div class="logo-container">
        <img src="{{ asset('uploads/icon.png') }}" class="logo-min" alt="Icon">
        <img src="{{ asset('uploads/logohvm.png') }}" class="logo-full" alt="Logo">
    </div>

    <div class="nav-list" id="mobileNavList">
        <span id="navSlidePill" aria-hidden="true"></span>
        <!-- 1. Overview / Home -->
        <a href="{{ route('dashboard') }}" class="nav-item {{ $isOverview ? 'active' : '' }}" title="Home">
            <i class="fa-solid fa-house nav-icon"></i>
            <span class="nav-text">Home</span>
        </a>

        <!-- 2. Desktop Performance + Submenu -->
        @if($isSuper)
        <div class="nav-group {{ $isPerfActive ? 'active-group open' : '' }} desktop-only-nav">
            <a href="{{ route('performance.index') }}" class="nav-item {{ $isPerfActive ? 'active' : '' }}" title="Performance">
                <i class="fas fa-chart-line nav-icon"></i>
                <span class="nav-text">Performance</span>
                <i class="fas fa-chevron-right nav-arrow"></i>
            </a>
            <div class="nav-submenu">
                <a href="{{ route('performance.index') }}" class="nav-sub-item {{ $isPerfOverview ? 'active' : '' }}">
                    <i class="fas fa-chart-pie"></i>
                    <span>Laba Rugi</span>
                </a>
                <a href="{{ route('performance.neraca') }}" class="nav-sub-item {{ $isNeraca ? 'active' : '' }}">
                    <i class="fas fa-scale-balanced"></i>
                    <span>Neraca</span>
                </a>
            </div>
        </div>
        @endif

        <!-- 2. Mobile Performance -->
        <a href="{{ $isSuper ? route('performance.index') : route('teams.index') }}" class="nav-item mobile-only-nav {{ ($isSuper ? $isPerfOverview : $isTeams) ? 'active' : '' }}" title="{{ $isSuper ? 'Performance' : 'Teams' }}">
            <i class="fa-solid {{ $isSuper ? 'fa-chart-pie' : 'fa-user-friends' }} nav-icon"></i>
            <span class="nav-text">{{ $isSuper ? 'Performance' : 'Teams' }}</span>
        </a>

        <!-- Desktop: Clients & Prospects -->
        <a href="{{ route('clients.index') }}" class="nav-item desktop-only-nav {{ $isClients ? 'active' : '' }}" title="Clients">
            <i class="fas fa-users nav-icon"></i>
            <span class="nav-text">Clients</span>
        </a>
        <a href="{{ route('prospects.index') }}" class="nav-item desktop-only-nav {{ $isProspects ? 'active' : '' }}" title="Prospects">
            <i class="fas fa-binoculars nav-icon"></i>
            <span class="nav-text">Prospects</span>
        </a>

        <!-- 3. Payment (Desktop & Mobile) -->
        <a href="{{ $isSuper ? route('payment.index') : route('prospects.index') }}" class="nav-item {{ ($isSuper ? $isPayment : $isProspects) ? 'active' : '' }}" title="{{ $isSuper ? 'Payment' : 'Prospects' }}">
            <i class="fa-solid {{ $isSuper ? 'fa-wallet' : 'fa-binoculars' }} nav-icon"></i>
            <span class="nav-text">{{ $isSuper ? 'Payment' : 'Prospects' }}</span>
        </a>

        <!-- 4. Mobile Clients -->
        <a href="{{ route('clients.index') }}" class="nav-item mobile-only-nav {{ $isClients ? 'active' : '' }}" title="Clients">
            <i class="fa-solid fa-users nav-icon"></i>
            <span class="nav-text">Clients</span>
        </a>

        <!-- Desktop: Invoice, Teams, Settings -->
        @if($isSuper)
        <a href="{{ route('invoice.index') }}" class="nav-item desktop-only-nav {{ $isInvoice ? 'active' : '' }}" title="Invoice">
            <i class="fas fa-file-invoice nav-icon"></i>
            <span class="nav-text">Invoice</span>
        </a>
        @endif

        <a href="{{ route('teams.index') }}" class="nav-item desktop-only-nav {{ $isTeams ? 'active' : '' }}" title="Teams">
            <i class="fas fa-user-friends nav-icon"></i>
            <span class="nav-text">Teams</span>
        </a>

        @if($isSuper)
        <a href="{{ route('settings.index') }}" class="nav-item desktop-only-nav {{ $isSettings ? 'active' : '' }}" title="Settings">
            <i class="fas fa-cog nav-icon"></i>
            <span class="nav-text">Settings</span>
        </a>
        @endif

        <!-- 5. Mobile More / Menu Sheet Trigger -->
        <button type="button" class="nav-item mobile-only-nav {{ $isMoreMobile ? 'active' : '' }}" onclick="openMobileMenu()" title="Menu">
            <i class="fa-solid fa-grip nav-icon"></i>
            <span class="nav-text">Menu</span>
        </button>

        <div class="sidebar-footer">
            <button type="button" class="nav-item desktop-theme-btn" onclick="toggleTheme()" title="Ganti Mode Light / Dark" style="background:transparent;border:none;cursor:pointer;text-align:left;width:calc(100% - 26px);">
                <i class="fas fa-sun nav-icon theme-icon" style="color:var(--neon-orange);"></i>
                <span class="nav-text theme-label">Light Mode</span>
            </button>

            <form method="POST" action="{{ route('logout') }}" style="display:contents;">
                @csrf
                <button type="submit" class="nav-item logout-item" title="Logout" style="background:transparent;border:none;cursor:pointer;text-align:left;">
                    <i class="fas fa-sign-out-alt nav-icon"></i>
                    <span class="nav-text">Logout</span>
                </button>
            </form>
        </div>
    </div>
</nav>

<!-- iOS App Drawer Bottom Sheet (Menu #5) -->
<div class="mobile-menu-sheet" id="mobileMenuSheet" onclick="if(event.target===this) closeMobileMenu()">
    <div class="mms-panel">
        <div class="mms-handle"></div>
        <div class="mms-head">
            <div>
                <div class="mms-user">{{ session('admin', 'Admin') }}</div>
                <div class="mms-role">{{ str_replace('_', ' ', session('role', 'admin')) }}</div>
            </div>
            <button type="button" onclick="closeMobileMenu()" style="background:var(--pill-bg);border:1px solid var(--card-border);color:var(--text);width:32px;height:32px;border-radius:50%;font-size:1rem;cursor:pointer;">&times;</button>
        </div>

        <div class="mms-grid">
            @if($isSuper)
                <a href="{{ route('performance.neraca') }}" class="mms-tile"><i class="fa-solid fa-scale-balanced"></i><span>Neraca</span></a>
            @endif
            <a href="{{ route('prospects.index') }}" class="mms-tile"><i class="fa-solid fa-binoculars"></i><span>Prospects</span></a>
            @if($isSuper)
                <a href="{{ route('invoice.index') }}" class="mms-tile"><i class="fa-solid fa-file-invoice"></i><span>Invoice</span></a>
                <a href="{{ route('settings.index') }}" class="mms-tile"><i class="fa-solid fa-cog"></i><span>Settings</span></a>
                <a href="{{ route('performance.neraca.panduan') }}" target="_blank" class="mms-tile"><i class="fa-solid fa-file-pdf"></i><span>Panduan PDF</span></a>
            @endif
            <a href="{{ route('teams.index') }}" class="mms-tile"><i class="fa-solid fa-user-friends"></i><span>Teams</span></a>
            <button type="button" class="mms-tile" onclick="toggleTheme()"><i class="fa-solid fa-circle-half-stroke"></i><span class="theme-label">Light</span></button>
            <form method="POST" action="{{ route('logout') }}" style="display:contents;">
                @csrf
                <button type="submit" class="mms-tile danger"><i class="fa-solid fa-right-from-bracket"></i><span>Keluar (Logout)</span></button>
            </form>
        </div>
    </div>
</div>

<script>
(function(){
    if (window.innerWidth > 768) return;
    const list = document.getElementById('mobileNavList');
    const pill = document.getElementById('navSlidePill');
    if (!list || !pill) return;
    const activeEl = list.querySelector('.nav-item.active');

    function placePill(el, animate) {
        if (!el) return;
        if (!animate) pill.style.transition = 'none';
        pill.style.left = el.offsetLeft + 'px';
        pill.style.width = el.offsetWidth + 'px';
        if (!animate) {
            pill.offsetWidth; // force reflow
            pill.style.transition = '';
        }
    }

    if (activeEl) {
        list.classList.add('has-pill');
        const prev = sessionStorage.getItem('hvm_nav_prev');
        if (prev) {
            try {
                const p = JSON.parse(prev);
                pill.style.transition = 'none';
                pill.style.left = p.left + 'px';
                pill.style.width = p.width + 'px';
                pill.offsetWidth;
                pill.style.transition = '';
                requestAnimationFrame(() => placePill(activeEl, true));
            } catch (e) { placePill(activeEl, false); }
        } else {
            placePill(activeEl, false);
        }
    }

    list.querySelectorAll('a.nav-item').forEach(a => {
        a.addEventListener('click', function(e) {
            if (this.classList.contains('active') || e.metaKey || e.ctrlKey) return;
            e.preventDefault();
            const href = this.getAttribute('href');
            if (activeEl) {
                sessionStorage.setItem('hvm_nav_prev', JSON.stringify({
                    left: activeEl.offsetLeft,
                    width: activeEl.offsetWidth
                }));
                activeEl.classList.remove('active');
            }
            this.classList.add('active');
            list.classList.add('has-pill');
            placePill(this, true);
            const mc = document.querySelector('.main-content');
            if (mc) mc.classList.add('nav-leaving');
            setTimeout(() => { window.location.href = href; }, 190);
        });
    });
})();
</script>
