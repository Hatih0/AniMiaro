
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service introuvable — AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
</head>

<body class="theme-error-page">
    <?php include __DIR__ . '/../partials/site-header.php'; ?>
    <main class="theme-error-main">
        <section class="theme-error-card" aria-labelledby="service-error-title">
            <span class="theme-error-code">Erreur 404 · Service indisponible</span>
            <h1 id="service-error-title">Ce service est introuvable.</h1>
            <p>Il a peut-être été déplacé ou n’est plus disponible. Vous pouvez revenir à la liste de nos services.</p>
            <a class="btn btn-primary" href="/services">Retour aux services <span aria-hidden="true">→</span></a>
        </section>
    </main>
    <?php include __DIR__ . '/../partials/site-footer.php'; ?>

</body>
</html>
