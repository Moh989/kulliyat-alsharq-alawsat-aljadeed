(() => {
    'use strict';
    const studio = document.querySelector('[data-slider-studio]');
    if (!studio) return;
    const slideForm = document.getElementById('studio-slide-form');
    // An action is optional; either translated label requires a destination.
    const buttonGroups = [...slideForm.querySelectorAll('[data-slide-button]')];
    function validateButtons() {
        buttonGroups.forEach(group => {
            const name = group.dataset.slideButton;
            const url = slideForm.elements.namedItem(`${name}_url`);
            const hasLabel = ['ar','en'].some(lang => slideForm.elements.namedItem(`${name}_${lang}`).value.trim() !== '');
            url.required = hasLabel;
            url.setCustomValidity(hasLabel && url.value.trim() === '' ? `أدخل رابط ${name === 'button' ? 'الزر الرئيسي' : 'الزر الثانوي'}، أو امسح نصّه بالعربية والإنكليزية لإخفائه.` : '');
            group.querySelector('[data-button-required]').hidden = !hasLabel;
        });
    }
    buttonGroups.forEach(group => group.addEventListener('input', validateButtons));
    slideForm.addEventListener('submit', validateButtons);
    validateButtons();
    const settingsForm = document.getElementById('studio-settings-form');
    const frame = document.getElementById('studio-preview');
    const viewport = studio.querySelector('[data-preview-viewport]');
    let language = 'ar', device = 'desktop', dirty = false, blobUrl;
    const tabs = [...studio.querySelectorAll('[data-studio-tab]')];
    function selectTab(tab, focus = false) {
        tabs.forEach(button => {
            const selected = button === tab;
            button.setAttribute('aria-selected', String(selected)); button.tabIndex = selected ? 0 : -1;
            document.getElementById(button.getAttribute('aria-controls')).hidden = !selected;
        });
        if (focus) tab.focus();
    }
    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => selectTab(tab));
        tab.addEventListener('keydown', event => { if (['ArrowRight','ArrowLeft','Home','End'].includes(event.key)) { event.preventDefault(); selectTab(tabs[event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1 : (index + 1) % tabs.length], true); } });
    });
    if (studio.dataset.activePanel === 'settings') selectTab(tabs[1]);
    function resizePreview() {
        const data = Object.fromEntries(new FormData(settingsForm));
        const width = device === 'mobile' ? 390 : 1440;
        const height = Number(data[device === 'mobile' ? 'settings[mobile_height]' : 'settings[height]']) || (device === 'mobile' ? 660 : 680);
        const available = viewport.parentElement.clientWidth - 32;
        const visibleWidth = device === 'mobile' ? Math.min(available,390) : available;
        const scale = visibleWidth / width;
        viewport.style.width = `${visibleWidth}px`; viewport.style.height = `${height * scale}px`;
        viewport.classList.toggle('is-mobile', device === 'mobile');
        Object.assign(frame.style, {width:`${width}px`,height:`${height}px`,transform:`scale(${scale})`});
    }
    function sendPreview() {
        const content = Object.fromEntries(new FormData(slideForm));
        const settings = Object.fromEntries([...new FormData(settingsForm)].filter(([key]) => key.startsWith('settings[')).map(([key,value]) => [key.slice(9,-1),value]));
        delete content.image; delete content._token; delete content.revision;
        frame.contentWindow?.postMessage({type:'meuc-slider-preview',content,settings,image:blobUrl},location.origin);
        resizePreview();
    }
    frame.addEventListener('load', sendPreview);
    let previewWidth = 0, previewResizeFrame = 0;
    new ResizeObserver(entries => {
        const width = entries[0].contentRect.width;
        if (width === previewWidth) return;
        previewWidth = width;
        cancelAnimationFrame(previewResizeFrame);
        previewResizeFrame = requestAnimationFrame(resizePreview);
    }).observe(viewport.parentElement);
    studio.querySelectorAll('[data-preview-device]').forEach(button => button.addEventListener('click', () => {
        device = button.dataset.previewDevice;
        studio.querySelectorAll('[data-preview-device]').forEach(other => { const active = other === button; other.classList.toggle('is-active',active); other.setAttribute('aria-pressed',String(active)); });
        resizePreview();
    }));
    studio.querySelectorAll('[data-preview-lang]').forEach(button => button.addEventListener('click', () => {
        language = button.dataset.previewLang;
        studio.querySelectorAll('[data-preview-lang]').forEach(other => { const active = other === button; other.classList.toggle('is-active',active); other.setAttribute('aria-pressed',String(active)); });
        const url = new URL(frame.dataset.previewUrl); url.searchParams.set('lang',language); frame.src=url.toString();
    }));
    studio.querySelectorAll('input[type=range]').forEach(input => input.addEventListener('input', () => { input.previousElementSibling.querySelector('output').textContent = input.value + (input.name === 'settings[mouse_strength]' ? '' : '%'); }));
    const imageInput = document.getElementById('studio-image');
    imageInput.addEventListener('change', () => {
        const image = imageInput.files[0];
        if (!image) return;
        if (!['image/jpeg','image/png','image/webp'].includes(image.type) || image.size > 8 * 1024 * 1024) { imageInput.setCustomValidity('اختر صورة JPG أو PNG أو WebP بحجم لا يتجاوز 8 ميغابايت.'); imageInput.reportValidity(); return; }
        imageInput.setCustomValidity('');
        if (blobUrl) URL.revokeObjectURL(blobUrl);
        blobUrl = URL.createObjectURL(image); sendPreview();
    });
    [slideForm,settingsForm].forEach(form => {
        form.addEventListener('input', () => { dirty = true; studio.querySelector('[data-preview-state]').textContent = 'معاينة تعديلات غير محفوظة'; sendPreview(); });
        form.addEventListener('change', sendPreview);
    });
    studio.querySelector('[data-confirm-delete]')?.addEventListener('click', event => {
        if (!window.confirm('حذف هذه الشريحة من السلايدر؟')) event.preventDefault();
    });
    const list = studio.querySelector('[data-slide-list]');
    const orderSave = studio.querySelector('[data-order-save]');
    function updateOrderButtons(changed = false) {
        [...list.children].forEach((item,index) => { item.querySelector('[data-order-up]').disabled = index === 0; item.querySelector('[data-order-down]').disabled = index === list.children.length - 1; });
        if (changed && orderSave) { orderSave.disabled = false; dirty = true; }
    }
    list.addEventListener('click', event => {
        const up = event.target.closest('[data-order-up]'), down = event.target.closest('[data-order-down]');
        if (!up && !down) return;
        const item = event.target.closest('[data-order-id]');
        if (up && item.previousElementSibling) list.insertBefore(item,item.previousElementSibling);
        if (down && item.nextElementSibling) list.insertBefore(item.nextElementSibling,item);
        updateOrderButtons(true);
    });
    let dragging;
    list.addEventListener('dragstart', event => { dragging = event.target.closest('[data-order-id]'); if (!dragging) return; event.dataTransfer.effectAllowed = 'move'; event.dataTransfer.setData('text/plain',dragging.dataset.orderId); dragging.classList.add('is-dragging'); });
    list.addEventListener('dragover', event => { const target = event.target.closest('[data-order-id]'); if (dragging && target && dragging !== target) { event.preventDefault(); const rect = target.getBoundingClientRect(); list.insertBefore(dragging,event.clientY > rect.top + rect.height/2 ? target.nextElementSibling : target); } });
    list.addEventListener('drop', event => { if (dragging) { event.preventDefault(); updateOrderButtons(true); } });
    list.addEventListener('dragend', () => { if (dragging) { dragging.classList.remove('is-dragging'); dragging=null; updateOrderButtons(true); } });
    studio.querySelectorAll('form').forEach(form => form.addEventListener('submit', () => { dirty=false; }));
    window.addEventListener('beforeunload', event => { if (dirty) { event.preventDefault(); event.returnValue=''; } });
    updateOrderButtons(); resizePreview();
})();
