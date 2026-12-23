@php
    $relativeTime = \App\Support\RelativeTime::class;
@endphp

<time
    class="relative-time {{ $class ?? '' }}"
    datetime="{{ $relativeTime::iso8601($datetime) }}"
    title="{{ $relativeTime::title($datetime) }}"
    data-relative-time
>
    {{ $relativeTime::label($datetime) }}
</time>
