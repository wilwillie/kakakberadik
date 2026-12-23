@extends('layouts.app')

@section('content')
    <x-header />

    <section class="hero section-wrap">
        <div class="hero-copy">
            <p class="eyebrow">ruang kecil, cerita yang besar</p>
            <h1>Tiga orang, satu tempat buat pulang.</h1>
            <p>
                Foto, cerita singkat, dan hal-hal kecil yang ingin kami simpan bareng-bareng.
            </p>
        </div>

        <img
            class="hero-logo"
            src="{{ asset('images/logo_kakakberadik.png') }}"
            alt="Tiga sahabat kakak beradik"
        >
    </section>

    <section class="section-wrap">
        <div class="section-heading">
            <p class="eyebrow">baru saja</p>
            <h2>Potongan cerita terbaru</h2>
        </div>

        @if ($posts->isEmpty())
            <div class="empty glass">
                Belum ada foto yang dibagikan. Nanti kalau sudah ada, ceritanya muncul di sini.
            </div>
        @else
            <div class="gallery latest-posts-gallery">
                @foreach ($posts as $post)
                    <article class="post-card latest-post-card">
                        <a href="{{ route('profile', $post->member->nickname) }}" class="mobile-post-owner">
                            <x-avatar :member="$post->member" class="mobile-post-avatar" />
                            <strong>{{ $post->member->nickname }}</strong>
                        </a>
                        <button
                            class="latest-post-trigger"
                            type="button"
                            data-post-preview="post-preview-{{ $post->id }}"
                            aria-label="Buka postingan"
                        >
                            <img
                                src="{{ Storage::disk('media')->url($post->image_path) }}"
                                alt="Postingan dari {{ $post->member->full_name }}"
                                loading="lazy"
                            >
                        </button>

                        <button
                            class="latest-comment-trigger icon-button"
                            type="button"
                            data-post-comments="post-preview-{{ $post->id }}"
                            aria-label="Lihat komentar"
                            title="Komentar"
                        >
                            <img src="{{ asset('images/comment-icon.png') }}" alt="">
                            <span>{{ $post->comments->count() }}</span>
                        </button>
                        <div class="mobile-post-caption">
                            <x-avatar :member="$post->member" class="mobile-post-avatar" />
                            <div>
                                <a class="comment-user-link" href="{{ route('profile', $post->member->nickname) }}"><strong>{{ $post->member->nickname }}</strong></a>
                                @if ($post->caption)
                                    <span>{{ $post->caption }}</span>
                                @endif
                                <x-relative-time :datetime="$post->created_at" class="mobile-post-time muted" />
                            </div>
                        </div>
                    </article>

                    <dialog id="post-preview-{{ $post->id }}" class="post-preview-dialog">
                        <div class="post-preview-shell">
                            <button class="post-preview-close icon-button" type="button" aria-label="Tutup preview">×</button>
                            <img
                                src="{{ Storage::disk('media')->url($post->image_path) }}"
                                alt="Postingan dari {{ $post->member->full_name }}"
                            >
                            <section class="post-comments-panel">
                                <div class="post-owner-header">
                                    <a class="comment-user-link" href="{{ route('profile', $post->member->nickname) }}"><x-avatar :member="$post->member" class="comment-avatar" /></a>
                                    <a class="comment-user-link" href="{{ route('profile', $post->member->nickname) }}"><strong>{{ $post->member->nickname }}</strong></a>
                                </div>

                                <div class="post-comments-heading">
                                    <a class="comment-user-link" href="{{ route('profile', $post->member->nickname) }}"><x-avatar :member="$post->member" class="comment-avatar" /></a>
                                    <div class="post-owner-caption">
                                        <div>
                                            <a class="comment-user-link" href="{{ route('profile', $post->member->nickname) }}"><strong>{{ $post->member->nickname }}</strong></a>
                                            @if ($post->caption)
                                                <span>{{ $post->caption }}</span>
                                            @endif
                                        </div>
                                        <x-relative-time :datetime="$post->created_at" class="comment-time" />
                                    </div>
                                </div>

                                <div class="post-comments-list">
                                    @forelse ($post->comments as $comment)
                                        <div class="comment-item">
                                            <a class="comment-user-link" href="{{ route('profile', $comment->member->nickname) }}"><x-avatar :member="$comment->member" class="comment-avatar" /></a>
                                            <div>
                                                <p>
                                                    <a class="comment-user-link" href="{{ route('profile', $comment->member->nickname) }}"><strong>{{ $comment->member->nickname }}</strong></a>
                                                    {{ $comment->body }}
                                                </p>
                                                <x-relative-time :datetime="$comment->created_at" class="comment-time" />
                                            </div>
                                        </div>
                                    @empty
                                        <p class="muted">Belum ada komentar.</p>
                                    @endforelse
                                </div>

                                <footer class="comments-footer">
                                    <div class="comments-summary" aria-label="Jumlah komentar">
                                        <img
                                            src="{{ asset('images/comment-icon.png') }}"
                                            alt=""
                                        >
                                        <span>{{ $post->comments->count() }}</span>
                                    </div>

                                    @auth
                                        <form method="POST" action="{{ route('comments.store', $post, false) }}" class="comment-form">
                                            @csrf
                                            <x-avatar
                                                :member="auth()->user()"
                                                class="comment-form-avatar"
                                            />
                                            <input name="body" maxlength="500" placeholder="Tambahkan komentar..." autocomplete="off" required>
                                            <button
                                                class="button comment-submit"
                                                type="submit"
                                                aria-label="Kirim komentar"
                                                title="Kirim komentar"
                                            >
                                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                                    <path d="m22 2-7 20-4-9-9-4Z" />
                                                    <path d="M22 2 11 13" />
                                                </svg>
                                            </button>
                                        </form>
                                    @else
                                        <p class="muted comment-login-note">
                                            <a href="{{ route('login') }}">Masuk</a>&nbsp;untuk menambahkan komentar.
                                        </p>
                                    @endauth
                                </footer>
                            </section>
                        </div>
                    </dialog>
                @endforeach
            </div>
        @endif
    </section>

    <section class="section-wrap members-section">
        <div class="section-heading">
            <p class="eyebrow">orang-orangnya</p>
            <h2>Kenalan sama kami</h2>
        </div>

        <div class="member-grid">
            @foreach ($members as $member)
                <a class="member-card glass" href="{{ route('profile', $member->nickname) }}">
                    <x-avatar :member="$member" class="member-avatar" />
                    <span class="member-name">{{ $member->nickname }}</span>
                </a>
            @endforeach
        </div>
    </section>

    <footer class="section-wrap footer">
        dibuat pelan-pelan oleh kami bertiga.
    </footer>
@endsection
