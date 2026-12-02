(() => {
    if (!('serviceWorker' in navigator)) {
        return;
    }

    navigator.serviceWorker.register('/service-worker.js')
        .catch((error) => console.error('PWA service worker registration failed:', error));

    const banner = document.getElementById('pwa-install-banner');
    if (!banner) {
        return;
    }

    const action = document.getElementById('pwa-install-action');
    const dismiss = document.getElementById('pwa-install-dismiss');
    const help = document.getElementById('pwa-install-help');
    const showUntil = Number(banner.dataset.showUntil) * 1000;
    const windowKey = `ebas-pwa-prompt-${banner.dataset.windowKey}`;
    const isStandalone = window.matchMedia('(display-mode: standalone)').matches
        || navigator.standalone === true;
    const isAppleMobile = /iPhone|iPad|iPod/.test(navigator.userAgent)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    let installPrompt = null;
    let appInstalled = window.localStorage.getItem('ebas-pwa-installed') === 'true';

    if (isStandalone || Date.now() >= showUntil || sessionStorage.getItem(windowKey) === 'shown') {
        return;
    }

    if (isAppleMobile) {
        action.textContent = 'How to install';
        help.textContent = 'In Safari, tap Share, choose Add to Home Screen, then tap Add.';
        help.hidden = false;
    }

    function revealInstallBanner() {
        if (!appInstalled && Date.now() < showUntil) {
            sessionStorage.setItem(windowKey, 'shown');
            banner.hidden = false;
        }
    }

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        if (appInstalled) {
            return;
        }
        installPrompt = event;
        action.textContent = 'Install app';
        help.hidden = true;
    });

    if (typeof navigator.getInstalledRelatedApps === 'function') {
        navigator.getInstalledRelatedApps()
            .then((installedApps) => {
                appInstalled = appInstalled
                    || installedApps.some((app) => app.platform === 'webapp' && app.id === '/');
                if (appInstalled) {
                    window.localStorage.setItem('ebas-pwa-installed', 'true');
                }
                revealInstallBanner();
            })
            .catch((error) => {
                console.error('PWA installed-app check failed:', error);
                revealInstallBanner();
            });
    } else {
        revealInstallBanner();
    }

    window.setTimeout(() => {
        banner.hidden = true;
    }, Math.max(0, showUntil - Date.now()));

    action.addEventListener('click', async () => {
        if (!installPrompt) {
            if (!isAppleMobile) {
                help.textContent = "Open your browser menu and choose 'Install app' or 'Add to Home Screen'.";
            }
            help.hidden = false;
            return;
        }

        const prompt = installPrompt;
        installPrompt = null;
        await prompt.prompt();
        const choice = await prompt.userChoice;
        if (choice.outcome === 'accepted') {
            appInstalled = true;
            window.localStorage.setItem('ebas-pwa-installed', 'true');
        }
        banner.hidden = true;
    });

    dismiss.addEventListener('click', () => {
        banner.hidden = true;
    });

    window.addEventListener('appinstalled', () => {
        appInstalled = true;
        window.localStorage.setItem('ebas-pwa-installed', 'true');
        banner.hidden = true;
        installPrompt = null;
    });
})();
