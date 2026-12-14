<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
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

            <form method="POST" action="/login" class="login-form">
                <div class="form-group">
                    <label for="username">Nom d'utilisateur</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        value="<?= htmlspecialchars($default_username ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Entrez votre nom d'utilisateur"
                        autocomplete="username"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password"
                        value="<?= htmlspecialchars($default_password ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Entrez votre mot de passe"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary">
                    Se connecter
                </button>
            </form>

            <div class="login-footer">
                <p><a href="/mot-de-passe-oublie">Mot de passe oublié ?</a></p>
                <form method="post" action="/renvoyer-verification" class="login-form">
                    <div class="form-group">
                        <!-- <label for="resend-email">Adresse e-mail pour renvoyer le lien</label> -->
                        <input type="hidden" id="resend-email" name="email" autocomplete="email" required>
                    </div>
                    <!-- <button type="submit" class="btn btn-secondary">Renvoyer le lien de vérification</button> -->
                </form>
                <p>Pas encore de compte ? <a href="/inscription">Créer un compte client</a></p>
            </div>
        </div>
    </div>
</body>
</html>