{{-- Shared header of both Bed Time Stories listings (/bed-time-stories and /id/dongeng): same elements, order and box sizes in
     both languages so switching EN / ID never moves anything. Title on its own line (one line, never wraps), then one row with
     the EN / ID switch on the left and the bell on the right, then the description (reserved height).
     $headLang: 'en' | 'id'. $langSwitch: from the controller (null when the Indonesian listing has no stories).
     $headSkeleton: true inside the layout's nav skeleton <template> (no h1, no links, no push assets). --}}
@php($hid = ($headLang ?? 'en') === 'id')
@php($hsk = ! empty($headSkeleton))
<div class="clay-section__header bt-head">
    @if ($hsk)
        <div class="clay-section__title bt-head__title">{{ $hid ? 'Dongeng Pengantar Tidur' : 'Bed Time Stories' }}</div>
    @else
        <h1 class="clay-section__title bt-head__title">{{ $hid ? 'Dongeng Pengantar Tidur' : 'Bed Time Stories' }}</h1>
    @endif
    <div class="bt-head__row">
        @if ($hsk)
            <span class="bt-lang bt-lang--sk" aria-hidden="true"><span class="bt-lang__opt" aria-current="true">EN</span><span class="bt-lang__opt">ID</span></span>
            <span class="clay-pill jd-push-bell" aria-hidden="true"><span>🔔</span><span class="jd-push-bell__labels"><span class="jd-push-when-off">Notify me</span><span class="jd-push-when-on">On</span></span></span>
        @else
            @if (! empty($langSwitch))
                @include('clay._bedtime-lang')
            @else
                <span class="bt-head__spacer" aria-hidden="true"></span>
            @endif
            @include('clay._push-bell', ['pushContext' => 'bedtime', 'pushLang' => $hid ? 'id' : 'en'])
        @endif
    </div>
    @if ($hid)
        <p class="bt-head__desc">Dongeng dan fabel klasik dari penulis aslinya, diceritakan ulang oleh Dongeng Anak Kecil.</p>
    @else
        <p class="bt-head__desc">Classic bedtime tales and fables from their original authors, retold by Dongeng Anak Kecil.</p>
    @endif
</div>
