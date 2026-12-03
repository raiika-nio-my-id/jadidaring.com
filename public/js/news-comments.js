(function () {
    var box = document.getElementById('komentar');
    if (!box) { return; }
    var list = box.querySelector('.news-comments__list');
    var form = box.querySelector('.news-comments__form');
    var url = box.getAttribute('data-url');
    var loaded = false;

    function sourceLine(source) {
        var line = document.createElement('p');
        line.className = 'news-comment__source';
        line.appendChild(document.createTextNode('dari ' + (source.label || source.platform || 'X') + ' · '));
        var a = document.createElement('a');
        a.href = source.url;
        a.rel = 'nofollow noopener noreferrer';
        a.target = '_blank';
        a.appendChild(document.createTextNode('lihat asli '));
        var arrow = document.createElement('span');
        arrow.setAttribute('aria-hidden', 'true');
        arrow.textContent = '↗';
        a.appendChild(arrow);
        line.appendChild(a);
        return line;
    }

    function render(c) {
        var item = document.createElement('div');
        item.className = 'news-comment';
        var who = document.createElement('strong');
        who.textContent = c.user;
        if (c.source && c.source.url) {
            item.className = 'news-comment news-comment--sourced';
            if (c.source.platform) { item.setAttribute('data-platform', c.source.platform); }
            item.appendChild(who);
            item.appendChild(sourceLine(c.source));
            if (c.body) {
                var text = document.createElement('p');
                text.textContent = c.body;
                item.appendChild(text);
            }
            return item;
        }
        item.setAttribute('data-mod-item', '');
        var body = document.createElement('p');
        body.textContent = c.body;
        var modBase = box.getAttribute('data-mod-base');
        if (modBase && c.id && window.JdMod) {
            var head = document.createElement('div');
            head.className = 'news-comment__head';
            head.appendChild(who);
            head.appendChild(window.JdMod.menu({ what: 'komentar', hideUrl: modBase + c.id + '/toggle', deleteUrl: modBase + c.id }));
            item.appendChild(head);
        } else {
            item.appendChild(who);
        }
        item.appendChild(body);
        return item;
    }

    function paint(comments) {
        list.textContent = '';
        if (!comments.length) {
            var p = document.createElement('p');
            p.className = 'news-comments__hint';
            p.textContent = 'Belum ada komentar.';
            list.appendChild(p);
            return;
        }
        comments.forEach(function (c) { list.appendChild(render(c)); });
    }

    function load() {
        if (loaded) { return; }
        loaded = true;
        fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) { paint(d.comments || []); })
            .catch(function () { list.textContent = 'Komentar gagal dimuat.'; loaded = false; });
    }

    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            if (entries.some(function (e) { return e.isIntersecting; })) { io.disconnect(); load(); }
        }, { rootMargin: '200px' });
        io.observe(box);
    } else {
        load();
    }

    if (form) {
        var ta = form.querySelector('#c-body') || form.body;
        function openComposer() { form.classList.add('is-open'); }
        function closeComposer() {
            if (ta && !ta.value.trim() && !form.contains(document.activeElement)) {
                form.classList.remove('is-open');
            }
        }
        if (ta) {
            ta.addEventListener('focus', openComposer);
            form.addEventListener('focusout', function () { setTimeout(closeComposer, 0); });
        }
        box.__openComposer = function () {
            openComposer();
            if (ta) { ta.focus({ preventScroll: true }); }
        };
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var msg = form.querySelector('.news-comments__msg');
            var token = document.querySelector('meta[name="csrf-token"]');
            msg.textContent = '';
            fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token ? token.content : '' },
                body: JSON.stringify({ body: form.body.value })
            }).then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
              .then(function (res) {
                  if (!res.ok) { msg.textContent = res.d.message || 'Gagal mengirim komentar.'; return; }
                  var first = list.querySelector('.news-comments__hint');
                  if (first) { first.remove(); }
                  list.insertBefore(render(res.d.comment), list.firstChild);
                  if (window.jdTrack) { window.jdTrack('comment_post', { content_type: 'article' }); }
                  form.body.value = '';
                  form.classList.remove('is-open');
                  if (ta) { ta.blur(); }
              }).catch(function () { msg.textContent = 'Gagal mengirim komentar.'; });
        });
    }
})();
