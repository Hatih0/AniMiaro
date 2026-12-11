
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
                <p>Découvrez notre accompagnement vétérinaire et les nouveautés à venir chez AniMiaro.</p>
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
                    <span class="storefront-category-copy"><strong>Produits</strong><small>Bientôt disponibles</small></span>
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
                    <div class="storefront-coming-soon">
                        <span class="storefront-coming-soon-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none"><path d="M4 8.5 12 4l8 4.5v7L12 20l-8-4.5v-7Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><path d="m4.5 8.75 7.5 4.5 7.5-4.5M12 13.25V20" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>
                        </span>
                        <span class="storefront-section-kicker">La boutique AniMiaro</span>
                        <h3>Nos produits arrivent bientôt</h3>
                        <p>Nous préparons une sélection de produits pour prendre soin de vos compagnons. Elle sera disponible prochainement.</p>
                        <span class="storefront-coming-soon-badge">Indisponible pour le moment</span>
                    </div>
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
</body>
</html>
