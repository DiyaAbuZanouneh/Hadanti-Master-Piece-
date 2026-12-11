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
})();
