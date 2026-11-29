(() => {
    'use strict';
    const cards = [...document.querySelectorAll('[data-faculty-card]')];
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    if (!cards.length || motion.matches || !('IntersectionObserver' in window)) return;

    // A single quiet fade; card positions and portraits remain stable.
    const observer = new IntersectionObserver(entries => {
        entries.forEach(({target, isIntersecting}) => {
            if (!isIntersecting) return;
            target.classList.remove('is-reveal-pending');
            observer.unobserve(target);
        });
    }, {threshold: 0.08});
    cards.forEach(card => {
        card.classList.add('is-reveal-pending');
        observer.observe(card);
    });
    motion.addEventListener('change', () => {
        if (!motion.matches) return;
        observer.disconnect();
        cards.forEach(card => card.classList.remove('is-reveal-pending'));
    });
})();
