
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nos services - AniMiaro</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f7fa;
            margin: 0;
            padding: 30px;
        }

        h1 {
            text-align: center;
            color: #263238;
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
    </style>
</head>

<body>

    <h1>Nos services vétérinaires</h1>

    <div class="services">

        <?php foreach ($services as $service): ?>

            <a class="card"
               href="/services/<?= (int) $service['id'] ?>">

                <h2>
                    <?= htmlspecialchars($service['name']) ?>
                </h2>

                <p>
                    <?= htmlspecialchars($service['description'] ?? '') ?>
                </p>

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

</body>
</html>
