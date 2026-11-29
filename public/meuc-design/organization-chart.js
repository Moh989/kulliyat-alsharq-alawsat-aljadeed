(() => {
    'use strict';
    document.querySelectorAll('[data-organization-viewer]').forEach(viewer => {
        const controls = viewer.querySelector('.meuc-organization-zoom');
        const viewport = viewer.querySelector('.meuc-organization-viewport');
        const canvas = viewer.querySelector('.meuc-organization-canvas');
        const level = viewer.querySelector('[data-chart-level]');
        const zoomIn = viewer.querySelector('[data-chart-in]');
        const zoomOut = viewer.querySelector('[data-chart-out]');
        let zoom = 100;
        function setZoom(value) {
            const centerX = (viewport.scrollLeft + viewport.clientWidth / 2) / canvas.offsetWidth;
            const centerY = (viewport.scrollTop + viewport.clientHeight / 2) / Math.max(canvas.offsetHeight, 1);
            zoom = Math.max(100, Math.min(400, value));
            canvas.style.width = `${zoom}%`;
            level.value = `${zoom}%`;
            zoomOut.disabled = zoom === 100;
            zoomIn.disabled = zoom === 400;
            viewport.scrollLeft = centerX * canvas.offsetWidth - viewport.clientWidth / 2;
            viewport.scrollTop = centerY * canvas.offsetHeight - viewport.clientHeight / 2;
        }
        zoomIn.addEventListener('click', () => setZoom(zoom + 50));
        zoomOut.addEventListener('click', () => setZoom(zoom - 50));
        viewer.querySelector('[data-chart-fit]').addEventListener('click', () => setZoom(100));
        controls.hidden = false;
    });
})();
