{{-- Web Push UI assets, once per page. The modal itself is built by jd-push.js on first open (never auto-prompts). --}}
@once
<script>try{if(localStorage.getItem('jdPush')==='1')document.documentElement.classList.add('jd-push-on')}catch(e){}</script>
<link rel="stylesheet" href="{{ \App\Support\AssetUrl::to('css/jd-push.css') }}">
<script src="{{ \App\Support\AssetUrl::to('js/jd-push.js') }}" defer></script>
@endonce
