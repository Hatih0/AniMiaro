<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
    <script src="/js/form-submit.js" defer></script>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h1>AniMiaro</h1>
                <p>Espace client et administration</p>
            </div>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-error">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="/login" class="login-form" data-disable-on-submit>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="form-group">
                    <label for="username">Nom d'utilisateur</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        value="<?= htmlspecialchars($default_username ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Entrez votre nom d'utilisateur"
                        autocomplete="username"
                        maxlength="50"
                        aria-invalid="<?= !empty($fieldErrors['username']) ? 'true' : 'false' ?>"
                        aria-describedby="<?= !empty($fieldErrors['username']) ? 'username-error' : '' ?>"
                        required
                    >
                    <?php if (!empty($fieldErrors['username'])): ?><small id="username-error" class="field-error" role="alert"><?= htmlspecialchars($fieldErrors['username'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password"
                        placeholder="Entrez votre mot de passe"
                        autocomplete="current-password"
                        maxlength="72"
                        aria-invalid="<?= !empty($fieldErrors['password']) ? 'true' : 'false' ?>"
                        aria-describedby="<?= !empty($fieldErrors['password']) ? 'password-error' : '' ?>"
                        required
                    >
                    <?php if (!empty($fieldErrors['password'])): ?><small id="password-error" class="field-error" role="alert"><?= htmlspecialchars($fieldErrors['password'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary" data-submit-label="Connexion en cours…">
                    Se connecter
                </button>
            </form>

            <div class="login-footer">
                <p>Pas encore de compte ? <a href="/inscription">Créer un compte client</a></p>
            </div>
        </div>
    </div>
</body>
</html>
