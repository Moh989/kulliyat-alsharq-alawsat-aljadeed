(() => {
    'use strict';
    const root = document.querySelector('[data-why-admin]');
    if (!root) return;
    const order = root.querySelector('[data-why-order]');
    const rows = order.querySelector('.why-admin-rows');
    order.addEventListener('click', event => {
        const button = event.target.closest('[data-why-move]');
        if (!button) return;
        const row = button.closest('[data-why-order-row]');
        if (button.dataset.whyMove === 'up' && row.previousElementSibling) rows.insertBefore(row, row.previousElementSibling);
        if (button.dataset.whyMove === 'down' && row.nextElementSibling) rows.insertBefore(row.nextElementSibling, row);
        [...rows.children].forEach((item, i, all) => { item.querySelector('[data-why-move="up"]').disabled = i === 0; item.querySelector('[data-why-move="down"]').disabled = i === all.length - 1; });
        order.querySelector('[data-why-save-order]').disabled = false;
        button.focus();
    });
    root.querySelector('[data-why-delete]')?.addEventListener('submit', event => { if (!confirm('حذف هذه الصورة من سلايدر لماذا كليتنا؟')) event.preventDefault(); });
    const form = root.querySelector('[data-why-slide-form]');
    const preview = root.querySelector('[data-why-preview]');
    const img = preview.querySelector('[data-why-preview-image]');
    const empty = preview.querySelector('[data-why-preview-empty]');
    let lang = 'ar', blob;
    function update() {
        preview.style.setProperty('--why-x', form.elements.focal_x.value + '%');
        preview.style.setProperty('--why-y', form.elements.focal_y.value + '%');
        preview.querySelector('[data-why-preview-caption]').textContent = form.elements['caption_' + lang].value;
        preview.dir = lang === 'en' ? 'ltr' : 'rtl';
        form.querySelectorAll('input[type=range]').forEach(input => input.parentElement.querySelector('output').value = input.value + '%');
    }
    form.addEventListener('input', update);
    root.querySelectorAll('[data-why-preview-lang]').forEach(button => button.addEventListener('click', () => {
        lang = button.dataset.whyPreviewLang;
        root.querySelectorAll('[data-why-preview-lang]').forEach(item => { item.classList.toggle('is-active', item === button); item.setAttribute('aria-pressed', String(item === button)); });
        update();
    }));
    form.elements.image.addEventListener('change', () => {
        const file = form.elements.image.files[0];
        if (!file || !['image/jpeg','image/png','image/webp'].includes(file.type)) return;
        if (blob) URL.revokeObjectURL(blob);
        blob = URL.createObjectURL(file); img.src = blob; img.hidden = false; empty.hidden = true;
    });
    addEventListener('pagehide', () => { if (blob) URL.revokeObjectURL(blob); });
    update();
})();
