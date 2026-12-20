@php
    $isSuper = session('role') === 'super_admin';
    $allowedPages = $hvmAllowedPages ?? \App\Support\PageAccess::resolveForRequest(request())['pages'];
    $canAccess = fn (string $key): bool => in_array($key, $allowedPages, true);
    $isOverview = request()->routeIs('dashboard');
    $isPerfActive = request()->routeIs('performance.*');
    $isNeraca = request()->routeIs('performance.neraca*');
    $isPerfOverview = $isPerfActive && !$isNeraca;
    $isClients = request()->routeIs('clients.*');
    $isWorkspace = request()->routeIs('workspace.*');
    $isProspects = request()->routeIs('prospects.*');
    $isPayment = request()->routeIs('payment.*');
    $isInvoice = request()->routeIs('invoice.*');
    $isTeams = request()->routeIs('teams.*');
    $isSettings = request()->routeIs('settings.*');
    $isAiMeeting = request()->routeIs('ai.meeting.*');
    $isCloud = request()->routeIs('cloud.*');
    $isTools = request()->routeIs('tools.*') || $isInvoice || $isAiMeeting || $isCloud;
    $isMoreMobile = $isNeraca || $isProspects || $isWorkspace || $isInvoice || $isTeams || $isSettings || $isAiMeeting || $isCloud || $isTools;
    $pageTitle = $isOverview ? 'Overview' : ($isNeraca ? 'Neraca Keuangan' : ($isPerfOverview ? 'Performance' : ($isClients ? 'Clients' : ($isWorkspace ? 'Workspace' : ($isProspects ? 'Prospects' : ($isInvoice ? 'Invoice' : ($isTeams ? 'Teams' : ($isSettings ? 'Settings' : ($isAiMeeting ? 'AI Meeting' : ($isCloud ? 'HVM Cloud' : ($isTools ? 'Tools' : 'Finance Payment')))))))))));
@endphp

<!-- iOS Sticky Frosted Mobile Header -->
<header class="mobile-app-bar">
    <div class="mab-brand">
        <img src="{{ asset('uploads/icon.png') }}" alt="HVM">
        <div class="mab-title">{{ $pageTitle }}</div>
    </div>
    <button type="button" class="theme-toggle-btn" onclick="toggleTheme()" aria-label="Ganti Tema">
        <i class="fa-solid fa-sun theme-icon"></i>
    </button>
</header>

