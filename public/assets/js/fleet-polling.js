(() => {
    'use strict';

    // One request at a time; schedule from completion, not from a fixed interval.
    window.createFleetPoller = function ({interval, onStart, onData, onError, onFinish, onPause}) {
        let timer = null;
        let controller = null;
        let failures = 0;
        let resumePending = false;

        function clearTimer() {
            clearTimeout(timer);
            timer = null;
        }

        function schedule(delay) {
            clearTimer();
            if (!document.hidden) timer = setTimeout(load, delay);
        }

        async function load() {
            clearTimer();
            if (document.hidden || controller) return;
            const active = new AbortController();
            controller = active;
            let paused = false;
            const timeout = setTimeout(() => active.abort(), 15000);
            const cancelOnHide = () => {
                if (document.hidden) {
                    paused = true;
                    active.abort();
                }
            };
            document.addEventListener('visibilitychange', cancelOnHide);
            try {
                onStart?.();
                const response = await fetch('/api/v1/fleet/live', {
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                    signal: active.signal
                });
                if (!response.ok) throw new Error('HTTP ' + response.status);
                const data = await response.json();
                if (data.success !== true || !Array.isArray(data.vehicles) ||
                    data.vehicles.some(v => !v || typeof v !== 'object' || v.id == null)) {
                    throw new Error('Unexpected fleet response');
                }
                if (!paused && !document.hidden) {
                    onData(data.vehicles);
                    failures = 0;
                }
            } catch (_) {
                if (!paused && !document.hidden) {
                    failures++;
                    onError?.(Math.min(60000, interval * 2 ** Math.min(failures, 6)));
                }
            } finally {
                clearTimeout(timeout);
                document.removeEventListener('visibilitychange', cancelOnHide);
                controller = null;
                onFinish?.();
                const delay = resumePending ? 0 : Math.min(60000, interval * 2 ** Math.min(failures, 6));
                resumePending = false;
                schedule(delay);
            }
        }
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                clearTimer();
                onPause?.();
            } else if (controller) {
                resumePending = true;
            } else {
                load();
            }
        });
        return {refresh: load};
    };
})();
