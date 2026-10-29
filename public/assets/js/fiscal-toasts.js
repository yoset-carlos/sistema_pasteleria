(() => {
    const region = document.getElementById('fiscalToastRegion');
    if (!region) return;

    const baseUrl = region.dataset.baseUrl;
    const initialId = Number(region.dataset.ultimoId) || 0;
    const storageKey = `fiscal-toast-last-id-${region.dataset.userId}`;
    let lastId = initialId;
    try {
        const raw = sessionStorage.getItem(storageKey);
        const stored = Number(raw);
        if (raw !== null && Number.isSafeInteger(stored) && stored >= 0 && stored <= initialId) lastId = stored;
        sessionStorage.setItem(storageKey, String(lastId));
    } catch (_) {
        // La consulta sigue funcionando si el navegador bloquea sessionStorage.
    }

    let timer;
    let retryTimer;
    let watchdog;
    let stream;
    let streamReady = false;
    let inFlight = false;
    const scheduleFallback = (delay) => {
        clearTimeout(timer);
        timer = setTimeout(poll, delay);
    };

    const updateCount = (count) => {
        if (!Number.isSafeInteger(count) || count < 0) return;
        const link = document.querySelector('.myn-nav-link[aria-label="Notificaciones SUNAT"]');
        if (!link) return;
        let badge = link.querySelector('.myn-nav-count');
        if (count === 0) {
            badge?.remove();
        } else {
            if (!badge) {
                badge = document.createElement('small');
                badge.className = 'myn-nav-count';
                link.append(badge);
            }
            badge.textContent = String(count);
            badge.setAttribute('aria-label', `${count} sin leer`);
        }
    };

    const showToast = (item) => {
        if (item.vigente === false) return;
        const id = Number(item.id);
        if (!Number.isSafeInteger(id) || id < 1) return;
        const state = String(item.estado).toUpperCase();
        const timeout = item.evento === 'document.timeout_sunat';
        if (state !== 'ACEPTADO' && state !== 'RECHAZADO' && !timeout) return;

        const documentType = item.tipo === '03' ? 'boleta' : item.tipo === '01' ? 'factura' : 'comprobante';
        const number = item.serie && item.correlativo ? ` ${item.serie}-${item.correlativo}` : '';
        const description = state === 'ACEPTADO' ? 'fue aceptada' : state === 'RECHAZADO' ? 'fue rechazada' : 'sigue pendiente por falta de respuesta de SUNAT';
        const toast = document.createElement('div');
        toast.className = `fiscal-toast fiscal-toast--${state === 'ACEPTADO' ? 'success' : timeout ? 'warning' : 'danger'}`;

        const link = document.createElement('a');
        link.className = 'fiscal-toast-link';
        link.href = `${baseUrl}/notificaciones?aviso=${id}#notificacion-${id}`;
        const title = document.createElement('strong');
        title.textContent = `La ${documentType}${number} ${description}.`;
        const action = document.createElement('span');
        action.textContent = state === 'ACEPTADO' ? 'Ver notificación' : 'Abrir para revisar y actuar';
        link.append(title, action);

        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'fiscal-toast-close';
        close.setAttribute('aria-label', 'Cerrar aviso');
        close.textContent = '×';
        close.addEventListener('click', () => toast.remove());
        toast.append(link, close);
        region.append(toast);
        while (region.children.length > 5) region.firstElementChild.remove();
        if (state === 'ACEPTADO') setTimeout(() => toast.remove(), 10000);
    };

    const processData = (data) => {
        if (!Array.isArray(data.notificaciones)) return;
        updateCount(Number(data.sin_leer));
        for (const item of data.notificaciones) {
            const id = Number(item.id);
            if (!Number.isSafeInteger(id) || id <= lastId) continue;
            showToast(item);
            lastId = id;
        }
        try { sessionStorage.setItem(storageKey, String(lastId)); } catch (_) {}
    };

    async function poll() {
        if (inFlight || document.hidden) return;
        inFlight = true;
        try {
            const response = await fetch(`${baseUrl}/notificaciones/nuevas?desde=${lastId}`, {
                credentials: 'same-origin', cache: 'no-store', headers: {Accept: 'application/json'}
            });
            if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) return;
            processData(await response.json());
        } catch (_) {
            // Un fallo de red no afecta las operaciones de venta.
        } finally {
            inFlight = false;
            if (!streamReady && !document.hidden) scheduleFallback(2000);
        }
    }

    const connectStream = () => {
        if (document.hidden || typeof EventSource === 'undefined') {
            scheduleFallback(0);
            return;
        }
        stream?.close();
        streamReady = false;
        const current = new EventSource(`${baseUrl}/notificaciones/eventos?desde=${lastId}`);
        stream = current;
        clearTimeout(watchdog);
        watchdog = setTimeout(() => {
            if (stream !== current || streamReady) return;
            current.close();
            stream = null;
            scheduleFallback(0);
            clearTimeout(retryTimer);
            retryTimer = setTimeout(connectStream, 30000);
        }, 3000);
        current.addEventListener('listo', () => {
            if (stream !== current) return;
            streamReady = true;
            clearTimeout(watchdog);
            clearTimeout(timer);
        });
        current.addEventListener('notificaciones', (event) => {
            if (stream !== current) return;
            try { processData(JSON.parse(event.data)); } catch (_) {}
            current.close();
            stream = null;
            clearTimeout(watchdog);
            if (!document.hidden) setTimeout(connectStream, 0);
        });
        current.onerror = () => {
            if (stream !== current) return;
            current.close();
            stream = null;
            streamReady = false;
            clearTimeout(watchdog);
            scheduleFallback(0);
            clearTimeout(retryTimer);
            retryTimer = setTimeout(connectStream, 30000);
        };
    };

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stream?.close();
            stream = null;
            streamReady = false;
            clearTimeout(watchdog);
            clearTimeout(timer);
            clearTimeout(retryTimer);
        } else {
            scheduleFallback(0);
            connectStream();
        }
    });
    scheduleFallback(0);
    connectStream();
})();
