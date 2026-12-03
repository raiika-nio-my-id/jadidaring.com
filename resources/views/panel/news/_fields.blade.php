            <label for="title">Judul</label>
            <input class="clay-input" id="title" name="title" value="{{ old('title', $article?->title) }}" minlength="10" maxlength="200" required>
            <label for="topic">Topik</label>
            <select class="clay-input" id="topic" name="topic">
                @foreach ($topics as $slug => $name)<option value="{{ $slug }}" @selected(old('topic', $article?->topic) === $slug)>{{ $name }}</option>@endforeach
            </select>
            @if ($article)<p class="adm-muted">Ganti topik mengubah alamat artikel; alamat lama otomatis dialihkan (301).</p>@endif
            <label for="summary">Ringkasan</label>
            <textarea class="clay-input" id="summary" name="summary" minlength="20" maxlength="400" required>{{ old('summary', $article?->summary) }}</textarea>
            <label for="body">Isi</label>
            <div class="adm-sub adm-mdbar" role="toolbar" aria-label="Format isi" data-md-for="body">
                <button class="adm-chip" type="button" data-md="h2">## Subjudul</button>
                <button class="adm-chip" type="button" data-md="bold"><strong>B</strong> Tebal</button>
                <button class="adm-chip" type="button" data-md="list">• Daftar</button>
                <button class="adm-chip" type="button" data-md="keypoints">📌 Poin penting</button>
            </div>
            <p class="adm-muted" style="margin:0">“## ” di awal baris = subjudul, **teks** = tebal, baris “- ” = daftar, “Poin penting” lalu baris “- ” = kotak poin penting. Pisahkan paragraf dengan baris kosong.</p>
            <textarea class="clay-input adm-body-input" id="body" name="body" minlength="200" maxlength="60000" required>{{ old('body', $article?->body) }}</textarea>
            <script>
            (function () {
                var bar = document.querySelector('[data-md-for]'); if (!bar) return;
                var ta = document.getElementById(bar.getAttribute('data-md-for'));
                bar.addEventListener('click', function (e) {
                    var b = e.target.closest('[data-md]'); if (!b || !ta) return;
                    var s = ta.selectionStart, en = ta.selectionEnd, v = ta.value, sel = v.slice(s, en), ins;
                    var lineStart = s === 0 || v[s - 1] === '\n' ? '' : '\n\n';
                    switch (b.getAttribute('data-md')) {
                        case 'bold': ins = '**' + (sel || 'teks tebal') + '**'; break;
                        case 'h2': ins = lineStart + '## ' + (sel || 'Subjudul') + '\n\n'; break;
                        case 'list': ins = lineStart + (sel ? sel.split('\n').map(function (l) { return '- ' + l; }).join('\n') : '- poin') + '\n\n'; break;
                        default: ins = lineStart + 'Poin penting\n- poin pertama\n- poin kedua\n\n';
                    }
                    ta.setRangeText(ins, s, en, 'end'); ta.focus(); ta.dispatchEvent(new Event('input', { bubbles: true }));
                });
            })();
            </script>
            <label class="clay-check"><input type="hidden" name="is_must_know" value="0"><input type="checkbox" name="is_must_know" value="1" @checked(old('is_must_know', $article?->is_must_know))> Berita penting (Must Know): juga dikirim ke pelanggan notifikasi “Berita penting saja”</label>

            <label for="meter_label">Meteran AI (opsional)</label>
            <input class="clay-input" id="meter_label" name="meter_label" maxlength="80" value="{{ old('meter_label', $article?->meter_label) }}" placeholder="Misal: Seberapa parah musibahnya?">
            <label for="meter_value">Nilai (0–100)</label>
            <input class="clay-input" id="meter_value" name="meter_value" type="number" min="0" max="100" inputmode="numeric" value="{{ old('meter_value', $article?->meter_value) }}">
            <label for="meter_min_label">Label kiri (nilai 0)</label>
            <input class="clay-input" id="meter_min_label" name="meter_min_label" maxlength="24" value="{{ old('meter_min_label', $article?->meter_min_label) }}" placeholder="Misal: Ringan">
            <label for="meter_max_label">Label kanan (nilai 100)</label>
            <input class="clay-input" id="meter_max_label" name="meter_max_label" maxlength="24" value="{{ old('meter_max_label', $article?->meter_max_label) }}" placeholder="Misal: Sangat parah">
            <label for="meter_reason">Alasan penilaian (1–2 kalimat)</label>
            <textarea class="clay-input" id="meter_reason" name="meter_reason" rows="3" maxlength="240" placeholder="Berdasarkan isi berita dan sumber, tanpa angka yang tidak ada di artikel.">{{ old('meter_reason', $article?->meter_reason) }}</textarea>
            <label for="meter_tone">Arah warna</label>
            <select class="clay-input" id="meter_tone" name="meter_tone">
                @php($tone = old('meter_tone', $article?->meter_tone) ?: 'neutral')
                <option value="neutral" @selected($tone === 'neutral')>Netral</option>
                <option value="bad_high" @selected($tone === 'bad_high')>Nilai tinggi = lebih berat (merah)</option>
                <option value="good_high" @selected($tone === 'good_high')>Nilai tinggi = lebih positif (hijau)</option>
            </select>
            @error('meter_label')<p class="adm-muted" style="color:#b3261e">{{ $message }}</p>@enderror
            <p class="adm-muted" style="margin:0">Kosongkan semua untuk menghapus. Penilaian ini disimpan di artikel, bukan dihitung ulang saat halaman dibuka.</p>

            @if ($article)
                <label for="poll_question">Pertanyaan diskusi (opsional)</label>
                <input class="clay-input" id="poll_question" name="poll_question" maxlength="160" value="{{ old('poll_question', $article->poll_question) }}" placeholder="Kosong = pertanyaan otomatis sesuai topik">
                <label for="poll_options_text">Pilihan jawaban (2–4, satu per baris)</label>
                <textarea class="clay-input" id="poll_options_text" name="poll_options_text" rows="4" maxlength="400" placeholder="Setuju&#10;Tidak setuju&#10;Belum tahu">{{ old('poll_options_text', implode("\n", (array) $article->poll_options)) }}</textarea>
                @error('poll_question')<p class="adm-muted" style="color:#b3261e">{{ $message }}</p>@enderror
                <label for="social_urls">Kata netizen: link komentar publik (maks. 3, satu per baris)</label>
                <textarea class="clay-input" id="social_urls" name="social_urls" rows="3" maxlength="1500" placeholder="https://x.com/akun/status/123…">{{ old('social_urls', collect(\App\Services\ArticlePoll::socialPosts($article->id))->pluck('url')->implode("\n")) }}</textarea>
                <p class="adm-muted" style="margin:0">Hanya komentar publik dari akun perorangan (bukan media/akun resmi). Bisa dari X, YouTube, Instagram, TikTok, dan platform lain. Teks kutipan dilengkapi lewat API. Kosong = bagian disembunyikan.</p>
            @endif
