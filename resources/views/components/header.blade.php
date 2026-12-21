<header class="site-header {{ auth()->check() ? 'is-authenticated' : 'is-guest' }}">
    <a
        class="brand {{ request()->routeIs('home') ? 'is-active' : '' }}"
        href="{{ route('home') }}"
    >
        <img
            src="{{ asset('images/logo_kakakberadik.png') }}"
            alt="Logo kakak beradik"
        >
        <svg class="home-icon" viewBox="0 0 24 24" aria-hidden="true">
            <path d="m3 10 9-7 9 7" />
            <path d="M5 9v11h14V9" />
            <path d="M9 20v-6h6v6" />
        </svg>
        <span>kakak beradik</span>
    </a>

    <nav class="nav-auth">
        @auth
            <a
                class="nav-action {{ request()->routeIs('dashboard.posts') ? 'is-active' : '' }}"
                href="{{ route('dashboard.posts') }}"
                aria-label="Postingan saya"
            >
                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="16" rx="2" />
                    <circle cx="8.5" cy="9" r="1.5" />
                    <path d="m5 17 4-4 3 3 2-2 5 3" />
                </svg>
                <span class="nav-label">Postingan</span>
            </a>

            <a
                class="nav-action {{ request()->routeIs('dashboard') ? 'is-active' : '' }}"
                href="{{ route('dashboard') }}"
                aria-label="Dashboard"
            >
                <x-avatar
                    :member="auth()->user()"
                    class="nav-avatar"
                />
                <span class="nav-label">Dashboard</span>
            </a>

            <form
                method="POST"
                action="{{ route('logout') }}"
                data-loading-text="Keluar..."
            >
                @csrf
                <button
                    class="link-button nav-action"
                    type="submit"
                    aria-label="Keluar"
                >
                    <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M13 5h6a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2h-6" />
                        <path d="M3 12h12" />
                        <path d="m6 9-3 3 3 3" />
                    </svg>
                    <span class="nav-label">Keluar</span>
                </button>
            </form>
        @else
            </nav>
            <nav class="nav-guest">
            <a
                class="nav-action"
                href="{{ route('login') }}"
                aria-label="Masuk"
            >
                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4" />
                    <path d="m10 17 5-5-5-5" />
                    <path d="M15 12H3" />
                </svg>
                <span class="nav-label">Masuk</span>
            </a>
        @endauth
    </nav>
</header>
