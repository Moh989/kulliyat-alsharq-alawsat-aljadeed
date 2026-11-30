(() => {
    'use strict';
    const english = document.documentElement.lang === 'en';
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const header = document.querySelector('.meuc-header');
    const toggle = document.getElementById('menu-toggle');
    const nav = document.getElementById('meuc-navigation');
    const backdrop = document.getElementById('menu-backdrop');
    const main = document.getElementById('main-content');
    const footer = document.getElementById('footer');
    const mobile = window.matchMedia('(max-width: 1279px)');
    const updateHeaderHeight = () => document.documentElement.style.setProperty('--header-bottom', `${Math.max(0, header.getBoundingClientRect().bottom)}px`);
    updateHeaderHeight();
    if ('ResizeObserver' in window) new ResizeObserver(updateHeaderHeight).observe(header);

    // Compact header after the visitor starts scrolling (with hysteresis to avoid flicker).
    const toTop = document.getElementById('meuc-to-top');
    let ticking = false;
    function onScroll() {
        ticking = false;
        const y = window.scrollY;
        if (y > 140) header.classList.add('is-scrolled');
        else if (y < 40) header.classList.remove('is-scrolled');
        if (toTop) toTop.classList.toggle('is-visible', y > 700);
    }
    window.addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(onScroll); } }, {passive: true});
    onScroll();
    toTop?.addEventListener('click', () => {
        window.scrollTo({top: 0, behavior: reducedMotion.matches ? 'auto' : 'smooth'});
        main.focus({preventScroll: true});
    });

    function closeGroups() { nav.querySelectorAll('details[open]').forEach(group => group.open = false); }
    function setMenu(open, returnFocus = true) {
        toggle.setAttribute('aria-expanded', String(open));
        nav.classList.toggle('is-open', open);
        backdrop.hidden = !open;
        document.body.style.overflow = open ? 'hidden' : '';
        main.inert = open;
        footer.inert = open;
        if (open) { setSearch(false, false); updateHeaderHeight(); nav.querySelector('a, summary')?.focus(); }
        else { closeGroups(); if (returnFocus) toggle.focus(); }
    }
    toggle.addEventListener('click', () => setMenu(toggle.getAttribute('aria-expanded') !== 'true'));
    backdrop.addEventListener('click', () => setMenu(false));
    mobile.addEventListener('change', () => setMenu(false, false));
    nav.addEventListener('click', event => { if (mobile.matches && event.target.closest('a')) setMenu(false, false); });
    nav.querySelectorAll('.meuc-nav-group').forEach(group => group.addEventListener('toggle', () => {
        if (!group.open) return;
        nav.querySelectorAll('.meuc-nav-group').forEach(other => { if (other !== group) other.open = false; });
    }));

    // Desktop mouse users: top-level menus also open on hover. Click, keyboard, Escape and touch keep
    // the original <details> behaviour. A click on a hover-opened menu pins it open instead of closing it.
    const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');
    nav.querySelectorAll('.meuc-nav-group').forEach(group => {
        const item = group.parentElement, summary = group.querySelector(':scope > summary');
        let closeTimer = 0, openedByHover = false;
        const hoverable = event => event.pointerType === 'mouse' && finePointer.matches && !mobile.matches;
        item.addEventListener('pointerenter', event => {
            if (!hoverable(event)) return;
            clearTimeout(closeTimer);
            if (!group.open) { openedByHover = true; group.open = true; }
        });
        item.addEventListener('pointerleave', event => {
            if (!hoverable(event) || !openedByHover) return;
            if (item.contains(document.activeElement) && document.activeElement.matches('input')) return;
            closeTimer = setTimeout(() => { openedByHover = false; group.open = false; }, 180);
        });
        summary?.addEventListener('click', event => {
            if (openedByHover && group.open) { event.preventDefault(); openedByHover = false; clearTimeout(closeTimer); }
        });
        group.addEventListener('toggle', () => { if (!group.open) { openedByHover = false; clearTimeout(closeTimer); } });
    });
    document.addEventListener('click', event => { if (!nav.contains(event.target) && !toggle.contains(event.target) && !mobile.matches) closeGroups(); });
    const searchToggle = document.getElementById('search-toggle');
    const search = document.getElementById('meuc-search');
    function setSearch(open, focus = true) {
        search.hidden = !open;
        searchToggle.setAttribute('aria-expanded', String(open));
        if (focus) (open ? document.getElementById('site-search') : searchToggle).focus();
    }
    searchToggle.addEventListener('click', () => { if (nav.classList.contains('is-open')) setMenu(false, false); setSearch(search.hidden); });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            if (nav.classList.contains('is-open')) setMenu(false);
            else if (!search.hidden) setSearch(false);
            else { const focusedGroup = document.activeElement.closest('details'); closeGroups(); focusedGroup?.querySelector('summary')?.focus(); }
        }
        if (event.key !== 'Tab' || !nav.classList.contains('is-open')) return;
        const focusable = [...header.querySelectorAll('a,button,input:not([type=hidden]),summary')].filter(element => element.getClientRects().length && !element.disabled);
        const first = focusable[0], last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    });

    // Hero playback and pointer effects are owned by hero-slider.js.

    // Category links also filter on the server when JavaScript is unavailable.
    document.querySelectorAll('[data-top-students]').forEach(section => {
        let year = section.dataset.selectedYear;
        let department = section.dataset.selectedDepartment;
        const filters = [...section.querySelectorAll('[data-student-filter]')];
        const cards = [...section.querySelectorAll('[data-student-card]')];
        const count = section.querySelector('[data-student-count]');
        const empty = section.querySelector('[data-student-empty]');
        const track = section.querySelector('[data-student-track]');
        const navigation = section.querySelector('[data-student-navigation]');
        const previous = section.querySelector('[data-student-prev]');
        const next = section.querySelector('[data-student-next]');
        const rtl = document.documentElement.dir === 'rtl';
        let navigationFrame = 0, filterAnimation;
        function revealSelectedFilters() {
            filters.filter(link => link.getAttribute('aria-current') === 'true').forEach(link => {
                const bounds = link.parentElement.getBoundingClientRect();
                const selected = link.getBoundingClientRect();
                const delta = selected.left < bounds.left ? selected.left - bounds.left : selected.right > bounds.right ? selected.right - bounds.right : 0;
                if (delta) link.parentElement.scrollBy({left:delta,behavior:'instant'});
            });
        }
        function updateNavigation() {
            const shown = cards.filter(card => !card.hidden);
            const overflow = shown.length > 0 && track.scrollWidth > track.clientWidth + 3;
            navigation.hidden = !overflow;
            if (!shown.length) return;
            const bounds = track.getBoundingClientRect();
            const first = shown[0].getBoundingClientRect();
            const last = shown[shown.length - 1].getBoundingClientRect();
            previous.disabled = !overflow || (rtl ? first.right <= bounds.right + 3 : first.left >= bounds.left - 3);
            next.disabled = !overflow || (rtl ? last.left >= bounds.left - 3 : last.right <= bounds.right + 3);
        }
        function scheduleNavigation() {
            cancelAnimationFrame(navigationFrame);
            navigationFrame = requestAnimationFrame(updateNavigation);
        }
        function moveStudents(direction) {
            const shown = cards.filter(card => !card.hidden);
            if (!shown.length) return;
            const step = shown[0].getBoundingClientRect().width + parseFloat(getComputedStyle(track).columnGap || '0');
            track.scrollBy({left: direction * step * (rtl ? -1 : 1), behavior: reducedMotion.matches ? 'instant' : 'smooth'});
            scheduleNavigation();
        }
        previous.addEventListener('click', () => moveStudents(-1));
        next.addEventListener('click', () => moveStudents(1));
        track.addEventListener('scroll', scheduleNavigation, {passive:true});
        new ResizeObserver(scheduleNavigation).observe(track);
        scheduleNavigation();
        requestAnimationFrame(revealSelectedFilters);
        function filterStudents() {
            let visible = 0;
            cards.forEach(card => {
                const matches = (year === 'all' || card.dataset.year === year)
                    && (department === 'all' || card.dataset.department === department);
                card.hidden = !matches;
                if (matches) visible++;
            });
            count.textContent = String(visible);
            empty.hidden = visible > 0;
            track.hidden = visible === 0;
            const url = new URL(window.location.href);
            url.searchParams.set('student_year', year);
            url.searchParams.set('student_department', department);
            url.hash = 'top-students';
            window.history.replaceState(null, '', url);
            filters.forEach(link => {
                const isYear = link.dataset.studentFilter === 'year';
                const value = link.dataset.filterValue;
                link.setAttribute('aria-current', String(value === (isYear ? year : department)));
                const destination = new URL(url);
                destination.searchParams.set(isYear ? 'student_year' : 'student_department', value);
                link.href = destination.href;
            });
            section.dataset.selectedYear = year;
            section.dataset.selectedDepartment = department;
            track.scrollLeft = 0;
            updateNavigation();
            requestAnimationFrame(revealSelectedFilters);
            if (!reducedMotion.matches && track.animate) {
                filterAnimation?.cancel();
                filterAnimation = track.animate([{opacity:.55},{opacity:1}],{duration:180,easing:'ease-out'});
            }
        }
        section.addEventListener('click', event => {
            const link = event.target.closest('[data-student-filter],[data-student-reset]');
            if (!link || !section.contains(link) || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button > 0) return;
            event.preventDefault();
            if (link.hasAttribute('data-student-reset')) { year = 'all'; department = 'all'; }
            else if (link.dataset.studentFilter === 'year') year = link.dataset.filterValue;
            else department = link.dataset.filterValue;
            filterStudents();
        });
    });

    // Count-up for the numeric home counters once they come into view. Values come from the template.
    const counters = [...document.querySelectorAll('.meuc-counter strong')].filter(el => /^\d+$/.test(el.textContent.trim()));
    if (counters.length && 'IntersectionObserver' in window && !reducedMotion.matches) {
        const countObserver = new IntersectionObserver(entries => entries.forEach(entry => {
            if (!entry.isIntersecting) return;
            countObserver.unobserve(entry.target);
            const el = entry.target, target = parseInt(el.textContent.trim(), 10), start = performance.now(), duration = 1600;
            el.style.minWidth = `${el.offsetWidth}px`;
            const step = now => {
                const t = Math.min(1, (now - start) / duration), eased = 1 - Math.pow(1 - t, 3);
                el.textContent = String(Math.round(target * eased));
                if (t < 1) requestAnimationFrame(step); else el.textContent = String(target);
            };
            requestAnimationFrame(step);
        }), {threshold: .6});
        counters.forEach(el => countObserver.observe(el));
    }

    // Gentle reveal of content blocks below the fold. Content stays visible without JavaScript.
    const revealSelector = [
        '.meuc-section-heading', '.meuc-department-card', '.meuc-dx-body', '.meuc-news-card', '.meuc-about-copy', '.meuc-campus-photo',
        '.meuc-ranking-card', '.meuc-resource', '.meuc-person', '.meuc-video-card', '.meuc-video-stage',
        '.meuc-admission-band > .meuc-container', '.meuc-counter', '.meuc-album-card', '.meuc-info-card',
        '.meuc-stat-card', '.meuc-faq', '.meuc-student-card', '.meuc-sitemap-tree > .sm-node', '.meuc-poll', '.meuc-photo-figure',
        '.meuc-dept-guide'
    ].join(',');
    if ('IntersectionObserver' in window && !reducedMotion.matches) {
        const items = [...document.querySelectorAll(revealSelector)].filter(el => el.getBoundingClientRect().top > window.innerHeight * .92);
        if (items.length) {
            items.forEach(el => {
                el.setAttribute('data-reveal', '');
                const siblings = [...el.parentElement.children].filter(child => child.matches(revealSelector));
                const index = Math.max(0, siblings.indexOf(el));
                el.style.setProperty('--reveal-delay', `${Math.min(index % 4, 3) * 90}ms`);
            });
            document.documentElement.classList.add('meuc-reveal');
            const revealObserver = new IntersectionObserver(entries => entries.forEach(entry => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                revealObserver.unobserve(entry.target);
            }), {rootMargin: '0px 0px -8% 0px', threshold: .08});
            items.forEach(el => revealObserver.observe(el));
            // Printing or jumping to an anchor should never leave content hidden.
            window.addEventListener('beforeprint', () => items.forEach(el => el.classList.add('is-visible')));
        }
    }

    // Department explorer (home). Wide screens: a vertical tablist that switches one large panel on
    // hover, click or arrow keys. Narrower screens: the panels are a swipeable row with prev/next and progress.
    document.querySelectorAll('[data-dx]').forEach(root => {
        const tabs = [...root.querySelectorAll('[data-dx-tab]')];
        const panels = [...root.querySelectorAll('[data-dx-panel]')];
        const rail = root.querySelector('.meuc-dx-rail');
        const track = root.querySelector('[data-dx-track]');
        const nav = root.querySelector('.meuc-dx-nav');
        const bar = root.querySelector('[data-dx-bar]');
        const counter = root.querySelector('[data-dx-current]');
        const prev = root.querySelector('[data-dx-prev]');
        const next = root.querySelector('[data-dx-next]');
        if (!tabs.length || tabs.length !== panels.length) return;
        const wide = window.matchMedia('(min-width: 992px)');
        const pad = n => String(n).padStart(2, '0');
        let current = 0;
        let hoverTimer;
        root.style.setProperty('--dx-count', panels.length);

        const paint = () => {
            const explorer = root.classList.contains('is-explorer');
            tabs.forEach((tab, i) => {
                tab.setAttribute('aria-selected', String(i === current));
                tab.tabIndex = i === current ? 0 : -1;
            });
            panels.forEach((panel, i) => {
                panel.classList.toggle('is-active', i === current);
                if (explorer) {
                    panel.setAttribute('role', 'tabpanel');
                    panel.setAttribute('aria-labelledby', tabs[i].id);
                    panel.toggleAttribute('inert', i !== current);
                    panel.setAttribute('aria-hidden', String(i !== current));
                } else {
                    panel.removeAttribute('role');
                    panel.setAttribute('aria-labelledby', panel.querySelector('h3').id);
                    panel.removeAttribute('inert');
                    panel.removeAttribute('aria-hidden');
                }
            });
            root.style.setProperty('--dx-index', current);
            if (counter) counter.textContent = pad(current + 1);
            if (prev) prev.disabled = current === 0;
            if (next) next.disabled = current === panels.length - 1;
        };
        const select = (index, focusTab) => {
            current = Math.max(0, Math.min(panels.length - 1, index));
            paint();
            if (focusTab) tabs[current].focus();
        };
        const setMode = () => {
            const explorer = wide.matches;
            root.classList.toggle('is-explorer', explorer);
            rail.hidden = !explorer;
            nav.hidden = explorer;
            paint();
        };

        tabs.forEach((tab, i) => {
            tab.addEventListener('click', () => select(i));
            tab.addEventListener('mouseenter', () => { clearTimeout(hoverTimer); hoverTimer = setTimeout(() => select(i), 90); });
            tab.addEventListener('mouseleave', () => clearTimeout(hoverTimer));
            tab.addEventListener('keydown', event => {
                const keys = {ArrowDown: i + 1, ArrowUp: i - 1, Home: 0, End: tabs.length - 1};
                if (!(event.key in keys)) return;
                event.preventDefault();
                const target = keys[event.key];
                select(target < 0 ? tabs.length - 1 : target % tabs.length, true);
            });
        });

        // Swipe row: follow the card in view; the arrows move one card at a time.
        const show = index => panels[index]?.scrollIntoView({behavior: reducedMotion.matches ? 'auto' : 'smooth', block: 'nearest', inline: 'start'});
        prev?.addEventListener('click', () => show(current - 1));
        next?.addEventListener('click', () => show(current + 1));
        // Visibility of every card, so the most visible one wins (the first on a tie).
        const ratios = new Map();
        const syncFromScroll = () => {
            if (root.classList.contains('is-explorer')) return;
            let best = -1;
            let bestRatio = 0;
            panels.forEach((panel, i) => { const ratio = ratios.get(panel) || 0; if (ratio > bestRatio + .02) { best = i; bestRatio = ratio; } });
            if (best >= 0 && best !== current) select(best);
        };
        if ('IntersectionObserver' in window) {
            const seen = new IntersectionObserver(entries => {
                entries.forEach(entry => ratios.set(entry.target, entry.isIntersecting ? entry.intersectionRatio : 0));
                syncFromScroll();
            }, {root: track, threshold: [0, .25, .5, .75, .9, 1]});
            panels.forEach(panel => seen.observe(panel));
        }

        setMode();
        wide.addEventListener('change', () => { setMode(); syncFromScroll(); });
    });

    // Preserve the existing AJAX newsletter endpoint and surface server validation accessibly.
    document.querySelectorAll('.form_subscribe_ajax').forEach(form => form.addEventListener('submit', async event => {
        event.preventDefault();
        const button = form.querySelector('[type=submit]'), feedback = form.querySelector('[role=status]');
        button.disabled = true;
        feedback.textContent = english ? 'Submitting…' : 'جارٍ الإرسال…';
        try {
            const response = await fetch(form.action, {method: 'POST', body: new FormData(form), headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}});
            const result = await response.json();
            if (!response.ok) throw new Error('Request failed');
            feedback.textContent = result.code === 1 ? result.success_message : Object.values(result.error_message || {}).flat().join(' ');
            if (result.code === 1) form.reset();
        } catch { feedback.textContent = english ? 'Could not submit. Please try again.' : 'تعذّر الإرسال، حاول مرة ثانية.'; }
        finally { button.disabled = false; }
    }));

    // Existing galleries and interior pages keep their local plugins and original links.
    if (window.jQuery) {
        const $ = window.jQuery;
        if ($.fn.magnificPopup) { $('.video-button').magnificPopup({type: 'iframe'}); $('.magnific').magnificPopup({type: 'image', gallery: {enabled: true}}); $('[data-fancybox]').magnificPopup({type: 'image', gallery: {enabled: true}}); }
        if ($.fn.select2) $('.select2').select2();
        if ($.fn.owlCarousel) $('.owl-carousel').each(function () { $(this).owlCarousel({rtl: !english, loop: false, margin: 24, dots: true, nav: false, responsive: {0: {items: 1}, 768: {items: 2}, 1200: {items: 3}}}); });
    }
})();
