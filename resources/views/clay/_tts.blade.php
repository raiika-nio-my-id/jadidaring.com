{{-- Listen-to-this player (browser Web Speech API, no server cost).
     $ttsKind: 'artikel' | 'cerita'. $ttsLang: language hint ('id' | 'en'); JS re-detects from the text.
     Hidden until the inline check confirms speechSynthesis exists, so unsupported browsers never see a dead button. --}}
@php($ttsKind = $ttsKind ?? 'artikel')
@php($ten = ($ttsUi ?? 'id') === 'en')
@php($ttsListen = $ten ? ($ttsKind === 'cerita' ? 'Listen to the story' : 'Listen to the article') : 'Dengarkan '.$ttsKind)
<div class="jd-tts" data-jd-tts data-kind="{{ $ttsKind }}" data-lang="{{ $ttsLang ?? 'id' }}" data-ui="{{ $ten ? 'en' : 'id' }}" role="group" aria-label="{{ $ttsListen }}" hidden>
    @if (!empty($ttsModes))
        <div class="jd-tts__modes" data-tts-modes role="group" aria-label="Pilih yang dibacakan">
            <button type="button" class="clay-pill jd-tts__mode" data-tts-mode="full" aria-pressed="true">Lengkap</button>
            <button type="button" class="clay-pill jd-tts__mode" data-tts-mode="kp" aria-pressed="false">Poin penting</button>
        </div>
    @endif
    <button type="button" class="clay-btn clay-btn--primary jd-tts__play" data-tts-play aria-pressed="false">
        <svg class="jd-tts__ico jd-tts__ico--play" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M8 5.6v12.8a1 1 0 0 0 1.5.86l10.2-6.4a1 1 0 0 0 0-1.72L9.5 4.74A1 1 0 0 0 8 5.6z"/></svg>
        <svg class="jd-tts__ico jd-tts__ico--pause" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="5" width="4.2" height="14" rx="1.4" fill="currentColor"/><rect x="13.8" y="5" width="4.2" height="14" rx="1.4" fill="currentColor"/></svg>
        <span data-tts-label>{{ $ttsListen }}</span>
    </button>
    <button type="button" class="clay-pill jd-tts__skip" data-tts-prev aria-label="{{ $ten ? 'Previous part' : 'Bagian sebelumnya' }}" title="{{ $ten ? 'Previous part' : 'Bagian sebelumnya' }}" hidden>
        <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="5" width="2.6" height="14" rx="1.2" fill="currentColor"/><path fill="currentColor" d="M19 6.2v11.6a1 1 0 0 1-1.55.83L9.3 13.2a1.4 1.4 0 0 1 0-2.4l8.15-5.43A1 1 0 0 1 19 6.2z"/></svg>
    </button>
    <button type="button" class="clay-pill jd-tts__skip" data-tts-next aria-label="{{ $ten ? 'Next part' : 'Bagian selanjutnya' }}" title="{{ $ten ? 'Next part' : 'Bagian selanjutnya' }}" hidden>
        <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><rect x="16.4" y="5" width="2.6" height="14" rx="1.2" fill="currentColor"/><path fill="currentColor" d="M5 6.2v11.6a1 1 0 0 0 1.55.83l8.15-5.43a1.4 1.4 0 0 0 0-2.4L6.55 5.37A1 1 0 0 0 5 6.2z"/></svg>
    </button>
    <button type="button" class="clay-pill jd-tts__stop" data-tts-stop aria-label="{{ $ten ? 'Stop reading' : 'Berhenti membaca' }}" title="{{ $ten ? 'Stop' : 'Berhenti' }}" hidden>
        <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="6" width="12" height="12" rx="2.5" fill="currentColor"/></svg>
    </button>
    <label class="clay-pill jd-tts__speed" title="{{ $ten ? 'Reading speed' : 'Pilih kecepatan baca' }}">
        <span class="sr-only">{{ $ten ? 'Reading speed' : 'Kecepatan baca' }}</span>
        <svg class="jd-tts__speed-ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4.5 16a8 8 0 1 1 15 0"/><path d="m12 13 3.5-4"/></svg>
        <select data-tts-speed>
            @foreach ([0.5, 0.75, 1, 1.5, 2, 3] as $r)
                <option value="{{ $r }}"{!! $r == 1 ? ' selected' : '' !!}>{{ $ten ? (string) $r : str_replace('.', ',', (string) $r) }}×</option>
            @endforeach
        </select>
        <svg class="jd-tts__speed-caret" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </label>
    <div class="jd-tts__status">
        <span class="jd-tts__text" data-tts-status aria-live="polite">{{ $ten ? 'Device voice' : 'Suara bawaan perangkat' }}</span>
        <span class="jd-tts__bar" aria-hidden="true"><span data-tts-bar></span></span>
    </div>
</div>
<script>if('speechSynthesis' in window&&'SpeechSynthesisUtterance' in window){document.currentScript.previousElementSibling.hidden=false;}</script>
<script src="{{ \App\Support\AssetUrl::to('js/jd-tts.js') }}" defer></script>
