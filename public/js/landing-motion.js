/* Landing polish: nav state, section highlight, scroll reveal, card spotlight, hero tilt. */
(function () {
    'use strict';

    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var nav = document.querySelector('.lp-nav');

    // Shadow under the nav once the page has moved
    function onScroll() {
        if (nav) nav.classList.toggle('is-scrolled', window.scrollY > 8);
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    // The nav link of the section on screen is the active one
    var links = Array.prototype.slice.call(document.querySelectorAll('.lp-nav__links a[href^="#"]'));
    var targets = links.map(function (link) {
        return document.querySelector(link.getAttribute('href'));
    });

    function setActive(index) {
        links.forEach(function (link, i) {
            if (link.classList.contains('is-active') !== (i === index)) {
                link.classList.toggle('is-active', i === index);
            }
        });
    }

    function pickSection() {
        var line = window.innerHeight * 0.35;
        var current = 0;

        targets.forEach(function (target, i) {
            if (target && target.getBoundingClientRect().top <= line) current = i;
        });

        // the search form sits inside the hero, so "search" only wins when the user clicked it
        setActive(current);
    }
    window.addEventListener('scroll', pickSection, { passive: true });
    pickSection();

    if (reduce) return;

    // Scroll reveal: titles, cards and the call to action rise one after another
    var items = document.querySelectorAll('.lp-section__title, .lp-card, .lp-cta');
    var groups = new Map();

    items.forEach(function (item) {
        item.classList.add('lp-r');

        var parent = item.parentElement;
        var index = groups.get(parent) || 0;
        groups.set(parent, index + 1);
        item.style.setProperty('--d', Math.min(index, 5) * 80 + 'ms');
    });

    if ('IntersectionObserver' in window) {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-in');
                observer.unobserve(entry.target);
            });
        }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });

        items.forEach(function (item) { observer.observe(item); });
    } else {
        items.forEach(function (item) { item.classList.add('is-in'); });
    }

    // Spotlight on cards follows the pointer
    document.querySelectorAll('.lp-card').forEach(function (card) {
        card.addEventListener('pointermove', function (e) {
            var box = card.getBoundingClientRect();
            card.style.setProperty('--mx', (e.clientX - box.left) + 'px');
            card.style.setProperty('--my', (e.clientY - box.top) + 'px');
        });
    });

    // The hero picture leans slightly toward the pointer (desktop only)
    var art = document.querySelector('.lp-hero__art');
    var fine = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

    if (art && fine) {
        var hero = document.querySelector('.lp-hero');

        hero.addEventListener('pointermove', function (e) {
            var box = art.getBoundingClientRect();
            var x = (e.clientX - (box.left + box.width / 2)) / window.innerWidth;
            var y = (e.clientY - (box.top + box.height / 2)) / window.innerHeight;

            art.style.setProperty('--tilt-y', (x * 10).toFixed(2) + 'deg');
            art.style.setProperty('--tilt-x', (-y * 8).toFixed(2) + 'deg');
        });

        hero.addEventListener('pointerleave', function () {
            art.style.setProperty('--tilt-y', '0deg');
            art.style.setProperty('--tilt-x', '0deg');
        });
    }

    // The two halves of the solutions section come in from the sides and meet.
    // It plays once for each page load, the first time the section is reached.
    var duo = document.querySelector('.lp-edu__grid');

    if (duo && 'IntersectionObserver' in window) {
        duo.classList.add('lp-meet');
        var arrival = new IntersectionObserver(function (entries) {
            if (entries[entries.length - 1].intersectionRatio < 0.3) return;
            duo.classList.add('is-met');
            arrival.disconnect();
        }, { threshold: [0, 0.3] });
        arrival.observe(duo);
    }

    // How it works: a road is drawn from card to card, once per page load.
    var walk = document.querySelector('#how .lp-prog');

    if (walk && 'IntersectionObserver' in window) {
        walk.classList.add('lp-walk');
        var start = new IntersectionObserver(function (entries) {
            if (entries[entries.length - 1].intersectionRatio < 0.35) return;
            walk.classList.add('is-walking');
            start.disconnect();
        }, { threshold: [0, 0.35] });
        start.observe(walk);
    }

    // Why Hadanti: the numbers are balloons that rise once per page load.
    var why = document.querySelector('.lp-why__grid');

    if (why && 'IntersectionObserver' in window) {
        why.classList.add('lp-balloons');
        var release = new IntersectionObserver(function (entries) {
            if (entries[entries.length - 1].intersectionRatio < 0.5) return;
            why.classList.add('is-up');
            release.disconnect();
        }, { threshold: [0, 0.5] });
        release.observe(why);
    }

    // Parent reviews: the cards are hung on the rope once per page load.
    var rope = document.getElementById('reviews');

    if (rope && 'IntersectionObserver' in window) {
        rope.classList.add('lp-rope');
        var hang = new IntersectionObserver(function (entries) {
            if (entries[entries.length - 1].intersectionRatio < 0.3) return;
            rope.classList.add('is-hung');
            hang.disconnect();
        }, { threshold: [0, 0.3] });
        hang.observe(rope);
    }

    // Footer: the grass grows and the bunny pops up, once per page load.
    var footer = document.querySelector('.lp-footer');

    if (footer && 'IntersectionObserver' in window) {
        footer.classList.add('lp-wake');
        var wake = new IntersectionObserver(function (entries) {
            if (entries[entries.length - 1].intersectionRatio < 0.35) return;
            footer.classList.add('is-awake');
            wake.disconnect();
        }, { threshold: [0, 0.35] });
        wake.observe(footer);
    }

    // The animals swim across their section: the "start" ones leftwards, the "end" ones rightwards.
    // Height, speed, waves and waiting time are new on every crossing.
    function between(min, max) {
        return min + Math.random() * (max - min);
    }

    function swim(pal, first) {
        var section = pal.parentElement;
        var width = section.clientWidth;
        var height = section.clientHeight;

        // a hidden section (or an animal hidden on phones) is looked at again later
        if (!width || !pal.offsetWidth) {
            setTimeout(function () { swim(pal, first); }, 1000);
            return;
        }

        var leftwards = pal.classList.contains('lp-pal--start');
        var from = leftwards ? width : -pal.offsetWidth;
        var to = leftwards ? -pal.offsetWidth : width;

        var room = Math.max(height - pal.offsetHeight, 0);
        var startY = between(0, room);
        var endY = between(0, room);
        var amplitude = between(14, 45);
        var waves = between(1.5, 3.5);
        var phase = between(0, Math.PI * 2);
        var frames = [];

        for (var i = 0; i <= 24; i++) {
            var p = i / 24;
            var angle = phase + p * waves * Math.PI * 2;
            var x = from + (to - from) * p;
            var y = startY + (endY - startY) * p + Math.sin(angle) * amplitude;
            y = Math.min(Math.max(y, 0), room);

            frames.push({ transform: 'translate(' + x.toFixed(1) + 'px, ' + y.toFixed(1) + 'px) rotate(' + (Math.cos(angle) * 9).toFixed(1) + 'deg)' });
        }

        var duration = Math.abs(to - from) / between(40, 80) * 1000;
        var animation = pal.animate(frames, { duration: duration, delay: first ? 0 : between(0, 4000), fill: 'both' });

        // on page load they are already somewhere on the way
        if (first) animation.currentTime = between(0.1, 0.8) * duration;

        animation.onfinish = function () {
            animation.cancel();
            swim(pal, false);
        };
    }

    // One more animal in every section: a copy of one from the next section, so it is a different one
    function addExtras() {
        var sections = Array.prototype.slice.call(document.querySelectorAll('main > section'));
        var copies = sections.map(function (section, i) {
            var source = sections[(i + 1) % sections.length].querySelector(':scope > .lp-pal');
            if (!source) return null;

            var copy = source.cloneNode(true);
            copy.classList.remove('lp-pal--start', 'lp-pal--end');
            copy.classList.add(i % 2 ? 'lp-pal--start' : 'lp-pal--end', 'lp-pal--extra');
            return copy;
        });

        // added after all are copied, so a section never copies a copy
        copies.forEach(function (copy, i) {
            if (copy) sections[i].prepend(copy);
        });
    }

    if (Element.prototype.animate) {
        addExtras();
        document.querySelectorAll('main > section > .lp-pal').forEach(function (pal) {
            pal.classList.add('is-swimming');
            swim(pal, true);
        });
    }
})();
