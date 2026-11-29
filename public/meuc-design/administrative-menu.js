(() => {
    'use strict';
    const group = document.querySelector('[data-department-menu]');
    if (!group) return;
    const input = group.querySelector('[data-department-search]');
    const clear = group.querySelector('[data-department-search-clear]');
    const counter = group.querySelector('[data-department-search-count]');
    const empty = group.querySelector('[data-department-empty]');
    const roots = [...group.querySelectorAll('.meuc-admin-tree > [data-nav-department]')];
    const branches = [...group.querySelectorAll('.meuc-department-branch')];
    const english = document.documentElement.lang === 'en';
    let savedState = null;
    const normal = text => text.toLowerCase().normalize('NFKD').replace(/[\u064B-\u065F\u0670\u0640\u0300-\u036f]/g, '').replace(/[أإآٱ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه').trim();
    group.querySelector('[data-department-search-box]').hidden = false;
    group.querySelectorAll('a[aria-current="page"]').forEach(link => {
        let ancestor = link.closest('.meuc-department-branch');
        while (ancestor) { ancestor.open = true; ancestor = ancestor.parentElement.closest('.meuc-department-branch'); }
    });
    function filter() {
        const words = normal(input.value).split(/\s+/).filter(Boolean);
        if (words.length && !savedState) savedState = new Map(branches.map(branch => [branch, branch.open]));
        let matches = 0;
        function visit(node, includeChildren = false) {
            const ownMatch = words.every(word => normal(node.dataset.departmentTitle).includes(word));
            if (words.length && ownMatch) matches++;
            const branch = node.querySelector(':scope > .meuc-department-branch');
            const children = [...node.querySelectorAll(':scope > details > .meuc-department-children > ul > [data-nav-department]')];
            const childMatches = children.map(child => visit(child, includeChildren || ownMatch));
            const visible = includeChildren || ownMatch || childMatches.some(Boolean);
            node.hidden = !visible;
            if (words.length && branch && visible) branch.open = true;
            return visible;
        }
        roots.forEach(node => visit(node));
        if (!words.length && savedState) { savedState.forEach((open, branch) => { branch.open = open; }); savedState = null; }
        clear.hidden = !input.value;
        empty.hidden = !words.length || matches > 0;
        counter.textContent = words.length ? (english ? 'Results: ' : 'النتائج: ') + matches : '';
    }
    input.addEventListener('input', filter);
    clear.addEventListener('click', () => { input.value = ''; filter(); input.focus(); });
    group.addEventListener('toggle', () => { if (!group.open && input.value) { input.value = ''; filter(); } });
    group.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        if (input.value) { input.value = ''; filter(); input.focus(); event.stopPropagation(); return; }
        const branch = event.target.closest('.meuc-department-branch[open]');
        if (branch) { branch.open = false; branch.querySelector('summary').focus(); event.stopPropagation(); }
    });
})();
