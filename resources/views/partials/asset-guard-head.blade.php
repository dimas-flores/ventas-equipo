<style>
    html.assets-pending body {
        overflow: hidden;
    }

    html.assets-pending body > :not(#asset-loading-screen) {
        visibility: hidden !important;
    }

    #asset-loading-screen {
        position: fixed;
        inset: 0;
        z-index: 2147483647;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 24px;
        background: #f8fafc;
        color: #0a192f;
        font-family: Arial, Helvetica, sans-serif;
        text-align: center;
    }

    #asset-loading-screen .asset-loading-card {
        width: min(100%, 360px);
        padding: 32px 24px;
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        background: #fff;
        box-shadow: 0 18px 45px rgba(10, 25, 47, 0.1);
    }

    #asset-loading-screen .asset-loading-spinner {
        width: 38px;
        height: 38px;
        margin: 0 auto 18px;
        border: 4px solid #e2e8f0;
        border-top-color: #b58a24;
        border-radius: 999px;
        animation: asset-loading-spin 0.8s linear infinite;
    }

    #asset-loading-screen strong {
        display: block;
        margin-bottom: 8px;
        font-size: 18px;
    }

    #asset-loading-screen p {
        margin: 0;
        color: #64748b;
        font-size: 14px;
        line-height: 1.5;
    }

    #asset-loading-screen button {
        display: none;
        width: 100%;
        margin-top: 20px;
        padding: 11px 16px;
        border: 0;
        border-radius: 12px;
        background: #0a192f;
        color: #fff;
        cursor: pointer;
        font-size: 14px;
        font-weight: 700;
    }

    html.assets-delayed #asset-loading-screen button {
        display: block;
    }

    html.assets-ready #asset-loading-screen {
        display: none;
    }

    @keyframes asset-loading-spin {
        to { transform: rotate(360deg); }
    }

    @media (prefers-reduced-motion: reduce) {
        #asset-loading-screen .asset-loading-spinner {
            animation: none;
        }
    }
</style>

<script>
    (() => {
        const root = document.documentElement;
        const cssReadyProperty = '--sisventas-app-css-ready';
        const retryIntervalMs = 10000;
        const guardStartedAt = window.performance.now();
        let retryInProgress = false;
        let retryTimer;
        let delayReported = false;

        const hasAppStyles = () => window.getComputedStyle(root)
            .getPropertyValue(cssReadyProperty)
            .trim() === '1';

        const markReady = () => {
            if (!hasAppStyles()) {
                return false;
            }

            window.clearTimeout(retryTimer);
            root.classList.remove('assets-pending', 'assets-delayed');
            root.classList.add('assets-ready');

            return true;
        };

        const findAppStylesheet = () => Array.from(document.querySelectorAll('link[rel="stylesheet"]'))
            .find((link) => link.href.includes('/build/assets/') || link.href.includes('/resources/css/app.css'));

        const reportDelay = (reason, stylesheet) => {
            if (delayReported) {
                return;
            }

            delayReported = true;
            const diagnosticsUrl = document.querySelector('meta[name="asset-diagnostics-url"]')?.content;
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
            const resource = stylesheet
                ? window.performance.getEntriesByName(stylesheet.href).at(-1)
                : null;

            if (!diagnosticsUrl || !csrfToken) {
                return;
            }

            window.fetch(diagnosticsUrl, {
                method: 'POST',
                credentials: 'same-origin',
                keepalive: true,
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    reason,
                    page_url: window.location.href,
                    stylesheet_url: stylesheet?.href || null,
                    elapsed_ms: Math.round(window.performance.now() - guardStartedAt),
                    resource_duration_ms: resource ? Math.round(resource.duration) : null,
                    transfer_size: resource?.transferSize ?? null,
                    online: window.navigator.onLine,
                    connection_type: window.navigator.connection?.effectiveType || null,
                }),
            }).catch(() => {
                // Si también falla el servidor, conservamos el reintento visual sin interrumpir al usuario.
            });
        };

        const scheduleRetry = () => {
            window.clearTimeout(retryTimer);
            retryTimer = window.setTimeout(() => window.retryAppStyles(), retryIntervalMs);
        };

        window.retryAppStyles = () => {
            if (markReady() || retryInProgress) {
                return;
            }

            root.classList.add('assets-delayed');
            const status = document.querySelector('[data-asset-loading-status]');
            if (status) {
                status.textContent = 'La conexión está tardando. Reintentamos cargar el diseño automáticamente.';
            }

            const currentLink = findAppStylesheet();
            if (!currentLink) {
                scheduleRetry();
                return;
            }

            retryInProgress = true;
            const retryLink = currentLink.cloneNode();
            const retryUrl = new URL(currentLink.href, window.location.href);
            retryUrl.searchParams.set('_css_retry', Date.now().toString());
            retryLink.href = retryUrl.toString();

            const finishAttempt = () => {
                retryInProgress = false;
                if (!markReady()) {
                    retryLink.remove();
                    scheduleRetry();
                }
            };

            retryLink.addEventListener('load', () => window.requestAnimationFrame(finishAttempt), { once: true });
            retryLink.addEventListener('error', finishAttempt, { once: true });
            currentLink.after(retryLink);
        };

        const startGuard = () => {
            if (markReady()) {
                return;
            }

            const stylesheet = findAppStylesheet();
            stylesheet?.addEventListener('load', () => window.requestAnimationFrame(markReady), { once: true });
            stylesheet?.addEventListener('error', () => {
                reportDelay('stylesheet_error', stylesheet);
                window.retryAppStyles();
            }, { once: true });

            window.setTimeout(() => {
                if (!markReady()) {
                    reportDelay('timeout', stylesheet);
                    window.retryAppStyles();
                }
            }, 3500);
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', startGuard, { once: true });
        } else {
            startGuard();
        }
    })();
</script>
