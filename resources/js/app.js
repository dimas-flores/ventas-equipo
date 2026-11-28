import './bootstrap';

import Alpine from 'alpinejs';
import JsBarcode from 'jsbarcode';

window.Alpine = Alpine;
window.JsBarcode = JsBarcode;

Alpine.start();

const clearDraftMeta = document.querySelector('meta[name="clear-local-draft"]');
if (clearDraftMeta?.content) {
    localStorage.removeItem(clearDraftMeta.content);
}

const keepAliveUrl = document.querySelector('meta[name="session-keep-alive-url"]')?.content;
const keepAliveMode = document.querySelector('meta[name="session-keep-alive-mode"]')?.content || 'activity';
const loginUrl = document.querySelector('meta[name="login-url"]')?.content;
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
const ACTIVE_WINDOW_MS = 15 * 60 * 1000;
const KEEP_ALIVE_INTERVAL_MS = 10 * 60 * 1000;
let lastHumanActivityAt = Date.now();
let sessionRedirectStarted = false;

['pointerdown', 'keydown', 'input', 'touchstart'].forEach((eventName) => {
    document.addEventListener(eventName, () => {
        lastHumanActivityAt = Date.now();
    }, { passive: true });
});

window.handleExpiredSession = async (response) => {
    if (![401, 419].includes(response.status) || sessionRedirectStarted) {
        return false;
    }

    sessionRedirectStarted = true;
    let redirectUrl = loginUrl;

    try {
        const payload = await response.clone().json();
        redirectUrl = payload.redirect || redirectUrl;
    } catch {
        // Algunas respuestas de autenticación no incluyen JSON.
    }

    const target = new URL(redirectUrl || '/login', window.location.origin);
    target.searchParams.set('expired', '1');
    target.searchParams.set('return_to', `${window.location.pathname}${window.location.search}`);
    window.location.assign(target.toString());

    return true;
};

if (keepAliveUrl && csrfToken) {
    window.setInterval(async () => {
        const recentlyActive = Date.now() - lastHumanActivityAt <= ACTIVE_WINDOW_MS;
        const shouldRenew = keepAliveMode === 'continuous' || (recentlyActive && !document.hidden);
        if (!shouldRenew || sessionRedirectStarted) {
            return;
        }

        try {
            const response = await fetch(keepAliveUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Session-Return-To': `${window.location.pathname}${window.location.search}`,
                },
            });

            await window.handleExpiredSession(response);
        } catch {
            // Un corte de red no debe cerrar la sesión ni interrumpir el trabajo.
        }
    }, KEEP_ALIVE_INTERVAL_MS);
}
