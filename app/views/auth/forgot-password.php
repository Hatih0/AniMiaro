<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mot de passe oublié - AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <main class="login-container">
        <section class="login-card">
            <header class="login-header">
                <h1>AniMiaro</h1>
                <p>Réinitialisation du mot de passe</p>
            </header>
            <?php if (!empty($message)): ?>
                <div class="alert alert-success" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <form method="post" action="/mot-de-passe-oublie" class="login-form">
                <div class="form-group">
                    <label for="email">Adresse e-mail</label>
                    <input id="email" name="email" type="email" autocomplete="email" required>
                </div>
                <button type="submit" class="btn btn-primary">Envoyer le lien</button>
            </form>
            <div class="login-footer"><p><a href="/login">Retour à la connexion</a></p></div>
        </section>
    </main>
</body>
</html>