<nav class="sidebar">
    <div class="logo-container">
        <img src="{{ asset('uploads/icon.png') }}" class="logo-min" alt="Icon">
        <img src="{{ asset('uploads/logohvm.png') }}" class="logo-full" alt="Logo">
    </div>

    <div class="nav-list" id="mobileNavList">
        <!-- 1. Overview / Home -->
        @if($canAccess('dashboard'))
            <a href="{{ route('dashboard') }}" class="nav-item {{ $isOverview ? 'active' : '' }}" title="Home">
                <i class="fa-solid fa-house nav-icon"></i>
                <span class="nav-text">Home</span>
            </a>
        @endif

        <!-- 2. Desktop Performance + Submenu -->
        @if($canAccess('performance') || $canAccess('neraca'))
            <div class="nav-group {{ $isPerfActive ? 'active-group open' : '' }} desktop-only-nav">
                <a href="{{ $canAccess('performance') ? route('performance.index') : route('performance.neraca') }}" class="nav-item {{ $isPerfActive ? 'active' : '' }}"
                    title="Performance">
                    <i class="fas fa-chart-line nav-icon"></i>
                    <span class="nav-text">Performance</span>
                    <i class="fas fa-chevron-right nav-arrow"></i>
                </a>
                <div class="nav-submenu">
                    @if($canAccess('performance'))
                        <a href="{{ route('performance.index') }}" class="nav-sub-item {{ $isPerfOverview ? 'active' : '' }}">
                            <i class="fas fa-chart-pie"></i>
                            <span>Laba Rugi</span>
                        </a>
                    @endif
                    @if($canAccess('neraca'))
                        <a href="{{ route('performance.neraca') }}" class="nav-sub-item {{ $isNeraca ? 'active' : '' }}">
                            <i class="fas fa-scale-balanced"></i>
                            <span>Neraca</span>
                        </a>
                    @endif
                </div>
            </div>
        @endif

        <!-- 2. Mobile Performance / Teams -->
        @if($canAccess('performance'))
            <a href="{{ route('performance.index') }}"
                class="nav-item mobile-only-nav {{ $isPerfOverview ? 'active' : '' }}"
                title="Performance">
                <i class="fa-solid fa-chart-pie nav-icon"></i>
                <span class="nav-text">Performance</span>
            </a>
        @elseif($canAccess('teams'))
            <a href="{{ route('teams.index') }}"
                class="nav-item mobile-only-nav {{ $isTeams ? 'active' : '' }}"
                title="Teams">
                <i class="fa-solid fa-user-friends nav-icon"></i>
                <span class="nav-text">Teams</span>
            </a>
        @endif

        <!-- Desktop: Clients & Prospects -->
        @if($canAccess('clients'))
            <a href="{{ route('clients.index') }}" class="nav-item desktop-only-nav {{ $isClients ? 'active' : '' }}"
                title="Clients">
                <i class="fas fa-users nav-icon"></i>
                <span class="nav-text">Clients</span>
            </a>
        @endif
        @if($canAccess('prospects'))
            <a href="{{ route('prospects.index') }}" class="nav-item desktop-only-nav {{ $isProspects ? 'active' : '' }}"
                title="Prospects">
                <i class="fas fa-binoculars nav-icon"></i>
                <span class="nav-text">Prospects</span>
            </a>
        @endif

        <!-- 3. Payment (Desktop & Mobile) / Mobile Prospects -->
        @if($canAccess('payment'))
            <a href="{{ route('payment.index') }}"
                class="nav-item {{ $isPayment ? 'active' : '' }}"
                title="Payment">
                <i class="fa-solid fa-wallet nav-icon"></i>
                <span class="nav-text">Payment</span>
            </a>
        @elseif($canAccess('prospects'))
            <a href="{{ route('prospects.index') }}"
                class="nav-item mobile-only-nav {{ $isProspects ? 'active' : '' }}"
                title="Prospects">
                <i class="fa-solid fa-binoculars nav-icon"></i>
                <span class="nav-text">Prospects</span>
            </a>
        @endif

        <!-- 4. Mobile Clients -->
        @if($canAccess('clients'))
            <a href="{{ route('clients.index') }}" class="nav-item mobile-only-nav {{ $isClients ? 'active' : '' }}"
                title="Clients">
                <i class="fa-solid fa-users nav-icon"></i>
                <span class="nav-text">Clients</span>
            </a>
        @endif

        <!-- Desktop: Tools (Cloud, Invoice, AI Notulen), Workspace, Teams, Settings -->
        @if($canAccess('workspace'))
            <a href="{{ route('workspace.index') }}" class="nav-item desktop-only-nav {{ $isWorkspace ? 'active' : '' }}"
                title="Workspace">
                <i class="fa-solid fa-cubes nav-icon"></i>
                <span class="nav-text">Workspace</span>
            </a>
        @endif

        @if($canAccess('cloud') || $canAccess('invoice') || $canAccess('ai_meeting'))
            <a href="{{ route('tools.index') }}" class="nav-item desktop-only-nav {{ $isTools ? 'active' : '' }}"
                title="Tools">
                <i class="fa-solid fa-toolbox nav-icon"></i>
                <span class="nav-text">Tools</span>
            </a>
        @endif

        @if($canAccess('teams'))
            <a href="{{ route('teams.index') }}" class="nav-item desktop-only-nav {{ $isTeams ? 'active' : '' }}"
                title="Teams">
                <i class="fas fa-user-friends nav-icon"></i>
                <span class="nav-text">Teams</span>
            </a>
        @endif

        @if($canAccess('settings'))
            <a href="{{ route('settings.index') }}" class="nav-item desktop-only-nav {{ $isSettings ? 'active' : '' }}"
                title="Settings">
                <i class="fas fa-cog nav-icon"></i>
                <span class="nav-text">Settings</span>
            </a>
        @endif

        <!-- 5. Mobile More / Menu Sheet Trigger -->
        <button type="button" class="nav-item mobile-only-nav {{ $isMoreMobile ? 'active' : '' }}"
            onclick="openMobileMenu()" title="Menu">
            <i class="fa-solid fa-grip nav-icon"></i>
            <span class="nav-text">Menu</span>
        </button>

        <div class="sidebar-footer">
            <button type="button" class="nav-item desktop-theme-btn" onclick="toggleTheme()"
                title="Ganti Mode Light / Dark"
                style="background:transparent;border:none;cursor:pointer;text-align:left;width:calc(100% - 26px);">
                <i class="fas fa-sun nav-icon theme-icon"></i>
                <span class="nav-text theme-label">Light Mode</span>
            </button>

            <form method="POST" action="{{ route('logout') }}" style="display:contents;">
                @csrf
                <button type="submit" class="nav-item logout-item" title="Logout"
                    style="background:transparent;border:none;cursor:pointer;text-align:left;">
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
            <button type="button" onclick="closeMobileMenu()"
                style="background:var(--pill-bg);border:1px solid var(--card-border);color:var(--text);width:32px;height:32px;border-radius:50%;font-size:1rem;cursor:pointer;">&times;</button>
        </div>

        <div class="mms-grid">
            @if($canAccess('neraca'))
                <a href="{{ route('performance.neraca') }}" class="mms-tile"><i
                        class="fa-solid fa-scale-balanced"></i><span>Neraca</span></a>
                <a href="{{ route('performance.neraca.panduan') }}" target="_blank" class="mms-tile"><i
                        class="fa-solid fa-file-pdf"></i><span>Panduan PDF</span></a>
            @endif
            @if($canAccess('workspace'))
                <a href="{{ route('workspace.index') }}" class="mms-tile"><i
                        class="fa-solid fa-cubes"></i><span>Workspace</span></a>
            @endif
            @if($canAccess('prospects'))
                <a href="{{ route('prospects.index') }}" class="mms-tile"><i
                        class="fa-solid fa-binoculars"></i><span>Prospects</span></a>
            @endif
            @if($canAccess('cloud') || $canAccess('invoice') || $canAccess('ai_meeting'))
                <a href="{{ route('tools.index') }}" class="mms-tile"><i
                        class="fa-solid fa-toolbox"></i><span>Tools</span></a>
            @endif
            @if($canAccess('ai_meeting'))
                <a href="{{ route('ai.meeting.index') }}" class="mms-tile"><i
                        class="fa-solid fa-microphone-lines"></i><span>AI Meeting</span></a>
            @endif
            @if($canAccess('cloud'))
                <a href="{{ route('cloud.index') }}" class="mms-tile"><i
                        class="fa-solid fa-cloud"></i><span>HVM Cloud</span></a>
            @endif
            @if($canAccess('invoice'))
                <a href="{{ route('invoice.index') }}" class="mms-tile"><i
                        class="fa-solid fa-file-invoice"></i><span>Invoice</span></a>
            @endif
            @if($canAccess('settings'))
                <a href="{{ route('settings.index') }}" class="mms-tile"><i
                        class="fa-solid fa-cog"></i><span>Settings</span></a>
            @endif
            @if($canAccess('teams'))
                <a href="{{ route('teams.index') }}" class="mms-tile"><i
                        class="fa-solid fa-user-friends"></i><span>Teams</span></a>
            @endif
            <button type="button" class="mms-tile" onclick="toggleTheme()"><i
                    class="fa-solid fa-circle-half-stroke"></i><span class="theme-label">Light</span></button>
            <form method="POST" action="{{ route('logout') }}" style="display:contents;">
                @csrf
                <button type="submit" class="mms-tile danger"><i class="fa-solid fa-right-from-bracket"></i><span>Keluar
                        (Logout)</span></button>
            </form>
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.innerWidth > 768) return;
        const list = document.getElementById('mobileNavList');
        if (!list) return;
        list.querySelectorAll('a.nav-item').forEach(a => {
            a.addEventListener('click', function (e) {
                if (this.classList.contains('active') || e.metaKey || e.ctrlKey) return;
                e.preventDefault();
                const href = this.getAttribute('href');
                list.querySelectorAll('.nav-item.active').forEach(el => el.classList.remove('active'));
                this.classList.add('active');
                const mc = document.querySelector('.main-content');
                if (mc) mc.classList.add('nav-leaving');
                setTimeout(() => { window.location.href = href; }, 140);
            });
        });
    })();
</script>