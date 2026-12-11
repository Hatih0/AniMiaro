document.addEventListener('DOMContentLoaded', function () {
    var categoryButtons = document.querySelectorAll('[data-storefront-category]');
    var categoryPanels = document.querySelectorAll('[data-storefront-panel]');

    categoryButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            var selectedCategory = button.dataset.storefrontCategory;

            categoryButtons.forEach(function (categoryButton) {
                var isActive = categoryButton === button;
                categoryButton.classList.toggle('is-active', isActive);
                categoryButton.setAttribute('aria-pressed', String(isActive));
            });

            categoryPanels.forEach(function (panel) {
                var isActive = panel.dataset.storefrontPanel === selectedCategory;
                panel.hidden = !isActive;
                if (isActive) {
                    panel.classList.remove('is-entering');
                    void panel.offsetWidth;
                    panel.classList.add('is-entering');
                }
            });
        });

        if (new URLSearchParams(window.location.search).get('store_category') === 'products') {
            var productButton = document.querySelector('[data-storefront-category="products"]');
            if (productButton) {
                productButton.click();
            }
        }
    });
});
