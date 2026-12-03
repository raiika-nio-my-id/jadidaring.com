(function () {
    /* Reaction poll: one vote per device, can be moved to another option. "Tulis komentar" focuses the box in the same card. */
    var box = document.querySelector('[data-poll]');
    if (!box) { return; }
    var VID = 'jd:vid';
    var id = '';
    try { id = localStorage.getItem(VID) || ''; } catch (e) {}
    if (!/^[a-f0-9]{32}$/.test(id)) {
        var bytes = new Uint8Array(16);
        (window.crypto || window.msCrypto).getRandomValues(bytes);
        id = Array.prototype.map.call(bytes, function (b) { return ('0' + b.toString(16)).slice(-2); }).join('');
        try { localStorage.setItem(VID, id); } catch (e) {}
    }

    var url = box.getAttribute('data-url');
    var note = box.querySelector('.news-poll__note');
    var opts = [].slice.call(box.querySelectorAll('.news-poll__opt'));
    var busy = false;
    var key = 'jd:poll:' + url;

    function currentMine() {
        var mine = null;
        opts.forEach(function (o, j) { if (o.classList.contains('is-mine')) mine = j; });
        return mine;
    }

    function show(counts, mine) {
        var total = counts.reduce(function (s, n) { return s + n; }, 0);
        box.classList.add('is-voted');
        opts.forEach(function (b, i) {
            var pct = total ? Math.round(counts[i] * 100 / total) : 0;
            b.querySelector('.news-poll__bar').style.width = pct + '%';
            b.querySelector('.news-poll__pct').textContent = pct + '%';
            b.classList.toggle('is-mine', i === mine);
            b.setAttribute('aria-pressed', i === mine ? 'true' : 'false');
        });
        note.textContent = total + ' suara' + (mine !== null ? ' · tap pilihan lain untuk ganti' : '');
    }

    function post(i) {
        return fetch(url + '/vote', {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ option: i, v: id })
        }).then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); });
    }

    opts.forEach(function (b, i) {
        b.addEventListener('click', function () {
            if (busy) { return; }
            var prev = currentMine();
            if (prev === i) { return; }
            busy = true;
            var base = (box._counts || opts.map(function () { return 0; })).slice();
            if (prev !== null && base[prev] > 0) { base[prev] -= 1; }
            base[i] += 1;
            b.classList.add('is-pending');
            show(base, i);
            post(i).then(function (res) {
                if (!res.ok) { throw new Error(res.d && res.d.message ? res.d.message : 'gagal'); }
                box._counts = res.d.counts;
                show(res.d.counts, res.d.mine);
                try { localStorage.setItem(key, String(res.d.mine)); } catch (e) {}
            }).catch(function (err) {
                if (prev === null) {
                    box.classList.remove('is-voted');
                    opts.forEach(function (o) {
                        o.classList.remove('is-mine');
                        o.setAttribute('aria-pressed', 'false');
                        o.querySelector('.news-poll__bar').style.width = '0';
                        o.querySelector('.news-poll__pct').textContent = '';
                    });
                    note.textContent = (err && err.message && err.message !== 'gagal' && err.message !== 'Failed to fetch') ? err.message : 'Suara belum terkirim. Coba lagi.';
                } else {
                    show(box._counts || base, prev);
                    note.textContent = (err && err.message && err.message !== 'gagal' && err.message !== 'Failed to fetch') ? err.message : 'Suara belum terganti. Coba lagi.';
                }
            }).then(function () { b.classList.remove('is-pending'); busy = false; });
        });
    });

    fetch(url + '?v=' + id, { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (d) {
            if (!d || d.options.length !== opts.length) { return; }
            box._counts = d.counts;
            if (d.mine !== null) { show(d.counts, d.mine); }
        }).catch(function () {});

    var write = box.querySelector('[data-poll-write]');
    if (write) {
        write.addEventListener('click', function () {
            var c = document.getElementById('komentar');
            if (!c) { return; }
            var sub = c.querySelector('.news-comments__sub') || c;
            sub.scrollIntoView({ behavior: 'smooth', block: 'start' });
            var tries = 0;
            (function focusIt() {
                var ta = c.querySelector('textarea');
                var form = c.querySelector('.news-comments__form');
                var target = ta && form && !form.hidden ? ta : (!ta && tries > 2 ? c.querySelector('a[href="/masuk"]') : null);
                if (target) { target.focus({ preventScroll: true }); return; }
                if (++tries < 20) { setTimeout(focusIt, 150); }
            })();
        });
    }
})();
