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

    // Why Ghiras: the numbers are balloons that rise once per page load.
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

    // Footer: the grass grows, once per page load.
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
})();
