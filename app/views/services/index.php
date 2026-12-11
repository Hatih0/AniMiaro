
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nos services - AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f7fa;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        h1 {
            text-align: center;
            color: #263238;
        }

        .site-main {
            flex: 1;
            width: 100%;
            padding: 30px;
        }

        .services {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            max-width: 1100px;
            margin: 30px auto;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
            text-decoration: none;
            color: #333;
            transition: transform 0.2s;
        }

        .card:hover {
            transform: translateY(-5px);
        }

        .card h2 {
            color: #16866a;
        }

        .price {
            font-weight: bold;
            color: #16866a;
            font-size: 20px;
        }

        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin: 0 auto 30px;
        }

        .pagination a,
        .pagination span {
            min-width: 40px;
            padding: 8px 12px;
            border-radius: 6px;
            text-align: center;
            text-decoration: none;
            color: #16866a;
            background: white;
        }

        .pagination a:hover,
        .pagination .current-page {
            color: white;
            background: #16866a;
        }

        .pagination .ellipsis {
            min-width: auto;
            padding: 8px 2px;
            background: transparent;
        }
    </style>
</head>

<body>

    <?php include __DIR__ . '/../partials/site-header.php'; ?>

    <main class="site-main">
        <h1>Nos services vétérinaires</h1>

        <div class="services">

            <?php foreach ($services as $service): ?>

                <a class="card"
                   href="/services/<?= (int) $service['id'] ?>">

                    <?php if (!empty($service['image_path'])): ?>
                        <img class="service-image" src="/images/services/<?= rawurlencode(basename($service['image_path'])) ?>" alt="<?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>
                    <h2><?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                    <p><?= htmlspecialchars($service['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="price">
                        <?= number_format((float) $service['price'], 0, ',', ' ') ?> Ar
                    </p>
                    <strong>Voir les détails →</strong>

                </a>

            <?php endforeach; ?>

            <?php if (empty($services)): ?>
                <p>Aucun service disponible.</p>
            <?php endif; ?>

        </div>

        <?php if ($totalPages > 1): ?>
            <?php
                $pageNumbers = array_unique(array_merge(
                    [1],
                    range(max(1, $currentPage - 2), min($totalPages, $currentPage + 2)),
                    [$totalPages]
                ));
                sort($pageNumbers);
            ?>
            <nav class="pagination" aria-label="Pagination des services">
                <?php if ($currentPage > 1): ?>
                    <a href="/?page=<?= $currentPage - 1 ?>" aria-label="Page précédente">Précédent</a>
                <?php endif; ?>

                <?php $previousPage = 0; ?>
                <?php foreach ($pageNumbers as $pageNumber): ?>
                    <?php if ($previousPage > 0 && $pageNumber - $previousPage > 1): ?>
                        <span class="ellipsis" aria-hidden="true">…</span>
                    <?php endif; ?>

                    <?php if ($pageNumber === $currentPage): ?>
                        <span class="current-page" aria-current="page"><?= $pageNumber ?></span>
                    <?php else: ?>
                        <a href="/?page=<?= $pageNumber ?>"><?= $pageNumber ?></a>
                    <?php endif; ?>
                    <?php $previousPage = $pageNumber; ?>
                <?php endforeach; ?>

                <?php if ($currentPage < $totalPages): ?>
                    <a href="/?page=<?= $currentPage + 1 ?>" aria-label="Page suivante">Suivant</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . '/../partials/site-footer.php'; ?>
</body>
</html>
