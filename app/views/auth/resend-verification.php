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
            <div class="alert alert-success" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
            <div class="login-footer"><p><a href="/login">Retour à la connexion</a></p></div>
        </section>
    </main>
</body>
</html>
