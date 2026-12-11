// Endless sideways slider for the hero photo. Pauses when the tab is hidden
// or the visitor prefers reduced motion.
(function () {
    var box = document.querySelector('[data-slider]');
    if (!box) return;
    var track = box.querySelector('.lp-slider__track');
    var slides = Array.prototype.slice.call(track.children);
    if (slides.length < 2) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    // A copy of the first slide at the end makes the loop seamless
    track.appendChild(slides[0].cloneNode(true));
    var total = slides.length;
    var index = 0;
    var timer = null;

    function sign() {
        return document.documentElement.dir === 'rtl' ? 1 : -1;
    }

    function go(i, animate) {
        track.style.transition = animate ? 'transform 0.9s cubic-bezier(0.22, 1, 0.36, 1)' : 'none';
        track.style.transform = 'translateX(' + (sign() * i * 100) + '%)';
    }

    function next() {
        index += 1;
        go(index, true);
        if (index === total) {
            // After sliding onto the copy, jump back to the real first slide
            setTimeout(function () {
                index = 0;
                go(0, false);
            }, 950);
        }
    }

    function start() {
        if (!timer) timer = setInterval(next, 4000);
    }

    function stop() {
        clearInterval(timer);
        timer = null;
    }

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) stop(); else start();
    });
    document.addEventListener('langchange', function () { go(index, false); });

    go(0, false);
    start();
})();
