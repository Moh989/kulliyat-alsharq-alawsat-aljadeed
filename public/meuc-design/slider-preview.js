(() => {
    'use strict';
    const hero = document.querySelector('[data-hero-settings]');
    const slide = hero?.querySelector('[data-slide]');
    if (!slide) return;
    hero.addEventListener('click', event => { if (event.target.closest('a')) event.preventDefault(); });
    const language = document.documentElement.lang === 'en' ? 'en' : 'ar';
    window.addEventListener('message', event => {
        if (event.origin !== location.origin || event.source !== window.parent || event.data?.type !== 'meuc-slider-preview') return;
        const {content,settings,image} = event.data;
        if (!content || !settings) return;
        const text = field => String(content[`${field}_${language}`] || content[`${field}_ar`] || '');
        ['position','vertical','title_size'].forEach(key => { if (/^[a-z]+$/.test(content[key] || '')) slide.dataset[key.replace(/_([a-z])/g,(_,c)=>c.toUpperCase())] = content[key]; });
        [['overlay','slide-overlay',100],['focal_x','focal-x',1],['focal_y','focal-y',1],['mobile_focal_x','mobile-focal-x',1],['mobile_focal_y','mobile-focal-y',1]].forEach(([field,variable,divisor]) => {
            const number = Math.max(0,Math.min(100,Number(content[field]) || 0));
            slide.style.setProperty(`--${variable}`,divisor === 100 ? number/100 : `${number}%`);
        });
        const eyebrow = slide.querySelector('[data-slide-eyebrow]'), decoration = document.createElement('span'); decoration.setAttribute('aria-hidden','true');
        eyebrow.replaceChildren(decoration,document.createTextNode(text('eyebrow'))); eyebrow.hidden=!text('eyebrow');
        const title = text('title') || (language === 'en' ? 'Your slide title' : 'عنوان الشريحة');
        slide.querySelector('[data-slide-title]').textContent=title; slide.classList.toggle('is-long-title',title.length>65);
        const description = slide.querySelector('[data-slide-description]'); description.textContent=text('description'); description.hidden=!text('description');
        [['primary','button'],['secondary','secondary']].forEach(([selector,field]) => {
            const link=slide.querySelector(`[data-slide-${selector}]`), url=String(content[`${field}_url`] || '');
            link.textContent=text(field); link.hidden=!text(field)||!url;
            link.href=/^(https?:\/\/|\/(?!\/)|#)/i.test(url) ? url : '#';
        });
        if (typeof image === 'string' && image.startsWith(`blob:${location.origin}/`)) slide.querySelector('img').src=image;
        const normalized={...settings};
        ['interval','transition_ms','mouse_strength','height','mobile_height'].forEach(key=>normalized[key]=Number(settings[key]));
        ['mouse_effect','ken_burns','glyphs'].forEach(key=>normalized[key]=settings[key]==='1');
        hero.meucSlider?.applySettings(normalized);
    });
})();
