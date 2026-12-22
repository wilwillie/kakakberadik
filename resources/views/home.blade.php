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
            <div class="gallery">
                @foreach ($posts as $post)
                    <article class="post-card">
                        <img
                            src="{{ Storage::disk('media')->url($post->image_path) }}"
                            alt="Postingan dari {{ $post->member->full_name }}"
                            loading="lazy"
                        >

                        <div class="post-caption">
                            <strong>{{ $post->member->nickname }}</strong>

                            @if ($post->caption)
                                <p>{{ $post->caption }}</p>
                            @endif

                            <p class="muted">
                                {{ $post->created_at->timezone(config('app.timezone'))->locale('id')->translatedFormat('l, d F Y') }}
                                ·
                                {{ $post->created_at->timezone(config('app.timezone'))->format('H.i') }} WIB
                            </p>
                        </div>
                    </article>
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
                <a
                    class="member-card glass"
                    href="{{ route('profile', $member->nickname) }}"
                >
                    <x-avatar
                        :member="$member"
                        class="member-avatar"
                    />
                    <span class="member-name">{{ $member->nickname }}</span>
                </a>
            @endforeach
        </div>
    </section>

    <footer class="section-wrap footer">
        dibuat pelan-pelan oleh kami bertiga.
    </footer>
@endsection
