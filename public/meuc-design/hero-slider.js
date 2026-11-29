(() => {
    'use strict';
    // Cuneiform inscription (images/cuneiform-glyphs.webp): [x, width, word] per sign, in line-height units.
    const GLYPHS = [[0.0061,1.0549,0],[1.1341,0.3811,0],[1.5854,1.3384,0],[3.1037,1.1921,0],[4.9512,1.3415,1],[6.3933,1.936,1],[8.3841,1.4909,1],[10.497,1.3354,2],[12.0,1.1921,2],[13.2713,0.6159,2],[14.0366,1.0854,2],[15.7073,1.372,3],[17.2622,1.5671,3],[18.9207,0.2896,3],[19.2348,0.9634,3],[20.2652,1.9055,3],[22.3171,0.5854,3]];
    const random = (min, max) => (min + Math.random() * (max - min)).toFixed(3);
    class HeroSlider {
        constructor(hero) {
            this.hero = hero;
            hero.classList.add('is-ready');
            this.slides = [...hero.querySelectorAll('[data-slide]')];
            this.settings = JSON.parse(hero.dataset.heroSettings);
            this.english = document.documentElement.lang === 'en';
            this.reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
            this.fine = window.matchMedia('(hover: hover) and (pointer: fine) and (min-width: 768px)');
            this.current = 0; this.elapsed = 0; this.timer = null; this.started = 0;
            this.paused = !this.settings.autoplay || this.reduced.matches;
            this.reasons = new Set(document.hidden ? ['hidden'] : []);
            this.progress = hero.querySelector('.meuc-hero-progress > span');
            this.count = hero.querySelector('[data-slide-count]');
            this.pause = hero.querySelector('[data-slide-pause]');
            this.dots = [...hero.querySelectorAll('[data-slide-to]')];
            this.pointer = {x: 0, y: 0, tx: 0, ty: 0, lightX: 50, lightY: 50, targetLightX: 50, targetLightY: 50};
            this.frame = null;
            hero.querySelector('[data-slide-prev]').addEventListener('click', () => this.show(this.current - 1, true));
            hero.querySelector('[data-slide-next]').addEventListener('click', () => this.show(this.current + 1, true));
            this.dots.forEach((dot, index) => dot.addEventListener('click', () => this.show(index, true)));
            this.pause.addEventListener('click', () => { this.paused = !this.paused; this.syncPauseButton(); this.schedule(); });
            hero.addEventListener('pointerenter', () => { if (this.settings.pause_on_hover) this.block('hover', true); });
            hero.addEventListener('pointerleave', () => { this.block('hover', false); this.resetPointer(); });
            hero.addEventListener('pointermove', event => this.movePointer(event), {passive: true});
            hero.addEventListener('focusin', () => this.block('focus', true));
            hero.addEventListener('focusout', () => requestAnimationFrame(() => this.block('focus', hero.contains(document.activeElement))));
            hero.addEventListener('keydown', event => {
                if (!['ArrowLeft','ArrowRight','Home','End'].includes(event.key) || event.target.matches('input,textarea,select')) return;
                event.preventDefault();
                let target = event.key === 'Home' ? 0 : event.key === 'End' ? this.slides.length - 1 : this.current + ((event.key === 'ArrowRight') === this.english ? 1 : -1);
                this.show(target, true);
            });
            let touch;
            hero.addEventListener('pointerdown', event => { if (event.pointerType === 'touch') touch = {x: event.clientX, y: event.clientY}; }, {passive: true});
            hero.addEventListener('pointerup', event => {
                if (!touch || event.pointerType !== 'touch') return;
                const dx = event.clientX - touch.x, dy = event.clientY - touch.y; touch = null;
                if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy) * 1.3) this.show(this.current + ((dx < 0) === this.english ? 1 : -1), true);
            }, {passive: true});
            hero.addEventListener('pointercancel', () => { touch = null; });
            document.addEventListener('visibilitychange', () => { this.block('hidden', document.hidden); if (document.hidden) this.resetPointer(); });
            if ('IntersectionObserver' in window) new IntersectionObserver(entries => { this.block('outside', !entries[0].isIntersecting); if (!entries[0].isIntersecting) this.resetPointer(); }, {threshold: 0.08}).observe(hero);
            this.reduced.addEventListener('change', () => { if (this.reduced.matches) this.paused = true; this.syncPauseButton(); this.resetPointer(); this.schedule(); });
            this.fine.addEventListener('change', () => this.resetPointer());
            this.buildGlyphs();
            this.applySettings(this.settings);
            this.reveal(this.slides[this.current]);
            let resizeFrame = 0;
            new ResizeObserver(() => {
                cancelAnimationFrame(resizeFrame);
                resizeFrame = requestAnimationFrame(() => this.fitSlides());
            }).observe(hero);
            document.fonts?.ready.then(() => this.fitSlides());
            this.syncPauseButton(); this.preloadNext(); this.schedule();
        }
        stopClock() {
            clearTimeout(this.timer); this.timer = null;
            if (this.started) this.elapsed += performance.now() - this.started;
            this.started = 0;
            this.animation?.pause();
            this.segment?.pause();
        }
        schedule() {
            this.stopClock();
            const duration = this.settings.interval * 1000;
            if (this.slides.length < 2 || this.paused || this.reasons.size) return;
            const remaining = Math.max(0, duration - this.elapsed);
            this.started = performance.now();
            if (!this.animation) this.animation = this.progress.animate([{transform:'scaleX(0)'},{transform:'scaleX(1)'}], {duration,fill:'forwards',easing:'linear'});
            this.animation.currentTime = this.elapsed; this.animation.play();
            // The current pagination segment fills with the same clock (it pauses and resumes with the slider).
            const fill = this.dots[this.current]?.querySelector('span');
            if (fill && !this.segment) this.segment = fill.animate([{backgroundSize:'0% 100%'},{backgroundSize:'100% 100%'}], {duration,fill:'forwards',easing:'linear'});
            if (this.segment) { this.segment.currentTime = this.elapsed; this.segment.play(); }
            this.timer = setTimeout(() => this.show(this.current + 1), remaining);
        }
        block(reason, blocked) { if (blocked) this.reasons.add(reason); else this.reasons.delete(reason); this.schedule(); }
        show(index, manual = false) {
            const next = (index + this.slides.length) % this.slides.length;
            if (next === this.current) return;
            this.stopClock(); this.elapsed = 0; this.animation?.cancel(); this.animation = null; this.segment?.cancel(); this.segment = null;
            this.slides[this.current].classList.add('is-leaving');
            this.hero.dataset.direction = index < this.current ? 'prev' : 'next';
            this.current = next;
            this.slides.forEach((slide, i) => {
                slide.classList.remove('is-revealed');
                slide.classList.toggle('is-current', i === next);
                slide.inert = i !== next; slide.setAttribute('aria-hidden', String(i !== next));
                if (i === next) slide.classList.remove('is-leaving');
            });
            this.count.textContent = `${String(next + 1).padStart(2,'0')} / ${String(this.slides.length).padStart(2,'0')}`;
            this.dots.forEach((dot, i) => dot.setAttribute('aria-current', String(i === next)));
            if (manual) this.hero.querySelector('[data-slide-announcement]').textContent = this.slides[next].querySelector('[data-slide-title]').textContent;
            this.reveal(this.slides[next]);
            this.preloadNext(); this.schedule();
        }
        // The dynamic effect masks the incoming photo while it is revealed; once the transition has run,
        // mark it revealed so the mask is dropped entirely (no hairline seams at rest).
        reveal(slide) {
            clearTimeout(this.revealTimer);
            if (!slide) return;
            this.revealTimer = setTimeout(() => slide.classList.add('is-revealed'), (Number(this.settings.transition_ms) || 1200) + 120);
        }
        preloadNext() {
            const image = this.slides[(this.current + 1) % this.slides.length].querySelector('img');
            if (image) image.loading = 'eager';
        }
        syncPauseButton() {
            this.pause.setAttribute('aria-pressed', String(this.paused));
            this.pause.setAttribute('aria-label', this.english ? (this.paused ? 'Resume slideshow' : 'Pause slideshow') : (this.paused ? 'تشغيل العرض التلقائي' : 'إيقاف العرض التلقائي'));
            this.pause.querySelector('[data-play-icon]').toggleAttribute('hidden', !this.paused);
            this.pause.querySelector('[data-pause-icon]').toggleAttribute('hidden', this.paused);
        }
        applySettings(settings) {
            this.settings = {...this.settings, ...settings};
            this.hero.dataset.effect = this.settings.effect;
            this.hero.classList.toggle('has-ken-burns', !!this.settings.ken_burns);
            this.hero.style.setProperty('--hero-transition', `${this.settings.transition_ms}ms`);
            this.hero.style.setProperty('--hero-height', `${this.settings.height}px`);
            this.hero.style.setProperty('--hero-mobile-height', `${this.settings.mobile_height}px`);
            this.hero.style.setProperty('--hero-interval', `${this.settings.interval}s`);
            if (!this.settings.mouse_effect) this.resetPointer();
            this.hero.classList.toggle('has-glyphs', this.settings.glyphs !== false);
            this.hero.style.setProperty('--meuc-glyph-amp', this.settings.mouse_effect ? (Math.max(0, this.settings.mouse_strength) / 30).toFixed(3) : '0');
            this.fitSlides();
        }
        buildGlyphs() {
            // One decorative layer per slide, between the photograph and the text panel. Each sign gets its own
            // scatter (for the gradual formation) and its own direction, depth and turn for the pointer.
            const secondRow = GLYPHS.find(([, , word]) => word === 2)[0];
            this.slides.forEach(slide => {
                if (slide.querySelector('.meuc-hero-glyphs')) return;
                const layer = document.createElement('div');
                layer.className = 'meuc-hero-glyphs'; layer.setAttribute('aria-hidden', 'true');
                GLYPHS.forEach(([x, width, word], index) => {
                    const glyph = document.createElement('i');
                    const row = word >= 2 ? 1 : 0;
                    glyph.style.cssText = `--x:${x};--w:${width};--i:${index};--x2:${row ? (x - secondRow).toFixed(4) : x};--row:${row};`
                        + `--sx:${random(-1.1, 1.1)};--sy:${random(-.9, .9)};--sr:${random(-28, 28)};`
                        + `--gx:${random(-.6, .6)};--gy:${random(-.55, .55)};--gr:${random(-16, 16)};--gz:${random(.85, 1.15)}`;
                    layer.append(glyph);
                });
                (slide.querySelector('.meuc-slide-shade') || slide.querySelector('.meuc-slide-media'))?.after(layer);
            });
            // Let the scattered state paint first, so the opening slide also forms gradually.
            requestAnimationFrame(() => requestAnimationFrame(() => this.hero.querySelectorAll('.meuc-hero-glyphs').forEach(layer => layer.classList.add('is-ready'))));
        }
        fitSlides() {
            const mobile = window.matchMedia('(max-width:767px)').matches;
            const stageHeight = this.hero.querySelector('.meuc-slides').clientHeight;
            const top = mobile ? 42 : 64, bottom = mobile ? 150 : 190;
            const available = Math.max(220, stageHeight - top - bottom);
            this.slides.forEach(slide => {
                const copy = slide.querySelector('.meuc-hero-copy'), title = slide.querySelector('[data-slide-title]');
                copy.classList.remove('is-compact'); title.style.fontSize = '';
                copy.style.removeProperty('inset-block-start');
                if (copy.offsetHeight > available) {
                    copy.classList.add('is-compact');
                    let size = parseFloat(getComputedStyle(title).fontSize);
                    while (copy.offsetHeight > available && size > 24) { size -= 1; title.style.fontSize = `${size}px`; }
                }
                if (slide.dataset.vertical === 'center') {
                    const height = copy.offsetHeight;
                    const start = Math.max(top, Math.min(stageHeight * .45 - height / 2, stageHeight - bottom - height));
                    copy.style.setProperty('inset-block-start', `${start + height / 2}px`);
                }
            });
        }
        movePointer(event) {
            if (!this.settings.mouse_effect || !this.fine.matches || this.reduced.matches || event.pointerType === 'touch') return;
            const rect = this.hero.getBoundingClientRect(), x = (event.clientX - rect.left) / rect.width, y = (event.clientY - rect.top) / rect.height;
            const strength = this.settings.mouse_strength;
            Object.assign(this.pointer, {tx:(x-.5)*strength,ty:(y-.5)*strength,targetLightX:x*100,targetLightY:y*100});
            this.hero.classList.add('has-pointer');
            this.animatePointer();
        }
        animatePointer() {
            if (this.frame) return;
            const step = () => {
                const p = this.pointer;
                p.x += (p.tx-p.x)*.085; p.y += (p.ty-p.y)*.085;
                p.lightX += (p.targetLightX-p.lightX)*.12; p.lightY += (p.targetLightY-p.lightY)*.12;
                this.hero.style.setProperty('--parallax-x', `${p.x.toFixed(3)}px`);
                this.hero.style.setProperty('--parallax-y', `${p.y.toFixed(3)}px`);
                this.hero.style.setProperty('--pointer-x', `${p.lightX.toFixed(2)}%`);
                this.hero.style.setProperty('--pointer-y', `${p.lightY.toFixed(2)}%`);
                // Normalised pointer (-1…1) and a tilt angle scaled by the studio's mouse strength (0–30 → 0–6°).
                const nx = (p.lightX - 50) / 50, ny = (p.lightY - 50) / 50;
                this.hero.style.setProperty('--pointer-nx', nx.toFixed(4));
                this.hero.style.setProperty('--pointer-ny', ny.toFixed(4));
                this.hero.style.setProperty('--pointer-tilt', `${(Math.min(1, Math.hypot(nx, ny)) * (this.settings.mouse_strength || 0) / 5).toFixed(3)}deg`);
                if (Math.abs(p.tx-p.x)+Math.abs(p.ty-p.y)+Math.abs(p.targetLightX-p.lightX)+Math.abs(p.targetLightY-p.lightY)>.06) this.frame=requestAnimationFrame(step);
                else this.frame=null;
            };
            this.frame = requestAnimationFrame(step);
        }
        resetPointer() {
            this.hero.classList.remove('has-pointer');
            this.pointer.tx=0; this.pointer.ty=0; this.pointer.targetLightX=50; this.pointer.targetLightY=50;
            if (this.reduced.matches || !this.fine.matches) {
                cancelAnimationFrame(this.frame); this.frame=null; this.pointer.x=0; this.pointer.y=0; this.pointer.lightX=50; this.pointer.lightY=50;
                this.hero.style.setProperty('--parallax-x','0px');this.hero.style.setProperty('--parallax-y','0px');
                ['--pointer-nx','--pointer-ny'].forEach(name => this.hero.style.setProperty(name,'0'));
                this.hero.style.setProperty('--pointer-tilt','0deg');
            } else this.animatePointer();
        }
    }
    document.querySelectorAll('[data-hero-settings]').forEach(hero => { hero.meucSlider = new HeroSlider(hero); });
})();
