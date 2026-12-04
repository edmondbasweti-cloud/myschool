(() => {
    const alert = document.getElementById('network-alert');
    const title = document.getElementById('network-alert-title');
    const message = document.getElementById('network-alert-message');
    const action = document.getElementById('network-alert-action');
    const dismiss = document.getElementById('network-alert-dismiss');
    const originalFetch = window.fetch;
    let activeAlert = null;

    function showOffline() {
        activeAlert = 'offline';
        alert.classList.add('network-alert--offline');
        title.textContent = 'No internet connection';
        message.textContent = 'Please check your internet connection, then try again.';
        action.textContent = 'Retry';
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
        window.location.reload();
    });

    if (typeof originalFetch === 'function') {
        window.fetch = function () {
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
                });
        };
    }
})();
