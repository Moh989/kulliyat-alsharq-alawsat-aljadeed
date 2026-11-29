import * as pdfjs from './vendor/pdfjs/build/pdf.mjs';

pdfjs.GlobalWorkerOptions.workerSrc = new URL('./vendor/pdfjs/build/pdf.worker.mjs', import.meta.url).href;

document.querySelectorAll('[data-organization-pdf]').forEach(async viewer => {
    const english = viewer.dataset.language === 'en';
    const controls = viewer.querySelector('.meuc-organization-zoom');
    const viewport = viewer.querySelector('.meuc-organization-viewport');
    const canvas = viewer.querySelector('canvas');
    const status = viewer.querySelector('[role="status"]');
    const level = viewer.querySelector('[data-pdf-level]');
    const zoomIn = viewer.querySelector('[data-pdf-in]');
    const zoomOut = viewer.querySelector('[data-pdf-out]');
    const previous = viewer.querySelector('[data-pdf-prev]');
    const next = viewer.querySelector('[data-pdf-next]');
    let pdf, pageNumber = 1, zoom = 100, revision = 0, running = false;
    let observedWidth = 0, renderedPage = 0;

    function update() {
        level.value = `${zoom}%`;
        zoomOut.disabled = zoom === 100;
        zoomIn.disabled = zoom === 400;
        previous.disabled = pageNumber === 1;
        next.disabled = pageNumber === pdf.numPages;
        viewer.querySelector('[data-pdf-page]').value = `${pageNumber} / ${pdf.numPages}`;
    }

    // Serialize draws: PDF.js cannot render concurrently into the same canvas.
    async function render() {
        revision++;
        if (running) return;
        running = true;
        try {
            let drawn;
            do {
                drawn = revision;
                const requestedPage = pageNumber;
                const page = await pdf.getPage(requestedPage);
                const original = page.getViewport({scale: 1});
                const width = Math.max(viewport.clientWidth, 1) * zoom / 100;
                const view = page.getViewport({scale: width / original.width});
                // Keep high-resolution text while respecting mobile canvas limits.
                const density = Math.min(window.devicePixelRatio || 1, 2,
                    Math.sqrt(8_000_000 / (view.width * view.height)),
                    4096 / view.width, 4096 / view.height);
                const centerX = (viewport.scrollLeft + viewport.clientWidth / 2) / Math.max(canvas.offsetWidth, 1);
                const centerY = (viewport.scrollTop + viewport.clientHeight / 2) / Math.max(canvas.offsetHeight, 1);
                canvas.width = Math.max(1, Math.floor(view.width * density));
                canvas.height = Math.max(1, Math.floor(view.height * density));
                canvas.style.width = `${view.width}px`;
                canvas.style.height = `${view.height}px`;
                await page.render({canvasContext: canvas.getContext('2d'), viewport: view,
                    transform: [density, 0, 0, density, 0, 0], annotationMode: pdfjs.AnnotationMode.DISABLE}).promise;
                viewport.scrollLeft = renderedPage === requestedPage ? centerX * canvas.offsetWidth - viewport.clientWidth / 2 : 0;
                viewport.scrollTop = renderedPage === requestedPage ? centerY * canvas.offsetHeight - viewport.clientHeight / 2 : 0;
                renderedPage = requestedPage;
            } while (drawn !== revision);
            viewer.dataset.state = 'ready';
            viewport.setAttribute('aria-busy', 'false');
        } catch {
            status.hidden = false;
            status.textContent = english ? 'The preview could not be displayed. Please choose “View full file” or download the file.' : 'تعذّر عرض المعاينة. اضغط «عرض الملف بالكامل» أو حمّل الملف.';
            viewer.dataset.state = 'error';
        } finally {
            running = false;
        }
    }

    function refresh() {
        update();
        viewport.setAttribute('aria-busy', 'true');
        viewer.dataset.state = 'rendering';
        void render();
    }

    try {
        const support = new URL('./vendor/pdfjs/web/', import.meta.url);
        pdf = await pdfjs.getDocument({url: viewer.dataset.url,
            cMapUrl: new URL('cmaps/', support).href, cMapPacked: true,
            standardFontDataUrl: new URL('standard_fonts/', support).href,
            wasmUrl: new URL('wasm/', support).href, useWasm: false,
            isEvalSupported: false, enableXfa: false}).promise;
        viewport.hidden = false;
        controls.hidden = false;
        status.hidden = true;
        viewer.querySelector('.meuc-organization-pages').hidden = pdf.numPages < 2;
        zoomIn.addEventListener('click', () => { zoom = Math.min(400, zoom + 50); refresh(); });
        zoomOut.addEventListener('click', () => { zoom = Math.max(100, zoom - 50); refresh(); });
        viewer.querySelector('[data-pdf-fit]').addEventListener('click', () => { zoom = 100; refresh(); });
        previous.addEventListener('click', () => { pageNumber = Math.max(1, pageNumber - 1); refresh(); });
        next.addEventListener('click', () => { pageNumber = Math.min(pdf.numPages, pageNumber + 1); refresh(); });
        observedWidth = viewport.clientWidth;
        refresh();
        new ResizeObserver(() => {
            if (observedWidth === viewport.clientWidth) return;
            observedWidth = viewport.clientWidth;
            refresh();
        }).observe(viewport);
    } catch {
        viewer.dataset.state = 'error';
        status.textContent = english ? 'The preview could not be displayed. Please choose “View full file” or download the file.' : 'تعذّر عرض المعاينة. اضغط «عرض الملف بالكامل» أو حمّل الملف.';
    }
});
