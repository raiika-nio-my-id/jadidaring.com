{{-- Same markup as a site comment (.news-comment) plus a required source line. $p from ArticlePoll::socialPosts. --}}
<article class="news-comment news-comment--sourced" data-platform="{{ $p['platform'] }}">
    <strong>{{ $p['name'] }}</strong>
    @if ($p['handle'] !== '')
        <span class="news-comment__meta">&#64;{{ $p['handle'] }}</span>
    @endif
    @if (! empty($p['posted']))
        <time class="news-date">{{ $p['posted'] }}</time>
    @endif
    @if (! empty($p['excerpt']))
        <p>{{ $p['excerpt'] }}</p>
    @endif
    <p class="news-comment__source">Dari {{ $p['platform_label'] }} · <a href="{{ $p['url'] }}" rel="nofollow noopener noreferrer" target="_blank">Lihat komentar asli <span aria-hidden="true">↗</span></a></p>
</article>
