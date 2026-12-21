@extends('layouts.app')

@section('content')
    <x-header />

    <section class="section-wrap dashboard">
        <div class="dashboard-intro">
            <div class="dashboard-profile-photo dashboard-profile-photo-mobile">
                @include('components.profile-photo-manager', ['member' => $member])
            </div>

            <div class="dashboard-intro-copy">
                <p class="eyebrow">ruangmu</p>
                <h1>Hai, {{ $member->nickname }}.</h1>
                <p class="muted">
                    Isi pelan-pelan. Semua yang kamu tambahkan bisa kamu ubah lagi.
                </p>
            </div>
        </div>

        <div class="dashboard-grid dashboard-content-grid">
            <section class="panel glass">
                <h2>Info tentang saya</h2>
                <p class="muted panel-help">
                    Tambahkan info singkat tentang kamu. Klik <strong>Edit</strong> jika ingin mengubahnya.
                </p>

                <div class="fact-list compact">
                    @foreach ($facts as $fact)
                        <div class="fact-item">
                            <div class="fact-summary">
                                <span class="fact-content">
                                    <span class="fact-label">{{ $fact->label }}</span>
                                    <strong>{{ $fact->value }}</strong>
                                </span>
                                <span class="fact-actions-inline">
                                    <button
                                        class="icon-button fact-edit"
                                        type="button"
                                        data-fact-edit="fact-edit-{{ $fact->id }}"
                                        aria-label="Edit {{ $fact->label }}"
                                        title="Edit"
                                    >
                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M12 20h9" />
                                            <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z" />
                                        </svg>
                                    </button>

                                    <form
                                        method="POST"
                                        action="{{ route('dashboard.fact.delete', $fact) }}"
                                        class="fact-delete-form"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            class="icon-button text-danger"
                                            type="submit"
                                            aria-label="Hapus {{ $fact->label }}"
                                            title="Hapus"
                                        >
                                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                                <path d="M3 6h18" />
                                                <path d="M8 6V4h8v2" />
                                                <path d="m19 6-1 14H6L5 6" />
                                                <path d="M10 11v5M14 11v5" />
                                            </svg>
                                        </button>
                                    </form>
                                </span>
                            </div>

                            <form
                                id="fact-edit-{{ $fact->id }}"
                                method="POST"
                                action="{{ route('dashboard.fact.update', $fact) }}"
                                class="fact-editor is-hidden"
                            >
                                @csrf
                                @method('PUT')

                                <label>
                                    Label
                                    <input
                                        name="label"
                                        value="{{ $fact->label }}"
                                        maxlength="40"
                                        required
                                    >
                                </label>

                                <label>
                                    Isi
                                    <input
                                        name="value"
                                        value="{{ $fact->value }}"
                                        maxlength="300"
                                        required
                                    >
                                </label>

                                <div class="fact-actions">
                                    <button class="button" type="submit">Simpan perubahan</button>
                                </div>
                            </form>
                        </div>
                    @endforeach
                </div>

                <form
                    method="POST"
                    action="{{ route('dashboard.fact') }}"
                    class="stack"
                >
                    @csrf
                    <label>
                        Label
                        <input
                            name="label"
                            maxlength="40"
                            placeholder="Hobi"
                            required
                        >
                    </label>
                    <label>
                        Isi
                        <input
                            name="value"
                            maxlength="300"
                            placeholder="Tulis jawabanmu"
                            required
                        >
                    </label>
                    <button class="button" type="submit">Tambah info</button>
                </form>
            </section>

            <aside class="dashboard-side">
                <section class="dashboard-profile-photo dashboard-profile-photo-desktop" aria-label="Foto profil">
                    @include('components.profile-photo-manager', ['member' => $member])
                </section>

                <section class="panel glass dashboard-password-card">
                    <h2>Ganti password</h2>

                    <form
                        method="POST"
                        action="{{ route('dashboard.password') }}"
                        class="stack"
                        data-action="password"
                    >
                        @csrf
                        @method('PUT')
                        <label>
                            Password lama
                            <input type="password" name="current_password" required>
                        </label>
                        <label>
                            Password baru
                            <input type="password" name="password" minlength="8" required>
                        </label>
                        <label>
                            Ulangi password baru
                            <input
                                type="password"
                                name="password_confirmation"
                                minlength="8"
                                required
                            >
                        </label>
                        <button class="button" type="submit">Ganti password</button>
                    </form>
                </section>
            </aside>
        </div>
    </section>
@endsection
