(() => {
    if (window.__serverListControlsLoaded) return;
    window.__serverListControlsLoaded = true;
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.server-list-controls').forEach((form) => {
            let timer;
            const search = form.querySelector('[data-search-debounce]');
            search?.addEventListener('input', () => {
                window.clearTimeout(timer);
                timer = window.setTimeout(() => form.requestSubmit(), 400);
            });
            form.querySelectorAll('select, input[type="date"]').forEach((field) => {
                field.addEventListener('change', () => form.requestSubmit());
            });
        });
    });
})();
