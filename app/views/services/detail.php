
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?> — AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
</head>

<body class="service-detail-page">

    <?php include __DIR__ . '/../partials/site-header.php'; ?>

    <main class="service-detail-main">
        <article class="service-detail-card">
            <?php if (!empty($service['image_path'])): ?>
                <img class="service-detail-image" src="/images/services/<?= rawurlencode(basename($service['image_path'])) ?>" alt="<?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>
            <span class="service-detail-kicker">AniMiaro · Soins vétérinaires</span>
            <h1><?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?></h1>

            <h2 class="service-detail-label">Description</h2>
            <p class="service-detail-description">
                <?= nl2br(htmlspecialchars($service['description'] ?? 'Aucune description', ENT_QUOTES, 'UTF-8')) ?>
            </p>

            <div class="service-detail-bottom">
                <div>
                    <span class="service-detail-label">Prix du service</span>
                    <p class="service-detail-price"><?= number_format((float) $service['price'], 0, ',', ' ') ?> <small>Ar</small></p>
                </div>
                <a href="/services" class="service-detail-back">← Retour aux services</a>
            </div>
        </article>
    </main>

    <?php include __DIR__ . '/../partials/site-footer.php'; ?>

</body>
</html>
