<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produit introuvable — AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body class="theme-error-page">
    <?php include __DIR__ . '/../partials/site-header.php'; ?>
    <main class="theme-error-main">
        <section class="theme-error-card" aria-labelledby="product-error-title">
            <span class="theme-error-code">Erreur 404 · Produit indisponible</span>
            <h1 id="product-error-title">Ce produit est introuvable.</h1>
            <p>Il a peut-être été retiré de la boutique. Vous pouvez revenir à la liste de nos produits.</p>
            <a class="btn btn-primary" href="/?store_category=products#shop">Retour aux produits <span aria-hidden="true">→</span></a>
        </section>
    </main>
    <?php include __DIR__ . '/../partials/site-footer.php'; ?>
</body>
</html>
