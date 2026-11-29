(() => {
    'use strict';
    const studio = document.querySelector('[data-dept-studio]');
    if (!studio) return;

    // Order: drag and drop, or the ↑ ↓ buttons. The save button wakes up once the order changes.
    const list = studio.querySelector('[data-order-list]');
    const save = studio.querySelector('[data-order-save]');
    if (list) {
        const initial = () => [...list.children].map(item => item.dataset.orderId).join(',');
        const start = initial();
        let dragged = null;
        const refresh = () => {
            const items = [...list.children];
            items.forEach((item, index) => {
                item.querySelector('[data-order-up]').disabled = index === 0;
                item.querySelector('[data-order-down]').disabled = index === items.length - 1;
            });
            if (save) save.disabled = initial() === start;
        };
        list.addEventListener('click', event => {
            const button = event.target.closest('[data-order-up],[data-order-down]');
            if (!button) return;
            const item = button.closest('li');
            if (button.matches('[data-order-up]') && item.previousElementSibling) item.previousElementSibling.before(item);
            if (button.matches('[data-order-down]') && item.nextElementSibling) item.nextElementSibling.after(item);
            button.focus();
            refresh();
        });
        list.addEventListener('dragstart', event => {
            dragged = event.target.closest('li');
            if (!dragged) return;
            dragged.classList.add('is-dragging');
            event.dataTransfer.effectAllowed = 'move';
        });
        list.addEventListener('dragover', event => {
            if (!dragged) return;
            event.preventDefault();
            const target = event.target.closest('li');
            if (!target || target === dragged) return;
            const box = target.getBoundingClientRect();
            if (event.clientY < box.top + box.height / 2) target.before(dragged); else target.after(dragged);
        });
        list.addEventListener('dragend', () => { dragged?.classList.remove('is-dragging'); dragged = null; refresh(); });
        refresh();
    }

    // Live preview of the photo, focal point and shade.
    const form = studio.querySelector('[data-dept-form]');
    const preview = studio.querySelector('[data-preview]');
    if (!form || !preview) return;
    const mocks = [...preview.querySelectorAll('[data-mock]')];
    const images = [...preview.querySelectorAll('[data-mock-img]')];
    const ranges = {x: form.querySelector('[data-range=x]'), y: form.querySelector('[data-range=y]'), shade: form.querySelector('[data-range=shade]')};
    const fileInput = form.querySelector('[data-image-input]');
    const remove = form.querySelector('[data-remove-image]');
    const savedSrc = images[0]?.getAttribute('src') || '';
    let blobUrl = '';
    let dirty = false;

    const paint = () => {
        preview.style.setProperty('--x', `${ranges.x.value}%`);
        preview.style.setProperty('--y', `${ranges.y.value}%`);
        preview.style.setProperty('--shade', String(ranges.shade.value / 100));
        form.querySelectorAll('[data-output]').forEach(output => {
            const input = form.elements[output.dataset.output];
            if (input) output.textContent = `${input.value}%`;
        });
    };
    const showImage = src => {
        images.forEach(image => { image.hidden = !src; if (src) image.src = src; });
        mocks.forEach(mock => mock.classList.toggle('has-photo', Boolean(src)));
    };
    Object.values(ranges).forEach(range => range.addEventListener('input', () => { dirty = true; paint(); }));
    fileInput?.addEventListener('change', () => {
        dirty = true;
        if (blobUrl) URL.revokeObjectURL(blobUrl);
        const file = fileInput.files[0];
        blobUrl = file ? URL.createObjectURL(file) : '';
        if (file && remove) remove.checked = false;
        showImage(blobUrl || (remove?.checked ? '' : savedSrc));
    });
    remove?.addEventListener('change', () => {
        dirty = true;
        if (remove.checked && fileInput) { fileInput.value = ''; if (blobUrl) URL.revokeObjectURL(blobUrl); blobUrl = ''; }
        showImage(remove.checked ? '' : savedSrc);
    });

    // A click on the photo makes that point the focal point (it stays in view when the frame crops).
    mocks.forEach(mock => mock.addEventListener('click', event => {
        const image = mock.querySelector('[data-mock-img]');
        if (!mock.classList.contains('has-photo') || !image?.naturalWidth) return;
        const box = mock.getBoundingClientRect();
        const scale = Math.max(box.width / image.naturalWidth, box.height / image.naturalHeight);
        const width = image.naturalWidth * scale;
        const height = image.naturalHeight * scale;
        const offsetX = (box.width - width) * ranges.x.value / 100;
        const offsetY = (box.height - height) * ranges.y.value / 100;
        const clamp = value => Math.round(Math.min(100, Math.max(0, value)));
        ranges.x.value = clamp((event.clientX - box.left - offsetX) / width * 100);
        ranges.y.value = clamp((event.clientY - box.top - offsetY) / height * 100);
        dirty = true;
        paint();
    }));

    form.addEventListener('change', () => { dirty = true; });
    form.addEventListener('submit', () => { dirty = false; });
    window.addEventListener('beforeunload', event => { if (dirty) { event.preventDefault(); event.returnValue = ''; } });
    paint();
})();
