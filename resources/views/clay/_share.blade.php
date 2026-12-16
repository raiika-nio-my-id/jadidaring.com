{{-- Share row: native share (only where navigator.share exists), WhatsApp, X, Facebook, copy link.
     $shareUrl absolute canonical URL, $shareTitle, $shareType ('article' | 'bedtime_story'), $shareId. --}}
@php($u = urlencode($shareUrl))
@php($sen = ($shareUi ?? 'id') === 'en')
@php($p = fn (string $m) => json_encode(['method' => $m, 'content_type' => $shareType, 'item_id' => (string) (int) $shareId]))
<section class="jd-share" data-jd-share data-url="{{ $shareUrl }}" data-title="{{ $shareTitle }}" data-ui="{{ $sen ? 'en' : 'id' }}" aria-labelledby="share-h">
    <h2 class="jd-share__title" id="share-h">{{ $sen ? 'Share' : 'Bagikan' }}</h2>
    <div class="jd-share__row">
        <button type="button" class="clay-pill jd-share__btn jd-share__btn--native" data-share-native data-jd-click="share" data-jd-params="{{ $p('native') }}" hidden>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7.5 7.5 12 3l4.5 4.5"/><path d="M5 13v5a3 3 0 0 0 3 3h8a3 3 0 0 0 3-3v-5"/></svg>
            <span>{{ $sen ? 'Share' : 'Bagikan' }}</span>
        </button>
        <a class="clay-pill jd-share__btn jd-share__btn--wa" href="https://wa.me/?text={{ $u }}" target="_blank" rel="noopener noreferrer" data-jd-click="share" data-jd-params="{{ $p('whatsapp') }}">
            <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2.2a9.7 9.7 0 0 0-8.4 14.6L2.3 21.7l5-1.3A9.7 9.7 0 1 0 12 2.2zm0 17.7a8 8 0 0 1-4.1-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8 8 0 1 1 12 19.9zm4.4-6c-.2-.1-1.4-.7-1.7-.8-.2-.1-.4-.1-.5.1l-.8.9c-.1.2-.3.2-.5.1a6.6 6.6 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.5-.4h-.5a.9.9 0 0 0-.6.3 2.7 2.7 0 0 0-.8 2c0 1.2.9 2.3 1 2.5.1.2 1.7 2.6 4.1 3.6 1.5.7 2.1.7 2.9.6.5-.1 1.4-.6 1.6-1.1.2-.6.2-1 .1-1.1l-.4-.3z"/></svg>
            <span>WhatsApp</span>
        </a>
        <a class="clay-pill jd-share__btn jd-share__btn--x" href="https://twitter.com/intent/tweet?url={{ $u }}" target="_blank" rel="noopener noreferrer" data-jd-click="share" data-jd-params="{{ $p('x') }}">
            <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M17.8 3h3.1l-6.8 7.7L22 21h-6.2l-4.9-6.4L5.3 21H2.2l7.2-8.3L1.8 3h6.4l4.4 5.8L17.8 3zm-1.1 16.2h1.7L7.4 4.7H5.6l11.1 14.5z"/></svg>
            <span>X</span>
        </a>
        <a class="clay-pill jd-share__btn jd-share__btn--fb" href="https://www.facebook.com/sharer/sharer.php?u={{ $u }}" target="_blank" rel="noopener noreferrer" data-jd-click="share" data-jd-params="{{ $p('facebook') }}">
            <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M13.5 21v-7.4h2.5l.4-2.9h-2.9V8.9c0-.8.2-1.4 1.4-1.4h1.6V4.9c-.3 0-1.2-.1-2.3-.1-2.3 0-3.8 1.4-3.8 3.9v2.1H7.8v2.9h2.6V21h3.1z"/></svg>
            <span>Facebook</span>
        </a>
        <button type="button" class="clay-pill jd-share__btn jd-share__btn--copy" data-share-copy data-jd-click="share" data-jd-params="{{ $p('copy_link') }}">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.1 0l3-3a5 5 0 0 0-7.1-7.1l-1.2 1.2"/><path d="M14 11a5 5 0 0 0-7.1 0l-3 3a5 5 0 0 0 7.1 7.1l1.2-1.2"/></svg>
            <span data-share-copy-label>{{ $sen ? 'Copy link' : 'Salin tautan' }}</span>
        </button>
    </div>
    <p class="jd-share__msg" role="status" aria-live="polite"></p>
</section>
<script>if(typeof navigator.share==='function'){document.currentScript.previousElementSibling.querySelector('[data-share-native]').hidden=false;}</script>
<script src="{{ \App\Support\AssetUrl::to('js/jd-share.js') }}" defer></script>
