
<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f5f1ea">
    <title>Soins vétérinaires pour vos compagnons — AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/services-storefront.css">
    <script src="/js/services-storefront.js" nonce="<?= $escape($csp_nonce ?? '') ?>" defer></script>
</head>
<body class="storefront-page">
    <?php include __DIR__ . '/../partials/site-header.php'; ?>

    <main class="storefront-main">
        <section class="storefront-hero" aria-labelledby="storefront-title">
            <div class="storefront-hero-content">
                <p class="storefront-eyebrow"><span></span> La santé de vos compagnons, notre priorité</p>
                <h1 id="storefront-title">Des soins attentionnés pour une vie <span>plus heureuse.</span></h1>
                <p class="storefront-hero-description">
                    Une équipe à l’écoute, des services adaptés et beaucoup de douceur pour prendre soin de ceux qui comptent.
                </p>
                <div class="storefront-hero-actions">
                    <a class="storefront-button storefront-button-primary" href="#shop">Découvrir nos services <span aria-hidden="true">→</span></a>
                    <?php if (!empty($currentUser) && ($currentUser['type'] ?? '') === 'client'): ?>
                        <a class="storefront-button storefront-button-light" href="/rendez-vous/demander">Prendre rendez-vous</a>
                    <?php elseif (empty($currentUser)): ?>
                        <a class="storefront-button storefront-button-light" href="/inscription">Créer un compte</a>
                    <?php endif; ?>
                </div>
                <div class="storefront-hero-note">
                    <span class="storefront-note-mark" aria-hidden="true">+</span>
                    <span>Des soins tout en douceur, à chaque étape.</span>
                </div>
            </div>
            <a class="storefront-scroll-cue" href="#shop" aria-label="Défiler vers nos services"><span></span></a>
        </section>

        <section class="storefront-trust" aria-label="Nos engagements">
            <div class="storefront-trust-item"><span class="storefront-trust-number">01</span><span>Une équipe à votre écoute</span></div>
            <div class="storefront-trust-item"><span class="storefront-trust-number">02</span><span>Des soins adaptés à chacun</span></div>
            <div class="storefront-trust-item"><span class="storefront-trust-number">03</span><span>Le bien-être avant tout</span></div>
        </section>

        <section class="storefront-shop" id="shop" aria-labelledby="storefront-shop-title">
            <div class="storefront-section-heading">
                <span class="storefront-section-kicker">Prenons soin d’eux</span>
                <h2 id="storefront-shop-title">Choisissez une catégorie</h2>
                <p>Découvrez nos soins vétérinaires et une sélection de produits pour vos compagnons.</p>
            </div>

            <div class="storefront-categories" role="group" aria-label="Catégories de la boutique">
                <button class="storefront-category-button is-active" type="button" data-storefront-category="services" aria-pressed="true">
                    <span class="storefront-category-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M12 20s-7-4.35-7-10a4 4 0 0 1 7-2.65A4 4 0 0 1 19 10c0 5.65-7 10-7 10Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <span class="storefront-category-copy"><strong>Services</strong><small>Les soins de vos compagnons</small></span>
                    <span class="storefront-category-arrow" aria-hidden="true">↗</span>
                </button>
                <button class="storefront-category-button" type="button" data-storefront-category="products" aria-pressed="false">
                    <span class="storefront-category-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M4 8.5 12 4l8 4.5v7L12 20l-8-4.5v-7Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="m4.5 8.75 7.5 4.5 7.5-4.5M12 13.25V20" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                    </span>
                    <span class="storefront-category-copy"><strong>Produits</strong><small>La sélection AniMiaro</small></span>
                    <span class="storefront-category-arrow" aria-hidden="true">↗</span>
                </button>
            </div>

            <div class="storefront-category-panels">
                <section class="storefront-category-panel" data-storefront-panel="services" aria-label="Liste des services">
                    <div class="storefront-list-heading">
                        <div>
                            <span class="storefront-section-kicker">Un accompagnement pour chaque besoin</span>
                            <h3>Nos services vétérinaires</h3>
                        </div>
                        <span class="storefront-list-count"><?= (int) $totalServices ?> service<?= $totalServices > 1 ? 's' : '' ?></span>
                    </div>

                    <?php include __DIR__ . '/../partials/list-controls.php'; ?>
                    <?php if (!empty($services)): ?>
                        <div class="storefront-service-grid">
                            <?php foreach ($services as $service): ?>
                                <?php
                                    $imagePath = !empty($service['image_path'])
                                        ? '/images/services/' . rawurlencode(basename((string) $service['image_path']))
                                        : '/images/fond.jpg';
                                ?>
                                <a class="storefront-service-card" href="/services/<?= (int) $service['id'] ?>">
                                    <div class="storefront-service-image">
                                        <img src="<?= $escape($imagePath) ?>" alt="<?= $escape($service['name']) ?>" loading="lazy">
                                        <span class="storefront-service-image-label">AniMiaro · Soins vétérinaires</span>
                                    </div>
                                    <div class="storefront-service-content">
                                        <span class="storefront-service-tag">Pour leur bien-être</span>
                                        <h4><?= $escape($service['name']) ?></h4>
                                        <p><?= $escape($service['description'] ?: 'Un accompagnement attentif, pensé pour la santé de votre compagnon.') ?></p>
                                        <div class="storefront-service-footer">
                                            <span class="storefront-service-price"><?= number_format((float) $service['price'], 0, ',', ' ') ?> <small>Ar</small></span>
                                            <span class="storefront-service-link">Voir le service <b aria-hidden="true">→</b></span>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="storefront-empty-state">
                            <span class="storefront-empty-mark" aria-hidden="true">+</span>
                            <h4><?= !empty($listState['q']) ? 'Aucun résultat ne correspond à votre recherche.' : 'Nos services arrivent bientôt' ?></h4>
                            <p><?= !empty($listState['q']) ? 'Modifiez votre recherche pour afficher les services correspondants.' : 'Revenez nous voir prochainement pour découvrir nos soins vétérinaires.' ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if ($totalPages > 1): ?>
                        <?php
                            $pageNumbers = array_unique(array_merge(
                                [1],
                                range(max(1, $currentPage - 2), min($totalPages, $currentPage + 2)),
                                [$totalPages]
                            ));
                            sort($pageNumbers);
                        ?>
                        <nav class="storefront-pagination" aria-label="Pagination des services">
                            <?php if ($currentPage > 1): ?>
                                <a href="/?page=<?= $currentPage - 1 ?>" aria-label="Page précédente">← Précédent</a>
                            <?php endif; ?>
                            <?php $previousPage = 0; ?>
                            <?php foreach ($pageNumbers as $pageNumber): ?>
                                <?php if ($previousPage > 0 && $pageNumber - $previousPage > 1): ?>
                                    <span class="storefront-pagination-ellipsis" aria-hidden="true">…</span>
                                <?php endif; ?>
                                <?php if ($pageNumber === $currentPage): ?>
                                    <span class="is-current" aria-current="page"><?= $pageNumber ?></span>
                                <?php else: ?>
                                    <a href="/?page=<?= $pageNumber ?>"><?= $pageNumber ?></a>
                                <?php endif; ?>
                                <?php $previousPage = $pageNumber; ?>
                            <?php endforeach; ?>
                            <?php if ($currentPage < $totalPages): ?>
                                <a href="/?page=<?= $currentPage + 1 ?>" aria-label="Page suivante">Suivant →</a>
                            <?php endif; ?>
                        </nav>
                    <?php endif; ?>
                </section>

                <section class="storefront-category-panel storefront-products-panel" data-storefront-panel="products" aria-label="Produits" hidden>
                    <div class="storefront-list-heading">
                        <div>
                            <span class="storefront-section-kicker">La boutique AniMiaro</span>
                            <h3>Nos produits pour vos compagnons</h3>
                        </div>
                        <span class="storefront-list-count"><?= (int) $totalProducts ?> produit<?= $totalProducts === 1 ? '' : 's' ?></span>
                    </div>

                    <?php
                        $allProductsCount = array_sum(array_map('intval', array_column($productCategories, 'product_count')));
                        $productPageUrl = static function (int $pageNumber) use ($productCategoryId): string {
                            $query = [
                                'store_category' => 'products',
                                'product_page' => $pageNumber,
                            ];
                            if ($productCategoryId !== null) {
                                $query['product_category'] = $productCategoryId;
                            }

                            return '/?' . http_build_query($query) . '#shop';
                        };
                        $productDetailUrl = static function (int $productId) use ($productCategoryId, $currentProductPage): string {
                            $query = ['product_page' => $currentProductPage];
                            if ($productCategoryId !== null) {
                                $query['product_category'] = $productCategoryId;
                            }

                            return '/produits/' . $productId . '?' . http_build_query($query);
                        };
                        $cartReturnUrl = $productPageUrl($currentProductPage);
                    ?>
                    <?php if (!empty($productCategories)): ?>
                        <nav class="storefront-product-categories" aria-label="Filtrer les produits par catégorie">
                            <a
                                class="<?= $productCategoryId === null ? 'is-active' : '' ?>"
                                href="/?<?= $escape(http_build_query(['store_category' => 'products', 'product_page' => 1])) ?>#shop"
                                <?= $productCategoryId === null ? 'aria-current="page"' : '' ?>
                            >
                                Tous <span><?= (int) $allProductsCount ?></span>
                            </a>
                            <?php foreach ($productCategories as $category): ?>
                                <?php $categoryId = (int) $category['id']; ?>
                                <a
                                    class="<?= $productCategoryId === $categoryId ? 'is-active' : '' ?>"
                                    href="/?<?= $escape(http_build_query([
                                        'store_category' => 'products',
                                        'product_category' => $categoryId,
                                        'product_page' => 1,
                                    ])) ?>#shop"
                                    <?= $productCategoryId === $categoryId ? 'aria-current="page"' : '' ?>
                                >
                                    <?= $escape($category['name']) ?> <span><?= (int) $category['product_count'] ?></span>
                                </a>
                            <?php endforeach; ?>
                        </nav>
                    <?php endif; ?>

                    <?php if (!empty($products)): ?>
                        <div class="storefront-product-grid">
                            <?php foreach ($products as $product): ?>
                                <?php
                                    $productImage = !empty($product['image_path'])
                                        ? '/images/products/' . rawurlencode(basename((string) $product['image_path']))
                                        : null;
                                ?>
                                <article class="storefront-product-card">
                                    <a class="storefront-product-card-link" href="<?= $escape($productDetailUrl((int) $product['id'])) ?>">
                                        <div class="storefront-product-visual">
                                            <?php if ($productImage !== null): ?>
                                                <img src="<?= $escape($productImage) ?>" alt="<?= $escape($product['name']) ?>" loading="lazy">
                                            <?php else: ?>
                                                <span class="storefront-product-placeholder" aria-hidden="true">
                                                    <svg viewBox="0 0 24 24" fill="none"><path d="M4 8.5 12 4l8 4.5v7L12 20l-8-4.5v-7Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><path d="m4.5 8.75 7.5 4.5 7.5-4.5M12 13.25V20" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>
                                                </span>
                                            <?php endif; ?>
                                            <span class="storefront-product-label"><?= $escape($product['category_name']) ?></span>
                                        </div>
                                        <div class="storefront-product-content">
                                            <span class="storefront-service-tag">Pour leur bien-être</span>
                                            <h4><?= $escape($product['name']) ?></h4>
                                            <p><?= $escape($product['description'] ?: 'Un produit sélectionné pour le confort et la santé de votre compagnon.') ?></p>
                                            <div class="storefront-service-footer">
                                                <span class="storefront-service-price"><?= number_format((float) $product['price'], 0, ',', ' ') ?> <small>Ar</small></span>
                                                <span class="storefront-product-link">Voir le détail <b aria-hidden="true">→</b></span>
                                            </div>
                                        </div>
                                    </a>
                                    <?php if (!empty($currentUser) && ($currentUser['type'] ?? '') === 'client'): ?>
                                        <form method="POST" action="/panier/ajouter" class="storefront-add-form">
                                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                            <input type="hidden" name="return_to" value="<?= $escape($cartReturnUrl) ?>">
                                            <label for="product-quantity-<?= (int) $product['id'] ?>">Quantité</label>
                                            <input id="product-quantity-<?= (int) $product['id'] ?>" type="number" name="quantity" min="1" max="1000" value="1" required>
                                            <button type="submit">Ajouter au panier</button>
                                        </form>
                                    <?php else: ?>
                                        <a class="storefront-add-login" href="/login">Connectez-vous pour commander</a>
                                    <?php endif; ?>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="storefront-empty-state">
                            <span class="storefront-empty-mark" aria-hidden="true">+</span>
                            <h4>Aucun produit dans cette catégorie</h4>
                            <p>Choisissez une autre catégorie pour découvrir nos produits disponibles.</p>
                        </div>
                    <?php endif; ?>

                    <?php if ($totalProductPages > 1): ?>
                        <?php
                            $productPageNumbers = array_unique(array_merge(
                                [1],
                                range(max(1, $currentProductPage - 2), min($totalProductPages, $currentProductPage + 2)),
                                [$totalProductPages]
                            ));
                            sort($productPageNumbers);
                        ?>
                        <nav class="storefront-pagination" aria-label="Pagination des produits">
                            <?php if ($currentProductPage > 1): ?>
                                <a href="<?= $escape($productPageUrl($currentProductPage - 1)) ?>" aria-label="Page précédente">← Précédent</a>
                            <?php endif; ?>
                            <?php $previousProductPage = 0; ?>
                            <?php foreach ($productPageNumbers as $productPageNumber): ?>
                                <?php if ($previousProductPage > 0 && $productPageNumber - $previousProductPage > 1): ?>
                                    <span class="storefront-pagination-ellipsis" aria-hidden="true">…</span>
                                <?php endif; ?>
                                <?php if ($productPageNumber === $currentProductPage): ?>
                                    <span class="is-current" aria-current="page"><?= $productPageNumber ?></span>
                                <?php else: ?>
                                    <a href="<?= $escape($productPageUrl($productPageNumber)) ?>"><?= $productPageNumber ?></a>
                                <?php endif; ?>
                                <?php $previousProductPage = $productPageNumber; ?>
                            <?php endforeach; ?>
                            <?php if ($currentProductPage < $totalProductPages): ?>
                                <a href="<?= $escape($productPageUrl($currentProductPage + 1)) ?>" aria-label="Page suivante">Suivant →</a>
                            <?php endif; ?>
                        </nav>
                    <?php endif; ?>
                </section>
            </div>
        </section>

        <section class="storefront-cta" aria-labelledby="storefront-cta-title">
            <div>
                <span class="storefront-section-kicker">Toujours là pour eux</span>
                <h2 id="storefront-cta-title">Leur santé mérite toute notre attention.</h2>
                <p>Parlons ensemble des besoins de votre compagnon.</p>
            </div>
            <?php if (!empty($currentUser) && ($currentUser['type'] ?? '') === 'client'): ?>
                <a class="storefront-button storefront-button-primary" href="/rendez-vous/demander">Demander un rendez-vous <span aria-hidden="true">→</span></a>
            <?php elseif (empty($currentUser)): ?>
                <a class="storefront-button storefront-button-primary" href="/inscription">Rejoindre AniMiaro <span aria-hidden="true">→</span></a>
            <?php else: ?>
                <a class="storefront-button storefront-button-primary" href="#shop">Voir nos services <span aria-hidden="true">→</span></a>
            <?php endif; ?>
        </section>
    </main>

    <?php include __DIR__ . '/../partials/site-footer.php'; ?>
    <?php include __DIR__ . '/../partials/storefront-cart.php'; ?>
</body>
</html>
