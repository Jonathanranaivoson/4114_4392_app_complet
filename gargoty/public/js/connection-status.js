(function () {
    const status = document.getElementById('connection-status');
    const retry = document.getElementById('connection-retry');

    if (!status || !retry) {
        return;
    }

    function updateConnectionStatus() {
        status.hidden = navigator.onLine;
    }

    window.addEventListener('offline', updateConnectionStatus);
    window.addEventListener('online', updateConnectionStatus);
    retry.addEventListener('click', function () {
        window.location.reload();
    });

    updateConnectionStatus();
})();
