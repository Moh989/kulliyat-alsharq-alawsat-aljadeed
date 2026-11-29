(() => {
    'use strict';
    const form = document.querySelector('[data-important-links-editor]');
    if (!form) return;
    const container = form.querySelector('[data-important-link-rows]');
    const template = form.querySelector('[data-important-link-template]');
    const add = form.querySelector('[data-add-important-link]');
    const rows = () => [...container.querySelectorAll('[data-important-link-row]')];

    function updateRow(row) {
        const custom = row.querySelector('[data-link-field=source]').value === 'custom';
        row.querySelector('[data-custom-link-fields]').hidden = !custom;
        row.querySelector('[data-link-field=url]').required = custom;
        row.querySelector('[data-link-summary]').textContent = row.querySelector('[data-link-field=title_ar]').value || 'رابط جديد';
        row.querySelector('[data-link-icon-preview]').className = 'fas fa-' + row.querySelector('[data-link-field=icon]').value;
    }
    function renumber() {
        const current = rows();
        current.forEach((row, index) => {
            row.querySelectorAll('[data-link-field]').forEach(input => {
                input.name = `items[${index}][${input.dataset.linkField}]`;
                if (input.type === 'hidden' || input.type === 'checkbox') return;
                const label = row.querySelector(`label[for="${input.id}"]`);
                input.id = `link-${index}-${input.dataset.linkField}`;
                if (label) label.htmlFor = input.id;
            });
            row.querySelector('[data-link-number]').textContent = index + 1;
            row.querySelector('[data-move-link=up]').disabled = index === 0;
            row.querySelector('[data-move-link=down]').disabled = index === current.length - 1;
            updateRow(row);
        });
        add.disabled = current.length >= Number(form.dataset.maxItems);
        form.querySelector('[data-important-links-empty]').hidden = current.length !== 0;
    }
    form.addEventListener('click', event => {
        if (event.target.closest('[data-add-important-link]')) {
            const fragment = template.content.cloneNode(true);
            const row = fragment.querySelector('[data-important-link-row]');
            row.querySelector('[data-link-field=id]').value = window.crypto?.randomUUID?.() || `link-${Date.now()}-${Math.random().toString(36).slice(2,10)}`;
            container.append(fragment);renumber();
            row.scrollIntoView({block:'center'});row.querySelector('[data-link-field=title_ar]').focus();
        }
        const row = event.target.closest('[data-important-link-row]');
        if (!row) return;
        const move = event.target.closest('[data-move-link]');
        if (move) {
            if (move.dataset.moveLink === 'up' && row.previousElementSibling) container.insertBefore(row,row.previousElementSibling);
            else if (move.dataset.moveLink === 'down' && row.nextElementSibling) container.insertBefore(row.nextElementSibling,row);
            renumber();move.focus();
        }
        if (event.target.closest('[data-remove-important-link]')) {
            const next = row.nextElementSibling || row.previousElementSibling;
            row.remove();renumber();
            (next?.querySelector('[data-link-field=title_ar]') || add).focus();
        }
    });
    form.addEventListener('input', event => {
        const row = event.target.closest('[data-important-link-row]');
        if (row) updateRow(row);
    });
    form.addEventListener('change', event => {
        const row = event.target.closest('[data-important-link-row]');
        if (!row) return;
        if (event.target.matches('[data-link-field=source]') && event.target.value !== 'custom') {
            const option = event.target.selectedOptions[0];
            for (const lang of ['ar','en']) row.querySelector(`[data-link-field=title_${lang}]`).value = option.dataset[lang === 'ar' ? 'titleAr' : 'titleEn'];
            row.querySelector('[data-link-field=icon]').value = option.dataset.icon;
        }
        updateRow(row);
    });
    form.addEventListener('submit', () => renumber());
    renumber();
})();
