@extends('layouts.app')

@section('content')
    <section class="graduate-page">
        <a class="back-link" href="{{ route('home') }}">← kakak beradik</a>

        @if (! $open)
            <div class="gate glass">
                <p class="eyebrow">sebuah pintu kecil</p>
                <h1>Ada sesuatu buat {{ $graduate->display_name }}.</h1>
                <p>Suka warna apa? (contoh: merahungu (bahasa indo))</p>

                @if ($errors->any())
                    <div class="form-error">{{ $errors->first('answer') }}</div>
                @endif

                <form
                    method="POST"
                    action="{{ route('graduate.unlock', $graduate->slug) }}"
                    class="stack"
                    data-action="graduate-unlock"
                >
                    @csrf
                    <input name="answer" aria-label="Jawaban warna" required autofocus>
                    <button class="button" type="submit">Buka ucapan</button>
                </form>
            </div>
        @else
            <div class="graduate-content {{ session('graduate_open') ? 'graduate-reveal' : '' }}">
                <p class="eyebrow">selamat lulus sidang akhir</p>
                <h1>{{ $graduate->display_name }}, <span>{{ $graduate->degree }}</span></h1>
                <small class="unofficial">(unofficial)</small>
                <p class="message">{{ $graduate->message }}</p>

                <div
                    class="bouquet-scene"
                    data-stopmotion
                    data-image="{{ asset('images/'.$graduate->flower_image) }}"
                    aria-label="Animasi buket bunga untuk {{ $graduate->display_name }}"
                >
                    <img
                        src="{{ asset('images/'.$graduate->flower_image) }}"
                        alt="Buket bunga untuk {{ $graduate->display_name }}"
                    >
                </div>

                @if ($graduate->video_url)
                    <div class="video-facade" data-video-url="{{ $graduate->video_url }}">
                        <div class="video-placeholder">
                            <span>Proses bikin buketnya, dari Willi</span>
                            <button type="button" class="play-button" aria-label="Putar video">▶</button>
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </section>
@endsection
