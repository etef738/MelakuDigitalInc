/* Blog effects: reveal on scroll, 3D tilt on cards, pause the hero cube when off screen. */
(function () {
    'use strict';
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.documentElement.classList.add('js');

    // Reveal blocks as they scroll into view.
    var items = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window && !reduce) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
            });
        }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
        items.forEach(function (el) { io.observe(el); });
    } else {
        items.forEach(function (el) { el.classList.add('in'); });
    }

    // Pause the spinning cube and orbs while the hero is off screen (saves battery).
    var hero = document.querySelector('.g-hero');
    if (hero && 'IntersectionObserver' in window) {
        new IntersectionObserver(function (entries) {
            hero.classList.toggle('paused', !entries[0].isIntersecting);
        }).observe(hero);
    }

    // Pause looping animations (diagram flows, card borders, sound waves) while off screen.
    var loopers = document.querySelectorAll('.g-diagram, .x-card');
    if ('IntersectionObserver' in window) {
        var lo = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) { e.target.classList.toggle('offscreen', !e.isIntersecting); });
        });
        loopers.forEach(function (el) { el.classList.add('offscreen'); lo.observe(el); });
    }

    // 3D tilt that follows the pointer (mouse and pen only, not touch).
    if (reduce || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) { return; }
    document.querySelectorAll('.tilt').forEach(function (card) {
        card.addEventListener('pointermove', function (e) {
            var r = card.getBoundingClientRect();
            var x = (e.clientX - r.left) / r.width - 0.5;
            var y = (e.clientY - r.top) / r.height - 0.5;
            card.style.setProperty('--rx', (-y * 10).toFixed(2) + 'deg');
            card.style.setProperty('--ry', (x * 12).toFixed(2) + 'deg');
            card.style.setProperty('--mx', ((x + 0.5) * 100).toFixed(1) + '%');
            card.style.setProperty('--my', ((y + 0.5) * 100).toFixed(1) + '%');
        });
        card.addEventListener('pointerleave', function () {
            card.style.setProperty('--rx', '0deg');
            card.style.setProperty('--ry', '0deg');
        });
    });
})();
