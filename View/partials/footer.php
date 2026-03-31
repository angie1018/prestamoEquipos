<footer class="site-footer">
    <div class="container">
        <small>&copy; <?= date('Y') ?> - Sistema de Prestamo</small>
    </div>
</footer>

<script>
(function () {
    let reloadScheduled = false;

    function resolveReloadUrl(form) {
        const current = new URL(window.location.href);
        const actionAttr = String(form.getAttribute('action') || '').trim();
        if (actionAttr === '') {
            return current.pathname + current.search;
        }

        let actionUrl;
        try {
            actionUrl = new URL(actionAttr, window.location.origin);
        } catch (e) {
            return current.pathname + current.search;
        }

        const actionView = actionUrl.searchParams.get('view');
        if (actionView && actionView.trim() !== '') {
            return current.pathname + '?view=' + encodeURIComponent(actionView.trim());
        }

        const currentView = current.searchParams.get('view');
        if (currentView && currentView.trim() !== '') {
            return current.pathname + '?view=' + encodeURIComponent(currentView.trim());
        }

        return current.pathname;
    }

    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;

        const method = String(form.getAttribute('method') || form.method || 'GET').toUpperCase();
        if (method !== 'POST') return;

        setTimeout(function () {
            if (event.defaultPrevented || reloadScheduled) return;
            reloadScheduled = true;

            const reloadUrl = resolveReloadUrl(form);
            window.setTimeout(function () {
                window.location.href = reloadUrl;
            }, 350);
        }, 0);
    }, true);
})();
</script>
