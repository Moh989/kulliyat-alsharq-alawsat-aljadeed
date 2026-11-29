(() => {
    'use strict';
    const root = document.querySelector('[data-why-slider]');
    if (!root) return;
    const slides = [...root.querySelectorAll('[data-why-slide]')];
    if (slides.length < 2) return;
    const controls = [...root.querySelectorAll('[data-why-controls]')];
    controls.forEach(el => el.hidden = false);
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const dots = [...root.querySelectorAll('[data-why-go]')];
    const count = root.querySelector('[data-why-current]');
    const pause = root.querySelector('[data-why-pause]');
    const status = root.querySelector('[data-why-status]');
    const delay = Math.max(4, Math.min(20, Number(root.dataset.interval) || 7)) * 1000;
    let current = 0, timer, visible = false, hovered = false, focused = false, stopped = false, generation = 0;
    const clear = () => { clearTimeout(timer); timer = undefined; };
    function schedule() {
        clear();
        if (root.dataset.autoplay !== 'true' || reduced.matches || !visible || hovered || focused || stopped || document.hidden) return;
        timer = setTimeout(() => show(current + 1), delay);
    }
    async function show(next, manual = false) {
        clear();
        const target = (next + slides.length) % slides.length;
        const token = ++generation;
        const img = slides[target].querySelector('img');
        if (!img.complete) { img.loading = 'eager'; try { await img.decode(); } catch (_) {} }
        if (token !== generation) return;
        current = target;
        slides.forEach((slide, i) => { slide.classList.toggle('is-current', i === current); slide.setAttribute('aria-hidden', String(i !== current)); });
        dots.forEach((dot, i) => dot.setAttribute('aria-current', String(i === current)));
        count.textContent = String(current + 1).padStart(2, '0');
        status.setAttribute('aria-live', manual ? 'polite' : 'off');
        status.textContent = slides[current].getAttribute('aria-label') + ' — ' + (slides[current].querySelector('figcaption')?.textContent || img.alt);
        root.dataset.current = String(current);
        schedule();
    }
    root.querySelector('[data-why-prev]').addEventListener('click', () => show(current - 1, true));
    root.querySelector('[data-why-next]').addEventListener('click', () => show(current + 1, true));
    dots.forEach((dot, i) => dot.addEventListener('click', () => show(i, true)));
    function syncPause() {
        if (!pause) return;
        pause.hidden = reduced.matches;
        pause.setAttribute('aria-pressed', String(stopped));
        pause.setAttribute('aria-label', stopped ? pause.dataset.labelPlay : pause.dataset.labelPause);
        pause.querySelector('i').className = 'fas ' + (stopped ? 'fa-play' : 'fa-pause');
    }
    pause?.addEventListener('click', () => { stopped = !stopped; syncPause(); schedule(); });
    root.addEventListener('pointerenter', event => { if (event.pointerType !== 'touch') { hovered = true; clear(); } });
    root.addEventListener('pointerleave', () => { hovered = false; schedule(); });
    root.addEventListener('focusin', () => { focused = true; clear(); });
    root.addEventListener('focusout', event => { focused = root.contains(event.relatedTarget); schedule(); });
    root.addEventListener('keydown', event => {
        const rtl = document.documentElement.dir === 'rtl';
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') { event.preventDefault(); show(current + ((event.key === 'ArrowLeft') === rtl ? 1 : -1), true); }
        if (event.key === 'Home' || event.key === 'End') { event.preventDefault(); show(event.key === 'Home' ? 0 : slides.length - 1, true); }
    });
    let pointer;
    const stage = root.querySelector('.meuc-why-stage');
    stage.addEventListener('pointerdown', event => { if (event.isPrimary) pointer = { x: event.clientX, y: event.clientY }; });
    stage.addEventListener('pointercancel', () => pointer = null);
    stage.addEventListener('pointerup', event => {
        if (!pointer) return;
        const x = event.clientX - pointer.x, y = event.clientY - pointer.y;
        pointer = null;
        if (Math.abs(x) < 45 || Math.abs(x) < Math.abs(y) * 1.4) return;
        const rtl = document.documentElement.dir === 'rtl';
        show(current + ((x < 0) !== rtl ? 1 : -1), true);
    });
    if ('IntersectionObserver' in window) new IntersectionObserver(entries => { visible = entries[0].isIntersecting; schedule(); }, { threshold: .25 }).observe(root);
    else visible = true;
    document.addEventListener('visibilitychange', schedule);
    reduced.addEventListener('change', () => { syncPause(); schedule(); });
    root.dataset.current = '0';
    syncPause(); schedule();
})();
