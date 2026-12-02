(() => {
    const alert = document.getElementById('network-alert');
    const title = document.getElementById('network-alert-title');
    const message = document.getElementById('network-alert-message');
    const spinner = document.getElementById('network-alert-spinner');
    const action = document.getElementById('network-alert-action');
    const dismiss = document.getElementById('network-alert-dismiss');
    const originalFetch = window.fetch;
    let activeAlert = null;
    let pendingRequests = 0;
    let bufferingTimer = null;

    function showOffline() {
        activeAlert = 'offline';
        alert.classList.add('network-alert--offline');
        title.textContent = 'No internet connection';
        message.textContent = 'Please check your internet connection, then try again.';
        spinner.hidden = true;
        action.textContent = 'Retry';
        alert.hidden = false;
    }

    function showBuffering(text) {
        if (activeAlert === 'offline') {
            return;
        }

        activeAlert = 'buffering';
        alert.classList.remove('network-alert--offline');
        title.textContent = 'Still loading';
        message.textContent = text || 'This is taking longer than usual. Please wait and check your internet connection.';
        spinner.hidden = false;
        action.textContent = 'Keep waiting';
        alert.hidden = false;
    }

    function hideAlert() {
        activeAlert = null;
        alert.classList.remove('network-alert--offline');
        alert.hidden = true;
    }

    if (!navigator.onLine) {
        showOffline();
    }

    window.addEventListener('offline', showOffline);
    window.addEventListener('online', hideAlert);

    dismiss.addEventListener('click', hideAlert);
    action.addEventListener('click', () => {
        if (activeAlert === 'offline') {
            window.location.reload();
            return;
        }

        hideAlert();
    });

    if (typeof originalFetch === 'function') {
        window.fetch = function () {
            pendingRequests += 1;
            if (pendingRequests === 1) {
                bufferingTimer = window.setTimeout(() => {
                    if (pendingRequests > 0) {
                        showBuffering();
                    }
                }, 5000);
            }

            return originalFetch.apply(this, arguments)
                .then((response) => {
                    if (activeAlert === 'offline') {
                        hideAlert();
                    }
                    return response;
                }, (error) => {
                    if (error.name !== 'AbortError') {
                        showOffline();
                    }
                    throw error;
                })
                .finally(() => {
                    pendingRequests -= 1;
                    if (pendingRequests === 0) {
                        window.clearTimeout(bufferingTimer);
                        if (activeAlert === 'buffering') {
                            hideAlert();
                        }
                    }
                });
        };
    }

    window.addEventListener('load', () => {
        window.setTimeout(() => {
            if (typeof performance.getEntriesByType !== 'function') {
                return;
            }

            const navigation = performance.getEntriesByType('navigation')[0];
            if (navigation && navigation.loadEventEnd >= 8000) {
                showBuffering('This page took a while to load. Your connection may be slow.');
            }
        }, 0);
    });
})();
