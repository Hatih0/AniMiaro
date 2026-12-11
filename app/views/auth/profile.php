<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$roleNames = ['admin' => 'Administrateur', 'veterinaire' => 'Vétérinaire', 'secretaire' => 'Secrétaire', 'client' => 'Client'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon profil — AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <header class="dashboard-header">
            <div class="header-content">
                <h1>AniMiaro — Mon profil</h1>
                <nav class="header-nav" aria-label="Navigation du profil">
                    <span class="user-info"><?= $escape($profile['username']) ?> · <?= $escape($roleNames[$profile['type']] ?? 'Utilisateur') ?></span>
                    <?php if ($profile['type'] === 'admin'): ?><a class="btn btn-secondary btn-small" href="/admin">Administration</a>
                    <?php elseif ($profile['type'] === 'secretaire'): ?><a class="btn btn-secondary btn-small" href="/secretaire/factures">Facturation</a>
                    <?php elseif ($profile['type'] === 'veterinaire'): ?><a class="btn btn-secondary btn-small" href="/veterinaire/rendez-vous">Mes rendez-vous</a>
                    <?php elseif ($profile['type'] === 'client'): ?><a class="btn btn-secondary btn-small" href="/mes-animaux">Mon espace</a><?php endif; ?>
                    <a class="btn btn-secondary btn-small" href="/">Site vitrine</a>
                    <a class="btn btn-secondary btn-small" href="/logout">Déconnexion</a>
                </nav>
            </div>
        </header>
        <main class="dashboard-main">
            <div class="dashboard-content profile-page">
                <div class="page-header"><div><h2>Profil et paramètres</h2><p class="info-text">Modifiez vos coordonnées et sécurisez votre accès.</p></div></div>
                <?php if (!empty($successMessage)): ?><div class="alert alert-success" role="status"><?= $escape($successMessage) ?></div><?php endif; ?>
                <?php if (!empty($errorMessage)): ?><div class="alert alert-error" role="alert"><?= $escape($errorMessage) ?></div><?php endif; ?>

                <section class="animal-form-card" aria-labelledby="profile-info-title">
                    <header class="animal-form-header"><h3 id="profile-info-title">Informations personnelles</h3></header>
                    <form method="POST" action="/profil/informations" class="register-form">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                        <div class="register-fields">
                            <div class="form-group"><label for="profile-name">Nom</label><input id="profile-name" name="nom" value="<?= $escape($profile['nom']) ?>" maxlength="100" autocomplete="family-name" required></div>
                            <div class="form-group"><label for="profile-email">Adresse e-mail</label><input id="profile-email" type="email" name="email" value="<?= $escape($profile['email']) ?>" maxlength="254" autocomplete="email" required></div>
                        </div>
                        <p class="info-text">Nom d’utilisateur : <?= $escape($profile['username']) ?></p>
                        <button class="btn btn-primary" type="submit">Enregistrer les coordonnées</button>
                    </form>
                </section>

                <section class="animal-form-card" aria-labelledby="profile-password-title">
                    <header class="animal-form-header"><h3 id="profile-password-title">Changer le mot de passe</h3></header>
                    <form method="POST" action="/profil/mot-de-passe" class="register-form">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                        <div class="register-fields">
                            <div class="form-group"><label for="current-password">Ancien mot de passe</label><input id="current-password" type="password" name="current_password" autocomplete="current-password" required></div>
                            <div class="form-group"><label for="new-password">Nouveau mot de passe</label><input id="new-password" type="password" name="new_password" minlength="8" autocomplete="new-password" required><small>8 caractères minimum.</small></div>
                            <div class="form-group"><label for="confirm-password">Confirmer le nouveau mot de passe</label><input id="confirm-password" type="password" name="confirm_password" minlength="8" autocomplete="new-password" required></div>
                        </div>
                        <button class="btn btn-primary" type="submit">Changer le mot de passe</button>
                    </form>
                </section>
            </div>
        </main>
    </div>
</body>
</html>
