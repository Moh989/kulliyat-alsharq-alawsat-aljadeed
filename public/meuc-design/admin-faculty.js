(() => {
    'use strict';
    const form = document.querySelector('[data-faculty-editor]');
    if (!form) return;
    const tabs = [...form.querySelectorAll('[data-faculty-tab]')];
    const panels = [...form.querySelectorAll('[data-faculty-panel]')];
    const nav = form.querySelector('.meuc-faculty-admin-tabs');
    nav.setAttribute('role', 'tablist');
    const activate = (id, focus = false) => {
        if (!panels.some(panel => panel.id === id)) id = panels[0].id;
        panels.forEach(panel => panel.hidden = panel.id !== id);
        tabs.forEach(tab => {
            const active = tab.dataset.facultyTab === id;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', String(active));
            tab.tabIndex = active ? 0 : -1;
            if (active && focus) tab.focus();
        });
    };
    tabs.forEach((tab, index) => {
        const id = tab.dataset.facultyTab;
        tab.id = `tab-${id}`;
        tab.setAttribute('role', 'tab');
        tab.setAttribute('aria-controls', id);
        const panel = document.getElementById(id);
        panel.setAttribute('role', 'tabpanel');
        panel.setAttribute('aria-labelledby', tab.id);
        tab.addEventListener('click', event => {
            event.preventDefault(); activate(id);
            history.replaceState(null, '', `#${id}`);
        });
        tab.addEventListener('keydown', event => {
            const forward = document.documentElement.dir === 'rtl' ? 'ArrowLeft' : 'ArrowRight';
            const backward = forward === 'ArrowLeft' ? 'ArrowRight' : 'ArrowLeft';
            let next;
            if (event.key === forward) next = (index + 1) % tabs.length;
            if (event.key === backward) next = (index + tabs.length - 1) % tabs.length;
            if (event.key === 'Home') next = 0;
            if (event.key === 'End') next = tabs.length - 1;
            if (next !== undefined) { event.preventDefault(); activate(tabs[next].dataset.facultyTab, true); }
        });
    });
    activate(location.hash.slice(1));
    let showingInvalid = false;
    form.addEventListener('invalid', event => {
        if (showingInvalid) return;
        const panel = event.target.closest('[data-faculty-panel]');
        if (!panel) return;
        showingInvalid = true; activate(panel.id);
        queueMicrotask(() => event.target.focus());
        setTimeout(() => showingInvalid = false, 0);
    }, true);

    form.querySelectorAll('[data-faculty-collection]').forEach(collection => {
        const group = collection.dataset.facultyCollection;
        const list = collection.querySelector('[data-faculty-rows]');
        const add = collection.querySelector('[data-faculty-add]');
        const limit = group === 'research' ? 50 : 20;
        const reindex = () => {
            const rows = [...list.children];
            collection.querySelector('[data-faculty-empty]').hidden = rows.length > 0;
            add.disabled = rows.length >= limit;
            rows.forEach((row, index) => {
                row.querySelectorAll('[data-field]').forEach(field => {
                    field.name = `${group}[${index}][${field.dataset.field}]`;
                    if (field.id) {
                        const label = row.querySelector(`label[for="${CSS.escape(field.id)}"]`);
                        field.id = `faculty-${group}-${index}-${field.dataset.field}`;
                        if (label) label.htmlFor = field.id;
                    }
                });
                const label = row.querySelector('[data-row-label]');
                label.dataset.label ??= label.textContent;
                label.textContent = `${label.dataset.label} ${index + 1}`;
                row.querySelector('[data-row-up]').disabled = index === 0;
                row.querySelector('[data-row-down]').disabled = index === rows.length - 1;
            });
        };
        add.addEventListener('click', () => {
            if (list.children.length >= limit) return;
            const fragment = collection.querySelector('template').content.cloneNode(true);
            const row = fragment.firstElementChild;
            list.append(fragment); reindex();
            row.querySelector('input:not([type=hidden]),select,textarea')?.focus();
        });
        list.addEventListener('click', event => {
            const button = event.target.closest('button');
            const row = button?.closest('[data-faculty-row]');
            if (!row) return;
            if (button.hasAttribute('data-row-remove')) row.remove();
            if (button.hasAttribute('data-row-up') && row.previousElementSibling) list.insertBefore(row, row.previousElementSibling);
            if (button.hasAttribute('data-row-down') && row.nextElementSibling) list.insertBefore(row.nextElementSibling, row);
            reindex();
        });
        reindex();
    });
    const fields = JSON.parse(form.dataset.errorFields || '[]');
    let firstInvalid;
    fields.forEach(key => {
        const parts = key.split('.');
        const name = parts.shift() + parts.map(part => `[${part}]`).join('');
        const input = form.querySelector(`[name="${CSS.escape(name)}"]`);
        if (input) { input.classList.add('is-invalid'); firstInvalid ??= input; }
    });
    if (firstInvalid) {
        const panel = firstInvalid.closest('[data-faculty-panel]');
        if (panel) activate(panel.id);
    }
})();
