@extends('layouts.app')

@section('content')
    <x-header />

    <section class="section-wrap profile-hero">
        <a class="back-link" href="{{ route('home') }}">← kembali</a>

        <div class="profile-head">
            <x-avatar :member="$member" class="profile-avatar" />
            <div>
                <p class="eyebrow">{{ $member->nickname }}</p>
                <h1>{{ $member->full_name }}</h1>
            </div>
        </div>
    </section>

    <section class="section-wrap narrow">
        @if ($member->facts->isNotEmpty())
            <div class="fact-list">
                @foreach ($member->facts as $fact)
                    <div class="fact glass">
                        <span>{{ $fact->label }}</span>
                        <strong>{{ $fact->value }}</strong>
                    </div>
                @endforeach
            </div>
        @else
            <div class="empty glass">
                Belum ada cerita dari {{ $member->full_name }}.
            </div>
        @endif

        @if ($member->posts->isNotEmpty())
            <h2 class="subheading">Postingan {{ $member->nickname }}</h2>

            <div class="gallery latest-posts-gallery profile-posts-gallery">
                @foreach ($member->posts as $post)
                    <article class="post-card latest-post-card">
                        <a href="{{ route('profile', $member->nickname) }}" class="mobile-post-owner">
                            <x-avatar :member="$member" class="mobile-post-avatar" />
                            <strong>{{ $member->nickname }}</strong>
                        </a>
                        <button
                            class="latest-post-trigger"
                            type="button"
                            data-post-preview="profile-post-preview-{{ $post->id }}"
                            data-post-url="{{ route('post.show', $post) }}"
                            aria-label="Buka postingan"
                        >
                            <img
                                src="{{ Storage::disk('media')->url($post->image_path) }}"
                                alt="Postingan {{ $member->full_name }}"
                                loading="lazy"
                            >
                        </button>
                        <button
                            class="latest-comment-trigger icon-button"
                            type="button"
                            data-post-comments="profile-post-preview-{{ $post->id }}"
                            aria-label="Lihat komentar"
                            title="Komentar"
                        >
                            <img src="{{ asset('images/comment-icon.png') }}" alt="">
                            <span>{{ $post->comments->count() }}</span>
                        </button>
                        <div class="mobile-post-caption">
                            <x-avatar :member="$member" class="mobile-post-avatar" />
                            <div>
                                <strong>{{ $member->nickname }}</strong>
                                @if ($post->caption)
                                    <span>{{ $post->caption }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="post-caption">
                            <div class="post-meta">
                                <strong>{{ $member->nickname }}</strong>
                                @if ($post->caption)
                                    <span class="post-caption-text">{{ $post->caption }}</span>
                                @endif
                            </div>
                            <x-relative-time :datetime="$post->created_at" class="muted" />
                        </div>
                    </article>

                    <dialog id="profile-post-preview-{{ $post->id }}" class="post-preview-dialog">
                        <div class="post-preview-shell">
                            <button class="post-preview-close icon-button" type="button" aria-label="Tutup preview">×</button>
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
                                                <p><a class="comment-user-link" href="{{ route('profile', $comment->member->nickname) }}"><strong>{{ $comment->member->nickname }}</strong></a> {{ $comment->body }}</p>
                                                <x-relative-time :datetime="$comment->created_at" class="comment-time" />
                                            </div>
                                        </div>
                                    @empty
                                        <p class="muted">Belum ada komentar.</p>
                                    @endforelse
                                </div>
                                <footer class="comments-footer">
                                    <div class="comments-summary" aria-label="Jumlah komentar">
                                        <img src="{{ asset('images/comment-icon.png') }}" alt="">
                                        <span>{{ $post->comments->count() }}</span>
                                    </div>
                                    @auth
                                        <form method="POST" action="{{ route('comments.store', $post, false) }}" class="comment-form">
                                            @csrf
                                            <x-avatar :member="auth()->user()" class="comment-form-avatar" />
                                            <input name="body" maxlength="500" placeholder="Tambahkan komentar..." autocomplete="off" required>
                                            <button class="button comment-submit" type="submit" aria-label="Kirim komentar" title="Kirim komentar">
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z" /><path d="M22 2 11 13" /></svg>
                                            </button>
                                        </form>
                                    @else
                                        <p class="muted comment-login-note"><a href="{{ route('login') }}">Masuk</a>&nbsp;untuk menambahkan komentar.</p>
                                    @endauth
                                </footer>
                            </section>
                        </div>
                    </dialog>
                @endforeach
            </div>
        @endif
    </section>
@endsection
