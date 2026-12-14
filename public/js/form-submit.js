document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form').forEach((form) => {
        if ((form.getAttribute('method') || 'get').toLowerCase() === 'get') return;
        form.addEventListener('submit', () => {
            const button = form.querySelector('button[type="submit"], input[type="submit"]');
            if (!button || button.disabled) return;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            if (button instanceof HTMLButtonElement) {
                button.dataset.originalLabel = button.textContent.trim();
                button.textContent = button.dataset.submitLabel || 'Envoi en cours…';
            }
        });
    });
});
