@php
    $validNicknames = $validNicknames ?? [];
    $parts = preg_split('/(@[A-Za-z0-9_]+)/', $comment->body, -1, PREG_SPLIT_DELIM_CAPTURE);
    $rootId = $comment->parent_id ?: $comment->id;
@endphp
<article class="comment-item cm-item {{ ($isReply ?? false) ? 'comment-item--reply' : '' }}" data-comment-id="{{ $comment->id }}" data-root-id="{{ $rootId }}" data-nick="{{ $comment->member->nickname }}" data-created-at="{{ $comment->created_at->toIso8601String() }}" @can('delete', $comment) data-can-delete="true" @endcan>
    <a class="comment-user-link" href="{{ route('profile', $comment->member->nickname) }}"><x-avatar :member="$comment->member" class="comment-avatar" /></a>
    <div class="comment-content">
        <p>
            <a class="comment-user-link" href="{{ route('profile', $comment->member->nickname) }}"><strong>{{ $comment->member->nickname }}</strong></a>
            @foreach ($parts as $part)
                @if (preg_match('/^@[A-Za-z0-9_]+$/', $part) && in_array(strtolower(substr($part, 1)), $validNicknames, true))
                    <span class="mention">{{ $part }}</span>
                @else
                    {{ $part }}
                @endif
            @endforeach
        </p>
        @can('delete', $comment)
            <button type="button" class="cm-more" aria-label="Opsi komentar" aria-haspopup="menu" aria-expanded="false">⋯</button>
        @endcan
        <div class="comment-meta"><x-relative-time :datetime="$comment->created_at" class="comment-time" /> <button type="button" class="comment-reply" aria-label="Balas komentar {{ $comment->member->nickname }}">Balas</button></div>
    </div>
</article>
@if (!($isReply ?? false) && $comment->replies->isNotEmpty())
    <button type="button" class="comment-toggle" aria-expanded="false" aria-controls="replies-{{ $comment->id }}">
        <span class="comment-toggle-line"></span><span> Lihat {{ $comment->replies->count() }} balasan lainnya</span>
    </button>
    <div id="replies-{{ $comment->id }}" class="comment-replies" hidden>
        @foreach ($comment->replies as $reply)
            <x-comment-item :comment="$reply" :is-reply="true" :valid-nicknames="$validNicknames" />
        @endforeach
    </div>
@endif
