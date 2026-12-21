@extends('layouts.app')

@section('content')
    <section class="auth-page">
        <a class="brand auth-brand" href="{{ route('home') }}">
            <img
                src="{{ asset('images/logo_kakakberadik.png') }}"
                alt="Logo kakak beradik"
            >
            <span>kakak beradik</span>
        </a>

        <div class="auth-card glass">
            <p class="eyebrow">ruang anggota</p>
            <h1>Masuk dulu, yuk.</h1>
            <p class="muted">
                Pakai nama panggilan dan password yang sudah dibagikan.
            </p>

            @if ($errors->any())
                <div class="form-error">
                    {{ $errors->first() }}
                </div>
            @endif

            <form
                method="POST"
                action="{{ route('login.attempt') }}"
                class="stack"
                data-loading-text="Masuk..."
            >
                @csrf

                <label>
                    Nama panggilan
                    <input
                        name="nickname"
                        value="{{ old('nickname') }}"
                        autocomplete="username"
                        required
                    >
                </label>

                <label>
                    Password
                    <input
                        type="password"
                        name="password"
                        autocomplete="current-password"
                        required
                    >
                </label>

                <label class="check">
                    <input type="checkbox" name="remember">
                    <span>Ingat saya di perangkat ini</span>
                </label>

                <button class="button" type="submit">Masuk</button>
            </form>
        </div>
    </section>
@endsection
