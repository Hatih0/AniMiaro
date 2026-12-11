
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($service['name']) ?> - AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f7fa;
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .container {
            max-width: 650px;
            margin: 50px auto;
            background: white;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
        }

        h1 {
            color: #16866a;
        }

        .price {
            font-size: 25px;
            font-weight: bold;
            color: #16866a;
        }

        .back {
            display: inline-block;
            margin-top: 25px;
            color: #16866a;
            text-decoration: none;
        }
    </style>
</head>

<body>

    <?php include __DIR__ . '/../partials/site-header.php'; ?>

    <div class="container">

        <?php if (!empty($service['image_path'])): ?>
            <img class="service-detail-image" src="/images/services/<?= rawurlencode(basename($service['image_path'])) ?>" alt="<?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?>">
        <?php endif; ?>
        <h1><?= htmlspecialchars($service['name']) ?></h1>

        <h3>Description</h3>

        <p>
            <?= nl2br(htmlspecialchars($service['description'] ?? 'Aucune description')) ?>
        </p>

        <h3>Prix du service</h3>

        <p class="price">
            <?= number_format((float) $service['price'], 0, ',', ' ') ?> Ar
        </p>

        <a href="/services" class="back">
            ← Retour à la liste des services
        </a>

    </div>

    <?php include __DIR__ . '/../partials/site-footer.php'; ?>

</body>
</html>
