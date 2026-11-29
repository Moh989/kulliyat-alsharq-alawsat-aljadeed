(() => {
    'use strict';

    // Some themes render the skip control in Blade, others append it with JavaScript.
    const controls = 'a, button, input[type="button"], input[type="submit"], [role="button"], .btn';
    const skipLabel = /^disable[\s_-]*pre[\s_-]*loade[rd]$/i;
    function hideControl(element) {
        if (!element || !element.matches(controls)) return;
        const labels = [element.textContent, element.value, element.getAttribute('aria-label')];
        if (labels.some(value => typeof value === 'string' && skipLabel.test(value.trim()))) {
            element.setAttribute('data-meuc-hide-preloader-control', '');
        }
    }

    function inspect(node) {
        if (node.nodeType !== 1) return;
        hideControl(node);
        node.querySelectorAll(controls).forEach(hideControl);
    }

    inspect(document.body);
    const loadingControls = new MutationObserver(records => {
        for (const record of records) {
            const target = record.target.nodeType === 1 ? record.target : record.target.parentElement;
            if (target) hideControl(target.closest(controls));
            record.addedNodes.forEach(inspect);
        }
    });
    loadingControls.observe(document.body, { childList: true, subtree: true, characterData: true });
    // ID-based hiding remains in CSS. Stop watching late theme controls after startup.
    function finishStartup() {
        window.setTimeout(() => loadingControls.disconnect(), 15000);
    }
    if (document.readyState === 'complete') finishStartup();
    else window.addEventListener('load', finishStartup, { once: true });

    const frame = document.getElementById('meuc-home-youtube-player');
    if (!frame || !('IntersectionObserver' in window)) return;
    const fallback = document.getElementById('meuc-home-youtube-fallback');
    let player;
    let ready = false;
    let requested = false;
    let attempted = false;
    let visible = false;

    function stopAutomaticStart() {
        attempted = true;
        observer.disconnect();
        document.removeEventListener('visibilitychange', maybeStart);
    }

    function maybeStart() {
        if (!ready || !visible || document.hidden || attempted) return;
        const state = player.getPlayerState();
        stopAutomaticStart();
        // A visitor who has already played or paused the video keeps control.
        if (state === -1 || state === 5) {
            player.mute();
            player.playVideo();
        }
    }

    function connect() {
        if (player || !window.YT || typeof window.YT.Player !== 'function') return;
        player = new YT.Player(frame, {
            events: {
                onReady(event) {
                    player = event.target;
                    ready = true;
                    maybeStart();
                },
                onError() {
                    if (fallback) fallback.hidden = false;
                    stopAutomaticStart();
                }
            }
        });
    }

    function requestApi() {
        if (requested) return;
        requested = true;
        if (window.YT && typeof window.YT.Player === 'function') {
            connect();
            return;
        }

        const previous = window.onYouTubeIframeAPIReady;
        window.onYouTubeIframeAPIReady = function (...args) {
            try {
                if (typeof previous === 'function') previous.apply(this, args);
            } finally {
                connect();
            }
        };

        if (!document.querySelector('script[src*="youtube.com/iframe_api"], script[src*="youtube.com/player_api"]')) {
            const api = document.createElement('script');
            api.src = 'https://www.youtube.com/iframe_api';
            api.async = true;
            document.head.appendChild(api);
        }
    }

    // The native YouTube controls remain available if a browser blocks automatic playback.
    const observer = new IntersectionObserver(entries => {
        const entry = entries[entries.length - 1];
        visible = entry.isIntersecting && entry.intersectionRatio >= 0.51;
        if (visible) requestApi();
        maybeStart();
    }, { threshold: [0, 0.51] });
    document.addEventListener('visibilitychange', maybeStart);
    observer.observe(frame);
})();
