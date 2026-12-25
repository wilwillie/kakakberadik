@extends('layouts.app')

@section('content')
    <x-header />

    <main class="section-wrap posts-page">
        <a class="back-link" href="{{ route('dashboard') }}">← Kembali ke dashboard</a>

        <header class="posts-page-header">
            <div class="posts-heading">
                <p class="eyebrow">RUANGMU</p>
                <h1 class="posts-title">Postingan saya</h1>
            </div>
            <div class="posts-header-actions">
                <span class="posts-count">{{ $posts->count() }} postingan</span>
                <button class="button posts-new-button" type="button" data-post-dialog-open="new-post-dialog">
                    <span aria-hidden="true">+</span> Postingan baru
                </button>
            </div>
        </header>

        <section class="posts-grid" aria-label="Galeri postingan">
            <button class="posts-tile tile tile-add" type="button" data-post-dialog-open="new-post-dialog">
                <span class="tile-add-icon" aria-hidden="true">+</span>
                <span>Tambah foto</span>
            </button>

            @foreach ($posts as $post)
                @php $imageUrl = Storage::disk('media')->url($post->image_path); @endphp
                <article class="posts-tile tile" data-post-tile data-post-url="{{ route('post.show', [$post, 'from' => 'dashboard']) }}" data-post-dialog-open="post-edit-dialog-{{ $post->id }}" tabindex="0" role="button" aria-label="Buka postingan{{ $post->caption ? ': '.$post->caption : '' }}">
                    <img src="{{ $imageUrl }}" srcset="{{ $imageUrl }} 1x, {{ $imageUrl }} 2x" alt="Postingan saya" width="640" height="800" decoding="async" loading="{{ $loop->index < 4 ? 'eager' : 'lazy' }}">
                    <div class="tile-meta">
                        @if ($post->caption)
                            <span class="tile-caption">{{ $post->caption }}</span>
                        @endif
                        <span class="tile-meta-line">
                            <x-relative-time :datetime="$post->created_at" />
                            <span aria-hidden="true">·</span>
                            <button class="tile-comment-link" type="button" data-post-comments="dashboard-post-comments-{{ $post->id }}" aria-label="Buka {{ $post->comments_count }} komentar">
                                <img src="{{ asset('images/comment-icon.png') }}" alt="">
                                <span>{{ $post->comments_count }}</span>
                            </button>
                        </span>
                    </div>
                    <button class="tile-more" type="button" aria-label="Opsi postingan" aria-haspopup="menu" aria-expanded="false"><span aria-hidden="true">⋯</span></button>
                    <div class="tile-menu" role="menu" hidden>
                        <button type="button" role="menuitem" data-post-dialog-open="post-edit-dialog-{{ $post->id }}">Edit caption</button>
                        <button type="button" role="menuitem" class="tile-menu-danger" data-post-delete-dialog="post-delete-dialog-{{ $post->id }}">Hapus</button>
                    </div>
                </article>
            @endforeach
        </section>

        @if ($posts->isEmpty())
            <p class="posts-empty-note">Belum ada postingan. Bagikan foto pertamamu.</p>
        @endif
    </main>

    <dialog id="new-post-dialog" class="post-manage-dialog post-new-dialog">
        <button class="post-dialog-close" type="button" data-post-dialog-close aria-label="Tutup">×</button>
        <form method="POST" action="{{ route('dashboard.post') }}" enctype="multipart/form-data" class="post-manage-form" data-action="post-upload" data-loading-text="Mengunggah...">
            @csrf
            <h2>Postingan baru</h2>
            <label class="upload-zone">
                <input type="file" name="image" accept="image/*" required data-post-image-input>
                <span class="upload-placeholder"><strong class="upload-plus" aria-hidden="true">+</strong><strong>Pilih foto</strong><small>JPG, PNG, atau HEIC. Dikompres otomatis.</small></span>
                <img class="upload-preview" alt="Pratinjau foto" hidden>
                <span class="upload-change" hidden>Ganti foto</span>
            </label>
            <div class="post-new-fields">
                <label>Caption (opsional)<textarea name="caption" maxlength="280" rows="3"></textarea></label>
                <button class="button" type="submit">Posting</button>
            </div>
        </form>
    </dialog>

    @foreach ($posts as $post)
        <dialog id="post-edit-dialog-{{ $post->id }}" class="post-manage-dialog">
            <button class="post-dialog-close" type="button" data-post-dialog-close aria-label="Tutup">×</button>
            <form method="POST" action="{{ route('dashboard.post.update', $post) }}" class="post-manage-form" data-action="post-update">
                @csrf
                @method('PUT')
                <h2>Edit postingan</h2>
                <label>Caption<textarea name="caption" maxlength="280" rows="3">{{ $post->caption }}</textarea></label>
                <button class="button" type="submit">Simpan perubahan</button>
            </form>
        </dialog>
    @endforeach

    @foreach ($posts as $post)
        <dialog id="dashboard-post-comments-{{ $post->id }}" class="post-preview-dialog">
            <div class="post-preview-shell">
                <button class="post-preview-close icon-button" type="button" aria-label="Tutup komentar">×</button>
                <img src="{{ Storage::disk('media')->url($post->image_path) }}" alt="Postingan {{ $member->full_name }}">
                <section class="post-comments-panel">
                    <div class="post-owner-header">
                        <a class="comment-user-link" href="{{ route('profile', $member->nickname) }}"><x-avatar :member="$member" class="comment-avatar" /></a>
                        <a class="comment-user-link" href="{{ route('profile', $member->nickname) }}"><strong>{{ $member->nickname }}</strong></a>
                    </div>
                    <div class="post-comments-heading">
                        <a class="comment-user-link" href="{{ route('profile', $member->nickname) }}"><x-avatar :member="$member" class="comment-avatar" /></a>
                        <div class="post-owner-caption">
                            <div>
                                <a class="comment-user-link" href="{{ route('profile', $member->nickname) }}"><strong>{{ $member->nickname }}</strong></a>
                                @if ($post->caption)<span>{{ $post->caption }}</span>@endif
                            </div>
                            <x-relative-time :datetime="$post->created_at" class="comment-time" />
                        </div>
                    </div>
                    <div class="post-comments-list">
                        @forelse ($post->rootComments as $comment)
                            <x-comment-item :comment="$comment" :valid-nicknames="$validNicknames" />
                        @empty
                            <p class="muted">Belum ada komentar.</p>
                        @endforelse
                    </div>
                    <footer class="comments-footer">
                        <div class="comments-summary" aria-label="Jumlah komentar">
                            <img src="{{ asset('images/comment-icon.png') }}" alt="">
                            <span>{{ $post->comments_count }}</span>
                        </div>
                        @auth
                            <form method="POST" action="{{ route('comments.store', $post, false) }}" class="comment-form">
                                @csrf
                                <x-avatar :member="auth()->user()" class="comment-form-avatar" />
                                <input name="body" maxlength="500" placeholder="Tambahkan komentar..." autocomplete="off" required>
                                <button class="button comment-submit" type="submit" aria-label="Kirim komentar" title="Kirim komentar"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z" /><path d="M22 2 11 13" /></svg></button>
                            </form>
                        @else
                            <p class="muted comment-login-note"><a href="{{ route('login') }}">Masuk</a>&nbsp;untuk menambahkan komentar.</p>
                        @endauth
                    </footer>
                </section>
            </div>
        </dialog>
    @endforeach

    @foreach ($posts as $post)
        <dialog id="post-delete-dialog-{{ $post->id }}" class="post-manage-dialog post-delete-dialog">
            <button class="post-dialog-close" type="button" data-post-dialog-close aria-label="Tutup">×</button>
            <div class="post-delete-content">
                <h2>Hapus postingan?</h2>
                <p>Anda yakin ingin menghapus postingan ini?</p>
                <form method="POST" action="{{ route('dashboard.post.delete', $post) }}" class="post-delete-actions" data-loading-text="Menghapus...">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="post-delete-confirm">Hapus</button>
                    <button type="button" data-post-dialog-close class="post-delete-cancel">Batal</button>
                </form>
            </div>
        </dialog>
    @endforeach
@endsection
