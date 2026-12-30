<!doctype html>
<html lang="en" class="{{ request()->routeIs('login', 'scoped.login', 'register.thanks', 'scoped.register.thanks') ? 'auth-flow-back' : 'auth-flow-forward' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#132b46">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="Sign in to JCISTEM, the JCI Carmona member portal for chapter projects, tasks, schedules, and records.">
    <title>@yield('title', 'Member sign in') | JCISTEM · JCI Carmona</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/brand/favicon.png') }}">
    @if(request()->routeIs('login', 'scoped.login'))<link rel="preload" as="image" media="(min-width: 1025px)" href="{{ asset('assets/images/community/jci-scotland-banner.webp') }}">@endif
    @include('shared.public-fonts')
    <link rel="stylesheet" href="{{ asset('assets/css/public.css') }}?v={{ filemtime(public_path('assets/css/public.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/auth.css') }}?v={{ filemtime(public_path('assets/css/auth.css')) }}">
    <script defer src="{{ asset('assets/js/auth-transition.js') }}?v={{ filemtime(public_path('assets/js/auth-transition.js')) }}"></script>
    <script defer src="{{ asset('assets/js/auth.js') }}?v={{ filemtime(public_path('assets/js/auth.js')) }}"></script>
</head>
<body class="auth-page {{ $errors->any() ? 'auth-has-errors' : '' }} {{ request()->routeIs('register', 'scoped.register') ? 'auth-page-registration' : '' }} {{ request()->routeIs('login', 'scoped.login') ? 'auth-page-compact' : '' }} {{ request()->routeIs('password.request', 'password.email', 'password.otp', 'password.otp.verify', 'password.otp.send', 'password.recovery.reset', 'password.recovery.update') ? 'auth-page-recovery' : '' }}">
    @php($landingUrl = url('/'))
    <a class="skip-link" href="#signin-main">Skip to form</a>
    <div class="auth-frame"><header class="auth-header shell">
        @include('shared.public-brand', ['homeUrl' => $landingUrl])
        <a class="auth-home auth-icon-button" href="{{ $landingUrl }}" aria-label="Back to website" title="Back to website"><x-icon name="arrowLeft" /></a>
    </header>
    <div class="auth-shell shell">
        <aside class="auth-intro" aria-label="About the member portal">
            <div class="auth-system"><img src="{{ asset('assets/images/brand/logo.png') }}" width="49" height="60" alt=""><span>{{ config('chapter.system_name') }}<small>JCI Carmona member portal</small></span></div>
            <div class="auth-intro-copy"><p class="eyebrow">Connected by purpose</p><h2>Good things happen when we work <span>together.</span></h2><p>Your space to organize chapter work and take the next step with JCI Carmona.</p></div>
            <div class="auth-features"><div><x-icon name="clipboardCheck" /><span><strong>Keep projects moving</strong>Follow progress and your assigned tasks.</span></div><div><x-icon name="calendar" /><span><strong>Stay in the loop</strong>Check schedules and chapter updates.</span></div><div><x-icon name="report" /><span><strong>Find what you need</strong>Access records available to your role.</span></div></div>
            <div class="auth-intro-footer"><span>Lead. Connect. Contribute.</span><span>Carmona City, Cavite</span></div>
        </aside>
        <main class="auth-main" id="signin-main">
            <div class="auth-form-wrap{{ request()->routeIs('register', 'scoped.register') ? ' auth-register-wrap' : '' }}">
            @if($errors->any() || session('status'))
                <div class="auth-feedback{{ request()->routeIs('login', 'scoped.login', 'register', 'scoped.register') ? ' auth-feedback-inline' : '' }}" aria-live="polite" aria-atomic="true">
                    <div class="auth-feedback-message {{ $errors->any() ? 'is-error' : 'is-success' }}" role="{{ $errors->any() ? 'alert' : 'status' }}">
                        <span>{{ $errors->any() ? ($errors->first('login') ?: ($errors->first('email') ?: ($errors->first('token') ?: $errors->first()))) : session('status') }}</span>
                        <button type="button" class="auth-feedback-close" data-dismiss-auth-feedback aria-label="Dismiss message">&times;</button>
                    </div>
                </div>
            @endif
            <div class="auth-form-panel" data-auth-panel>
                @yield('auth-content')
            </div></div>
        </main>
    </div></div>
    <footer class="auth-footer shell"><span>&copy; {{ now()->year }} {{ config('chapter.name') }} · JCISTEM</span><div><a href="{{ $landingUrl }}#questions">Help &amp; account access</a><a href="{{ $landingUrl }}#about">About JCI Carmona</a></div></footer>
</body>
</html>
