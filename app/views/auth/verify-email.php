<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérification e-mail - AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <main class="login-container">
        <section class="login-card">
            <header class="login-header"><h1>AniMiaro</h1><p>Vérification de l'adresse e-mail</p></header>
            <?php if ($verified): ?>
                <div class="alert alert-success" role="status">Adresse confirmée. Vous pouvez maintenant vous connecter.</div>
            <?php else: ?>
                <div class="alert alert-error" role="alert">Ce lien est invalide, expiré ou déjà utilisé.</div>
            <?php endif; ?>
            <div class="login-footer"><p><a href="/login">Aller à la connexion</a></p></div>
        </section>
    </main>
</body>
</html>
