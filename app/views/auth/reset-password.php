<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouveau mot de passe - AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <main class="login-container">
        <section class="login-card">
            <header class="login-header"><h1>AniMiaro</h1><p>Nouveau mot de passe</p></header>
            <?php if (!empty($done)): ?>
                <div class="alert alert-success" role="status">Mot de passe modifié avec succès.</div>
                <div class="login-footer"><p><a href="/login">Se connecter</a></p></div>
            <?php else: ?>
                <?php if (!empty($error)): ?><div class="alert alert-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                <form method="post" action="/reinitialiser-mot-de-passe" class="login-form">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="form-group"><label for="password">Nouveau mot de passe</label><input id="password" type="password" name="password" minlength="8" autocomplete="new-password" required></div>
                    <button type="submit" class="btn btn-primary">Modifier le mot de passe</button>
                </form>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
