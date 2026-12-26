// Stacked photos in the hero: the front one flies off and goes to the back.
// Dots and swiping work too; it stops moving while the pointer is over it.
(function () {
    var box = document.querySelector('[data-stack]');
    if (!box) return;
    var cards = Array.prototype.slice.call(box.querySelectorAll('.lp-stack__card'));
    var dotsBox = box.parentElement.querySelector('.lp-stack__dots');
    var total = cards.length;
    var front = 0;
    var timer = null;
    var busy = false;
    var startX = null;
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    var dots = cards.map(function (card, i) {
        var dot = document.createElement('button');
        dot.type = 'button';
        dot.setAttribute('aria-label', String(i + 1));
        dot.addEventListener('click', function () { show(i); });
        dotsBox.appendChild(dot);
        return dot;
    });

    function place() {
        cards.forEach(function (card, i) { card.dataset.pos = (i - front + total) % total; });
        dots.forEach(function (dot, i) { dot.classList.toggle('is-active', i === front); });
    }

    function show(i) {
        if (busy || i === front) return;
        var leaving = cards[front];
        front = i;
        if (reduce) return place();

        busy = true;
        leaving.classList.add('is-out');
        setTimeout(function () {
            leaving.classList.remove('is-out');
            place();
            busy = false;
        }, 500);
    }

    function next() { show((front + 1) % total); }

    function stop() {
        clearInterval(timer);
        timer = null;
    }

    function start() {
        if (!timer && !reduce) timer = setInterval(next, 3500);
    }

    box.addEventListener('pointerdown', function (e) {
        startX = e.clientX;
        box.setPointerCapture(e.pointerId);
    });
    box.addEventListener('pointerup', function (e) {
        // a tap or a swipe both move on
        if (startX !== null) next();
        startX = null;
    });
    box.addEventListener('pointercancel', function () { startX = null; });
    box.addEventListener('mouseenter', stop);
    box.addEventListener('mouseleave', start);
    document.addEventListener('visibilitychange', function () {
        if (document.hidden) stop(); else start();
    });

    place();
    start();
})();
