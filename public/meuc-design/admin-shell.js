(() => {
    'use strict';
    const body = document.body;
    const sidebar = document.getElementById('admin-sidebar');
    if (!body.classList.contains('meuc-admin') || !sidebar) return;
    const mobile = matchMedia('(max-width: 1050px)');
    const toggle = document.querySelector('[data-admin-menu-toggle]');
    const backdrop = document.querySelector('.admin-menu-backdrop');
    const main = document.getElementById('admin-main');
    const header = document.querySelector('.admin-topbar');
    const search = document.getElementById('admin-nav-search');
    let returnFocus = toggle;
    let desktopHidden = false;

    function updateMenu() {
        const open = mobile.matches ? body.classList.contains('is-admin-menu-open') : !desktopHidden;
        body.classList.toggle('is-admin-menu-hidden', !mobile.matches && desktopHidden);
        sidebar.inert = !open;
        toggle.setAttribute('aria-expanded', String(open));
        backdrop.hidden = !(mobile.matches && open);
        main.inert = mobile.matches && open;
        header.inert = mobile.matches && open;
    }
    function setMenu(open, restoreFocus = false) {
        if (mobile.matches) body.classList.toggle('is-admin-menu-open', open);
        else desktopHidden = !open;
        updateMenu();
        if (!open && restoreFocus) returnFocus?.focus();
    }
    toggle.addEventListener('click', () => {
        returnFocus = toggle;
        const open = toggle.getAttribute('aria-expanded') !== 'true';
        setMenu(open);
        if (open && mobile.matches) search.focus({ preventScroll: true });
    });
    document.querySelectorAll('[data-admin-menu-close]').forEach(button => button.addEventListener('click', () => setMenu(false, true)));
    mobile.addEventListener('change', () => {
        body.classList.remove('is-admin-menu-open');
        updateMenu();
        if (sidebar.inert && sidebar.contains(document.activeElement)) toggle.focus();
    });
    function openSearch(trigger) {
        returnFocus = trigger || toggle;
        setMenu(true);
        search.focus({ preventScroll: true });
        search.select();
        search.scrollIntoView({ block: 'nearest' });
    }
    document.querySelector('[data-admin-search-trigger]').addEventListener('click', event => openSearch(event.currentTarget));
    document.addEventListener('keydown', event => {
        if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            openSearch(document.activeElement);
        }
        if (event.key === 'Escape' && mobile.matches && body.classList.contains('is-admin-menu-open')) {
            event.preventDefault();
            setMenu(false, true);
        }
        if (event.key === 'Tab' && mobile.matches && body.classList.contains('is-admin-menu-open')) {
            const targets = Array.from(sidebar.querySelectorAll('a,button,input,summary')).filter(el => !el.disabled && el.getClientRects().length && !el.closest('[hidden]'));
            const first = targets[0], last = targets[targets.length - 1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        }
    });
    const normalize = value => value.normalize('NFKC').replace(/[\u064B-\u065F\u0670\u0640]/g, '').replace(/[أإآٱ]/g, 'ا').replace(/ى/g, 'ي').toLowerCase().trim();
    const groups = Array.from(sidebar.querySelectorAll('[data-admin-nav-group]'));
    const initialOpen = new Map(groups.map(group => [group, group.open]));
    const clear = sidebar.querySelector('[data-admin-search-clear]');
    const empty = sidebar.querySelector('[data-admin-search-empty]');
    function filter() {
        const words = normalize(search.value).split(/\s+/).filter(Boolean);
        let total = 0;
        groups.forEach(group => {
            let visible = 0;
            group.querySelectorAll('[data-admin-nav-item]').forEach(item => {
                const matched = words.every(word => normalize(item.dataset.search).includes(word));
                item.hidden = !matched;
                if (matched) visible++;
            });
            group.hidden = !visible;
            if (words.length) group.open = visible > 0;
            else group.open = initialOpen.get(group);
            total += visible;
        });
        clear.hidden = !search.value;
        empty.hidden = total > 0;
    }
    search.addEventListener('input', filter);
    clear.addEventListener('click', () => { search.value = ''; filter(); search.focus(); });
    search.addEventListener('keydown', event => {
        if (event.key === 'Escape' && search.value) { event.stopPropagation(); search.value = ''; filter(); }
        if (event.key === 'Enter' && search.value.trim()) {
            const first = sidebar.querySelector('[data-admin-nav-item]:not([hidden]) a');
            if (first) { event.preventDefault(); first.click(); }
        }
    });
    // Bring the selected workspace tab into view without moving the page vertically.
    document.querySelectorAll('.meuc-content-tabs a').forEach(link => {
        if (new URL(link.href).pathname !== location.pathname) return;
        link.classList.add('active');
        link.setAttribute('aria-current', 'page');
        const tabs = link.parentElement;
        const offset = link.getBoundingClientRect().left - tabs.getBoundingClientRect().left;
        if (offset < 0 || offset + link.offsetWidth > tabs.clientWidth) tabs.scrollLeft += offset - (tabs.clientWidth - link.offsetWidth) / 2;
    });
    updateMenu();
})();
