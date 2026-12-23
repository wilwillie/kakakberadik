@extends('layouts.app')

@section('content')
    <x-header />

    <main class="single-post-page mobile-post-feed-page" data-selected-post="{{ $post->id }}">
        <div class="single-post-topbar">
            <a class="single-post-back" href="{{ route('profile', $member->nickname) }}" aria-label="Kembali">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
            </a>
            <h1 class="single-post-heading">Postingan {{ $member->nickname }}</h1>
        </div>

        <div class="single-post-feed">
            @foreach ($member->posts as $feedPost)
                <article id="single-post-{{ $feedPost->id }}" class="single-post-card">
                    <a class="single-post-owner comment-user-link" href="{{ route('profile', $member->nickname) }}">
                        <x-avatar :member="$member" class="mobile-post-avatar" />
                        <strong>{{ $member->nickname }}</strong>
                    </a>
                    <img class="single-post-image" src="{{ Storage::disk('media')->url($feedPost->image_path) }}" alt="Postingan {{ $member->full_name }}" data-post-comments="single-post-comments-{{ $feedPost->id }}" data-post-image-trigger>
                    <button class="single-post-comment-trigger latest-comment-trigger icon-button" type="button" data-post-comments="single-post-comments-{{ $feedPost->id }}" aria-label="Lihat komentar" title="Komentar">
                        <img src="{{ asset('images/comment-icon.png') }}" alt="">
                        <span>{{ $feedPost->comments->count() }}</span>
                    </button>
                    <div class="single-post-caption">
                        <a class="comment-user-link" href="{{ route('profile', $member->nickname) }}"><strong>{{ $member->nickname }}</strong></a>
                        @if ($feedPost->caption)<span>{{ $feedPost->caption }}</span>@endif
                    </div>
                </article>

                <dialog id="single-post-comments-{{ $feedPost->id }}" class="post-preview-dialog">
                    <div class="post-preview-shell">
                        <button class="post-preview-close icon-button" type="button" aria-label="Tutup komentar">×</button>
                        <img
                            src="{{ Storage::disk('media')->url($feedPost->image_path) }}"
                            alt="Postingan {{ $member->full_name }}"
                        >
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
                                        @if ($feedPost->caption)<span>{{ $feedPost->caption }}</span>@endif
                                    </div>
                                    <x-relative-time :datetime="$feedPost->created_at" class="comment-time" />
                                </div>
                            </div>
                            <div class="post-comments-list">
                                @forelse ($feedPost->comments as $comment)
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
                                    <span>{{ $feedPost->comments->count() }}</span>
                                </div>
                                @auth
                                    <form method="POST" action="{{ route('comments.store', $feedPost, false) }}" class="comment-form">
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
        </div>
    </main>
@endsection
