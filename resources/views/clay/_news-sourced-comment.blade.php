{{-- Same .news-comment markup as a local comment, plus a source line under the name. $p from ArticlePoll::socialPosts. --}}
<article class="news-comment news-comment--sourced" data-platform="{{ $p['platform'] }}">
    <strong>{{ $p['name'] }}</strong>
    <p class="news-comment__source">dari {{ $p['platform_label'] }} · <a href="{{ $p['url'] }}" rel="nofollow noopener noreferrer" target="_blank">lihat asli <span aria-hidden="true">↗</span></a></p>
    @if (! empty($p['excerpt']))
        <p>{{ $p['excerpt'] }}</p>
    @endif
</article>
