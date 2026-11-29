/* Page ownership is also validated on the server. */
(() => {
    'use strict';
    document.querySelectorAll('[data-page-placement]').forEach(panel => {
        const location = panel.querySelector('[data-placement-location]');
        const container = panel.querySelector('[data-placement-department]');
        const select = panel.querySelector('[data-placement-select]');
        const filter = panel.hasAttribute('data-placement-filter');
        function update() {
            const home = location.value === 'home';
            container.hidden = home;
            select.disabled = home;
            select.required = !filter && !home;
            Array.from(select.options).forEach(option => {
                const excluded = !!option.value && !!location.value && option.dataset.category !== location.value;
                option.hidden = excluded;
                option.disabled = excluded;
                if (excluded && option.selected) select.value = '';
            });
            if (home) select.value = '';
        }
        location.addEventListener('change', update);
        update();
    });
})();
