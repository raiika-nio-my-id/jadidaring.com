(function () {
    /* Reaction poll (one vote per device, instant bars) + lazy official X embeds ("Kata netizen"). */
    var box = document.querySelector('[data-poll]');
    var VID = 'jd:vid';

    function deviceId() {
        var id = '';
        try { id = localStorage.getItem(VID) || ''; } catch (e) {}
        if (!/^[a-f0-9]{32}$/.test(id)) {
            var a = new Uint8Array(16);
            (window.crypto || window.msCrypto).getRandomValues(a);
            id = Array.prototype.map.call(a, function (b) { return ('0' + b.toString(16)).slice(-2); }).join('');
            try { localStorage.setItem(VID, id); } catch (e) {}
        }
        return id;
    }

    if (box) {
        var url = box.getAttribute('data-url');
        var note = box.querySelector('.news-poll__note');
        var opts = [].slice.call(box.querySelectorAll('.news-poll__opt'));
        var vid = deviceId();
        var busy = false;
        var key = 'jd:poll:' + url;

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
            note.textContent = total + ' suara' + (mine !== null ? ' · pilihanmu ditandai' : '');
        }

        function post(i) {
            return fetch(url + '/vote', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ option: i, v: vid })
            }).then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); });
        }

        opts.forEach(function (b, i) {
            b.addEventListener('click', function () {
                if (busy || box.classList.contains('is-voted')) { return; }
                busy = true;
                /* optimistic: show the bars at once with a +1 on the chosen option, the server answer then replaces it */
                var base = (box._counts || opts.map(function () { return 0; })).slice();
                base[i] += 1;
                b.classList.add('is-pending');
                show(base, i);
                post(i).then(function (res) {
                    if (!res.ok) { throw new Error(res.d && res.d.message ? res.d.message : 'gagal'); }
                    box._counts = res.d.counts;
                    show(res.d.counts, res.d.mine);
                    try { localStorage.setItem(key, String(res.d.mine)); } catch (e) {}
                }).catch(function (err) {
                    box.classList.remove('is-voted');
                    opts.forEach(function (o) { o.classList.remove('is-mine'); o.setAttribute('aria-pressed', 'false'); });
                    note.textContent = (err && err.message && err.message !== 'gagal' && err.message !== 'Failed to fetch') ? err.message : 'Suara belum terkirim. Coba lagi.';
                }).then(function () { b.classList.remove('is-pending'); busy = false; });
            });
        });

        /* The page may come from the 5-minute cache: always ask the server for fresh counts and our own vote. */
        fetch(url + '?v=' + vid, { headers: { 'Accept': 'application/json' } })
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
                c.scrollIntoView({ behavior: 'smooth', block: 'start' });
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
    }

    var net = document.querySelector('[data-netizen]');
    if (net) {
        var loaded = false;
        var load = function () {
            if (loaded) { return; }
            loaded = true;
            var s = document.createElement('script');
            s.src = 'https://platform.twitter.com/widgets.js';
            s.async = true;
            s.charset = 'utf-8';
            net.classList.add('is-loading');
            s.onload = function () {
                if (window.twttr && window.twttr.widgets) {
                    window.twttr.widgets.load(net).then(function () { net.classList.remove('is-loading'); });
                }
            };
            s.onerror = function () { net.classList.remove('is-loading'); };
            document.head.appendChild(s);
        };
        if ('IntersectionObserver' in window) {
            var io = new IntersectionObserver(function (es) {
                if (es.some(function (e) { return e.isIntersecting; })) { io.disconnect(); load(); }
            }, { rootMargin: '300px' });
            io.observe(net);
        } else { load(); }
    }
})();
