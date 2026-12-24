@extends('layouts.app')

@section('content')
    <x-header />

    <main class="section-wrap posts-page">
        <a class="back-link" href="{{ route('dashboard') }}">
            ← Kembali ke dashboard
        </a>

        <div class="dashboard-intro">
            <p class="eyebrow">ruangmu</p>
            <h1>Postingan saya</h1>
            <p class="muted">
                Unggah, edit, atau hapus foto dan caption yang pernah kamu bagikan.
            </p>
        </div>

        <section class="panel glass post-upload-panel">
            <h2>Tambah postingan</h2>

            <form
                method="POST"
                action="{{ route('dashboard.post') }}"
                enctype="multipart/form-data"
                class="stack"
                data-action="post-upload"
            >
                @csrf
                <label>
                    Foto
                    <input
                        type="file"
                        name="image"
                        accept="image/jpeg,image/png,image/webp,image/heic,image/heif,.heic,.heif"
                        required
                    >
                </label>

                <label>
                    Caption (opsional)
                    <textarea name="caption" maxlength="280" rows="2"></textarea>
                </label>

                <button class="button" type="submit">Unggah foto</button>
            </form>
        </section>

        @if ($posts->isEmpty())
            <div class="empty glass posts-empty">
                Belum ada postingan. Unggah foto pertamamu di atas.
            </div>
        @else
            <section class="posts-list">
                @foreach ($posts as $post)
                    <article class="post-management-card glass">
                        <img
                            src="{{ Storage::disk('media')->url($post->image_path) }}"
                            alt="Postingan saya"
                            loading="lazy"
                        >

                        <div class="post-management-content">
                            <div class="post-management-heading">
                                <div class="post-meta">
                                    <strong>{{ $member->nickname }}</strong>
                                    @if ($post->caption)
                                        <span class="post-caption-text">{{ $post->caption }}</span>
                                    @endif
                                </div>

                                <div class="post-actions">
                                    <button
                                        class="icon-button"
                                        type="button"
                                        data-post-edit="post-edit-{{ $post->id }}"
                                        aria-label="Edit postingan"
                                        title="Edit"
                                    >
                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M12 20h9" />
                                            <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z" />
                                        </svg>
                                    </button>

                                    <form
                                        method="POST"
                                        action="{{ route('dashboard.post.delete', $post) }}"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            class="icon-button text-danger"
                                            type="submit"
                                            aria-label="Hapus postingan"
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
                                </div>
                            </div>

                            <x-relative-time :datetime="$post->created_at" class="muted" />

                            <form
                                id="post-edit-{{ $post->id }}"
                                method="POST"
                                action="{{ route('dashboard.post.update', $post) }}"
                                enctype="multipart/form-data"
                                class="post-edit-form is-hidden"
                                data-action="post-update"
                            >
                                @csrf
                                @method('PUT')

                                <label>
                                    Ganti foto (opsional)
                                    <input
                                        type="file"
                                        name="image"
                                        accept="image/jpeg,image/png,image/webp,image/heic,image/heif,.heic,.heif"
                                    >
                                </label>

                                <label>
                                    Caption
                                    <textarea name="caption" maxlength="280" rows="3">{{ $post->caption }}</textarea>
                                </label>

                                <button class="button" type="submit">Simpan perubahan</button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </section>
        @endif
    </main>
@endsection
