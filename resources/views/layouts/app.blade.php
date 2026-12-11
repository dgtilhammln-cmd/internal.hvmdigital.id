<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="theme-color" content="#050505" id="metaThemeColor">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'HVM Digital Internal')</title>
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
    @stack('styles')
</head>
<body>
    <div class="ambient-glow glow-1"></div>
    <div class="ambient-glow glow-2"></div>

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
    </script>
    @stack('scripts')
</body>
</html>
