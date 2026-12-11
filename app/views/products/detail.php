<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$returnQuery = [
    'store_category' => 'products',
    'product_page' => (int) $returnPage,
];
if ($returnCategoryId !== null) {
    $returnQuery['product_category'] = (int) $returnCategoryId;
}
$returnUrl = '/?' . http_build_query($returnQuery) . '#shop';
$imagePath = !empty($product['image_path'])
    ? '/images/products/' . rawurlencode(basename((string) $product['image_path']))
    : null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $escape($product['name']) ?> — AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body class="service-detail-page">
    <?php include __DIR__ . '/../partials/site-header.php'; ?>

    <main class="service-detail-main">
        <article class="service-detail-card">
            <?php if ($imagePath !== null): ?>
                <img class="service-detail-image" src="<?= $escape($imagePath) ?>" alt="<?= $escape($product['name']) ?>">
            <?php else: ?>
                <div class="product-detail-placeholder" role="img" aria-label="Illustration du produit">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M4 8.5 12 4l8 4.5v7L12 20l-8-4.5v-7Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                        <path d="m4.5 8.75 7.5 4.5 7.5-4.5M12 13.25V20" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                    </svg>
                </div>
            <?php endif; ?>

            <span class="service-detail-kicker">AniMiaro · <?= $escape($product['category_name']) ?></span>
            <h1><?= $escape($product['name']) ?></h1>

            <h2 class="service-detail-label">Description</h2>
            <p class="service-detail-description">
                <?= nl2br($escape($product['description'] ?: 'Aucune description disponible.')) ?>
            </p>

            <div class="service-detail-bottom product-detail-bottom">
                <div class="product-detail-meta">
                    <div>
                        <span class="service-detail-label">Catégorie</span>
                        <p><?= $escape($product['category_name']) ?></p>
                    </div>
                    <div>
                        <span class="service-detail-label">Disponibilité</span>
                        <p class="product-detail-availability">Disponible à la clinique</p>
                    </div>
                </div>
                <div>
                    <span class="service-detail-label">Prix du produit</span>
                    <p class="service-detail-price"><?= number_format((float) $product['price'], 0, ',', ' ') ?> <small>Ar</small></p>
                </div>
                <a href="<?= $escape($returnUrl) ?>" class="service-detail-back">← Retour aux produits</a>
            </div>
        </article>
    </main>

    <?php include __DIR__ . '/../partials/site-footer.php'; ?>
</body>
</html>
