<label for="title">Judul</label>
<input class="clay-input" id="title" name="title" value="{{ old('title', $story?->title) }}" minlength="3" maxlength="160" required>

<label for="slug">Slug (opsional, otomatis dibuat dari judul bila kosong)</label>
<input class="clay-input" id="slug" name="slug" value="{{ old('slug', $story?->slug) }}" maxlength="160" placeholder="judul-cerita">

<div class="adm-form-grid">
    <div class="adm-form">
        <label for="author">Penulis Asli (wajib)</label>
        <input class="clay-input" id="author" name="author" value="{{ old('author', $story?->author) }}" minlength="2" maxlength="120" required placeholder="Aesop">
    </div>
    <div class="adm-form">
        <label for="author_origin">Asal / Era Penulis</label>
        <input class="clay-input" id="author_origin" name="author_origin" value="{{ old('author_origin', $story?->author_origin) }}" maxlength="120" placeholder="Yunani kuno">
    </div>
</div>

<div class="adm-form-grid">
    <div class="adm-form">
        <label for="adapter">Diceritakan Ulang Oleh</label>
        <input class="clay-input" id="adapter" name="adapter" value="{{ old('adapter', $story?->adapter ?? 'Dongeng Anak Kecil') }}" maxlength="120">
    </div>
    <div class="adm-form">
        <label for="language">Bahasa</label>
        <select class="clay-input" id="language" name="language">
            <option value="en" @selected(old('language', $story?->language ?? 'en') === 'en')>English (en)</option>
            <option value="id" @selected(old('language', $story?->language) === 'id')>Indonesia (id)</option>
        </select>
    </div>
</div>

<label for="summary">Ringkasan (opsional, diambil dari awal body bila kosong)</label>
<textarea class="clay-input" id="summary" name="summary" maxlength="300" rows="3">{{ old('summary', $story?->summary) }}</textarea>

<label for="body">Isi Cerita (paragraf teks polos dipisahkan baris kosong, tanpa HTML)</label>
<textarea class="clay-input adm-body-input" id="body" name="body" maxlength="20000" rows="12" required placeholder="Tulis isi cerita di sini. Pisahkan tiap paragraf dengan baris kosong.">{{ old('body', $story?->body) }}</textarea>

<label for="moral">Pesan Moral (opsional)</label>
<textarea class="clay-input" id="moral" name="moral" maxlength="2000" rows="2" placeholder="Pesan moral cerita...">{{ old('moral', $story?->moral) }}</textarea>

<fieldset class="adm-fieldset" style="margin-top:10px">
    <legend>Versi Bahasa Indonesia (opsional)</legend>
    <p class="adm-muted" style="margin:0 0 8px">Isi judul dan isi cerita untuk menerbitkan versi Indonesia di <code>/id/dongeng/…</code> dengan tombol EN / ID. Kosongkan keduanya untuk menghapus versi Indonesia.</p>
    @if ($story?->urlId())
        <p style="margin:0 0 8px"><a href="{{ $story->urlId() }}" target="_blank" rel="noopener">Lihat versi Indonesia ↗</a></p>
    @endif

    <label for="title_id">Judul (Indonesia)</label>
    <input class="clay-input" id="title_id" name="title_id" value="{{ old('title_id', $story?->title_id) }}" minlength="3" maxlength="160" lang="id">

    <div class="adm-form-grid">
        <div class="adm-form">
            <label for="slug_id">Slug Indonesia (opsional, otomatis dari judul)</label>
            <input class="clay-input" id="slug_id" name="slug_id" value="{{ old('slug_id', $story?->slug_id) }}" maxlength="160" placeholder="judul-dongeng">
        </div>
        <div class="adm-form">
            <label for="author_origin_id">Asal / Era Penulis (Indonesia)</label>
            <input class="clay-input" id="author_origin_id" name="author_origin_id" value="{{ old('author_origin_id', $story?->author_origin_id) }}" maxlength="120" placeholder="Yunani kuno">
        </div>
    </div>

    <label for="summary_id">Ringkasan (Indonesia, opsional)</label>
    <textarea class="clay-input" id="summary_id" name="summary_id" maxlength="300" rows="2" lang="id">{{ old('summary_id', $story?->summary_id) }}</textarea>

    <label for="body_id">Isi Cerita (Indonesia, teks polos, paragraf dipisahkan baris kosong)</label>
    <textarea class="clay-input adm-body-input" id="body_id" name="body_id" maxlength="20000" rows="10" lang="id">{{ old('body_id', $story?->body_id) }}</textarea>

    <label for="moral_id">Pesan Moral (Indonesia)</label>
    <textarea class="clay-input" id="moral_id" name="moral_id" maxlength="2000" rows="2" lang="id">{{ old('moral_id', $story?->moral_id) }}</textarea>
</fieldset>
