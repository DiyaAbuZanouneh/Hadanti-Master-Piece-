/* Motion helpers for the admin panel. No dependencies.
   - sticky topbar gets a blurred background after scrolling
   - thin loading bar at the top for page changes and API requests
   - numbers in stat cards count up when they are filled in
   - ripple on buttons
   - colors fade when the theme is switched
   Everything is skipped for visitors who prefer reduced motion. */
(function () {
    'use strict';

    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // the layout reads this on the next page so the sidebar does not animate in again
    try { sessionStorage.setItem('m-shell', '1'); } catch (e) {}

    /* ---------- Topbar shadow on scroll ---------- */
    var topbar = document.querySelector('.topbar');
    if (topbar) {
        var onScroll = function () {
            topbar.classList.toggle('is-scrolled', window.scrollY > 8);
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    /* ---------- Tabs: a pill slides to the active tab ---------- */
    document.querySelectorAll('.tabs').forEach(function (tabs) {
        var pill = document.createElement('span');
        pill.className = 'm-tabs__pill';
        pill.setAttribute('aria-hidden', 'true');
        tabs.insertBefore(pill, tabs.firstChild);

        function place(animate) {
            var active = tabs.querySelector('.tab.is-active');
            if (!active) {
                if (tabs.classList.contains('has-pill')) tabs.classList.remove('has-pill');
                return;
            }
            pill.style.transition = animate && !reduce ? '' : 'none';
            pill.style.width = active.offsetWidth + 'px';
            pill.style.height = active.offsetHeight + 'px';
            pill.style.transform = 'translate(' + active.offsetLeft + 'px,' + active.offsetTop + 'px)';
            // adding a class that is already there still counts as a change for the
            // observer below, which would call place() again forever and freeze the page
            if (!tabs.classList.contains('has-pill')) tabs.classList.add('has-pill');
        }

        place(false);
        // fonts and translations change the widths after the first paint
        requestAnimationFrame(function () { place(false); });
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(function () { place(false); });
        }

        new MutationObserver(function () { place(true); })
            .observe(tabs, { attributes: true, attributeFilter: ['class'], childList: true, subtree: true });
        if (window.ResizeObserver) new ResizeObserver(function () { place(false); }).observe(tabs);
        document.addEventListener('langchange', function () { setTimeout(function () { place(false); }, 0); });
    });

    /* ---------- Back to top button ---------- */
    var topBtn = document.createElement('button');
    topBtn.type = 'button';
    topBtn.className = 'm-top';
    topBtn.setAttribute('aria-label', document.documentElement.lang === 'en' ? 'Back to top' : 'العودة للأعلى');
    topBtn.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg>';
    document.body.appendChild(topBtn);

    topBtn.addEventListener('click', function () {
        window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
    });
    window.addEventListener('scroll', function () {
        topBtn.classList.toggle('is-visible', window.scrollY > 500);
    }, { passive: true });

    /* ---------- Quick navigation (Ctrl+K) ---------- */
    var palette = null;
    var paletteItems = [];
    var paletteIndex = 0;
    var lastFocus = null;

    function paletteLabels() {
        var en = document.documentElement.lang === 'en';
        return {
            placeholder: en ? 'Go to a page…' : 'اذهب إلى صفحة…',
            empty: en ? 'No results' : 'لا توجد نتائج',
            theme: en ? 'Switch theme' : 'تبديل الثيم',
            lang: en ? 'Switch language' : 'تبديل اللغة',
            hint: en ? 'Esc to close' : 'Esc للإغلاق'
        };
    }

    function buildPaletteList() {
        var labels = paletteLabels();
        var list = [];
        document.querySelectorAll('.sidebar__link').forEach(function (a) {
            var text = a.textContent.trim();
            if (text) list.push({ label: text, href: a.getAttribute('href') });
        });
        var themeBtn = document.getElementById('themeBtn');
        var langBtn = document.getElementById('langBtn');
        if (themeBtn) list.push({ label: labels.theme, run: function () { themeBtn.click(); } });
        if (langBtn) list.push({ label: labels.lang, run: function () { langBtn.click(); } });
        return list;
    }

    function renderPalette(filter) {
        var ul = palette.querySelector('.m-palette__list');
        var q = (filter || '').trim().toLowerCase();
        paletteItems = buildPaletteList().filter(function (item) {
            return !q || item.label.toLowerCase().indexOf(q) !== -1;
        });
        paletteIndex = 0;
        ul.replaceChildren();

        if (!paletteItems.length) {
            var none = document.createElement('li');
            none.className = 'm-palette__empty';
            none.textContent = paletteLabels().empty;
            ul.appendChild(none);
            return;
        }

        paletteItems.forEach(function (item, i) {
            var li = document.createElement('li');
            li.className = 'm-palette__item' + (i === 0 ? ' is-active' : '');
            li.textContent = item.label;
            li.addEventListener('mousemove', function () { setPaletteIndex(i); });
            li.addEventListener('click', function () { choosePalette(i); });
            ul.appendChild(li);
        });
    }

    function setPaletteIndex(i) {
        var nodes = palette.querySelectorAll('.m-palette__item');
        if (!nodes.length) return;
        paletteIndex = (i + nodes.length) % nodes.length;
        nodes.forEach(function (n, idx) { n.classList.toggle('is-active', idx === paletteIndex); });
        nodes[paletteIndex].scrollIntoView({ block: 'nearest' });
    }

    function choosePalette(i) {
        var item = paletteItems[i];
        if (!item) return;
        closePalette();
        if (item.href) window.location.href = item.href;
        else if (item.run) item.run();
    }

    function openPalette() {
        if (!palette) {
            palette = document.createElement('div');
            palette.className = 'm-palette';
            palette.hidden = true;
            palette.innerHTML =
                '<div class="m-palette__box" role="dialog" aria-modal="true">' +
                '<input class="m-palette__input" type="text" autocomplete="off" spellcheck="false">' +
                '<ul class="m-palette__list"></ul>' +
                '<div class="m-palette__foot"></div></div>';
            document.body.appendChild(palette);

            var input = palette.querySelector('.m-palette__input');
            input.addEventListener('input', function () { renderPalette(input.value); });
            input.addEventListener('keydown', function (e) {
                if (e.key === 'ArrowDown') { e.preventDefault(); setPaletteIndex(paletteIndex + 1); }
                else if (e.key === 'ArrowUp') { e.preventDefault(); setPaletteIndex(paletteIndex - 1); }
                else if (e.key === 'Enter') { e.preventDefault(); choosePalette(paletteIndex); }
            });
            palette.addEventListener('mousedown', function (e) {
                if (e.target === palette) closePalette();
            });
        }

        var labels = paletteLabels();
        var field = palette.querySelector('.m-palette__input');
        field.placeholder = labels.placeholder;
        field.value = '';
        palette.querySelector('.m-palette__foot').textContent = labels.hint;
        renderPalette('');

        lastFocus = document.activeElement;
        palette.hidden = false;
        field.focus();
    }

    function closePalette() {
        if (!palette || palette.hidden) return;
        palette.hidden = true;
        if (lastFocus && lastFocus.focus) lastFocus.focus();
    }

    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            if (palette && !palette.hidden) closePalette();
            else openPalette();
        } else if (e.key === 'Escape') {
            closePalette();
        } else if (e.key === '/' && !e.ctrlKey && !e.metaKey && !e.altKey) {
            // "/" jumps to the page's search box, unless the person is already typing somewhere
            var target = e.target;
            var typing = target && (/^(INPUT|TEXTAREA|SELECT)$/.test(target.tagName) || target.isContentEditable);
            var search = document.querySelector('.toolbar--search .toolbar__search');
            if (!typing && search && (!palette || palette.hidden)) {
                e.preventDefault();
                search.focus();
            }
        }
    });

    if (reduce) return;

    /* ---------- Loading bar ---------- */
    var bar = document.createElement('div');
    bar.className = 'm-loadbar';
    bar.setAttribute('aria-hidden', 'true');
    document.body.appendChild(bar);

    var pending = 0;
    var hideTimer = null;

    function barStart() {
        clearTimeout(hideTimer);
        bar.classList.remove('is-done');
        // restart the animation
        bar.classList.remove('is-running');
        void bar.offsetWidth;
        bar.classList.add('is-running');
    }

    function barDone() {
        bar.classList.remove('is-running');
        bar.classList.add('is-done');
        hideTimer = setTimeout(function () {
            bar.classList.remove('is-done');
        }, 800);
    }

    // background polling must not flash the bar
    var QUIET = /unread-count/;

    if (window.fetch) {
        var nativeFetch = window.fetch;
        window.fetch = function (input) {
            var url = typeof input === 'string' ? input : (input && input.url) || '';
            if (QUIET.test(url)) return nativeFetch.apply(this, arguments);

            if (pending++ === 0) barStart();
            var finish = function () {
                if (--pending <= 0) {
                    pending = 0;
                    barDone();
                }
            };
            var request = nativeFetch.apply(this, arguments);
            request.then(finish, finish);
            return request;
        };
    }

    document.addEventListener('click', function (e) {
        var link = e.target.closest && e.target.closest('a[href^="/"]');
        if (!link || link.target === '_blank' || e.ctrlKey || e.metaKey || e.shiftKey) return;
        barStart();
    });

    window.addEventListener('pageshow', function () {
        pending = 0;
        barDone();
    });

    /* ---------- Count-up numbers ---------- */
    var NUMBER = /^(\D*?)(\d[\d,]*(?:\.\d+)?)(\D*)$/;

    function animateNumber(el) {
        var text = el.textContent.trim();
        var m = NUMBER.exec(text);
        if (!m) return;

        var target = parseFloat(m[2].replace(/,/g, ''));
        if (!isFinite(target) || target === 0) return;

        var decimals = (m[2].split('.')[1] || '').length;
        var grouped = m[2].indexOf(',') !== -1;
        var duration = Math.min(1400, 600 + String(Math.floor(target)).length * 120);
        var start = null;

        el._counting = true;
        el.dataset.mFinal = text;

        function format(n) {
            var out = n.toFixed(decimals);
            if (grouped) {
                var parts = out.split('.');
                parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                out = parts.join('.');
            }
            return m[1] + out + m[3];
        }

        function step(now) {
            if (start === null) start = now;
            var t = Math.min((now - start) / duration, 1);
            var eased = 1 - Math.pow(1 - t, 4);
            el.textContent = format(target * eased);
            if (t < 1) {
                requestAnimationFrame(step);
            } else {
                el.textContent = text;
                el._counting = false;
            }
        }

        requestAnimationFrame(step);
    }

    function scan() {
        var items = document.querySelectorAll('.stat__value, .chart-total');
        for (var i = 0; i < items.length; i++) {
            var el = items[i];
            if (el._counting) continue;
            if (el.textContent.trim() === el.dataset.mFinal) continue;
            animateNumber(el);
        }
    }

    var scheduled = false;
    new MutationObserver(function () {
        if (scheduled) return;
        scheduled = true;
        requestAnimationFrame(function () {
            scheduled = false;
            scan();
        });
    }).observe(document.body, { childList: true, characterData: true, subtree: true });

    scan();

    /* ---------- Button ripple ---------- */
    document.addEventListener('pointerdown', function (e) {
        var btn = e.target.closest && e.target.closest('.btn');
        if (!btn || btn.disabled) return;

        var rect = btn.getBoundingClientRect();
        var size = Math.max(rect.width, rect.height);
        var dot = document.createElement('span');
        dot.className = 'm-ripple';
        dot.style.width = dot.style.height = size + 'px';
        dot.style.left = (e.clientX - rect.left - size / 2) + 'px';
        dot.style.top = (e.clientY - rect.top - size / 2) + 'px';
        btn.appendChild(dot);
        setTimeout(function () { dot.remove(); }, 650);
    });

    /* ---------- Reveal sections that start below the fold ---------- */
    var content = document.querySelector('.content');
    if (content && 'IntersectionObserver' in window) {
        var targets = content.querySelectorAll(':scope > .card, :scope > .stats-grid, .dash-grid > *');
        var fold = window.innerHeight;
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                var node = entry.target;
                io.unobserve(node);
                node.classList.add('m-seen');
                node.classList.remove('m-hidden');
                setTimeout(function () { node.classList.remove('m-reveal-ready'); }, 800);
            });
        }, { threshold: 0.12 });

        targets.forEach(function (node) {
            if (node.getBoundingClientRect().top < fold) return;
            node.classList.add('m-reveal-ready', 'm-hidden');
            io.observe(node);
        });
    }

    /* ---------- Smooth theme switch ---------- */
    var themeBtn = document.getElementById('themeBtn');
    if (themeBtn) {
        themeBtn.addEventListener('click', function () {
            var root = document.documentElement;
            root.classList.add('m-theme-anim');
            setTimeout(function () { root.classList.remove('m-theme-anim'); }, 500);
        });
    }

    /* ---------- Topbar icon feedback: replay the swap animation on click ---------- */
    ['themeBtn', 'langBtn'].forEach(function (id) {
        var btn = document.getElementById(id);
        if (!btn) return;
        btn.addEventListener('click', function () {
            btn.classList.remove('is-switching');
            void btn.offsetWidth;
            btn.classList.add('is-switching');
            setTimeout(function () { btn.classList.remove('is-switching'); }, 700);
        });
    });
})();
