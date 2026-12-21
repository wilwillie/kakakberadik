<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'kakak beradik' }}</title>
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon-32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    <meta property="og:image" content="{{ asset('images/og-image.png') }}">
    @if(request()->is('login') || request()->is('dashboard') || request()->is('skomuo-*'))<meta name="robots" content="noindex,nofollow">@endif
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body
    data-theme="{{ $theme ?? 'group' }}"
    data-success-action="{{ session('success_action') }}"
>
<main class="page-shell">
    @if (session('success'))
        <div class="toast" role="status" aria-live="polite" aria-atomic="true">
            <span>{{ session('success') }}</span>
            <button class="toast-close" type="button" aria-label="Tutup notifikasi">×</button>
        </div>
    @endif

    @if ($errors->any())
        <div class="toast toast-error" role="alert" aria-live="assertive" aria-atomic="true">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button class="toast-close" type="button" aria-label="Tutup notifikasi">×</button>
        </div>
    @endif

    @yield('content')
</main>
</body>
</html>
