<?php
$value = static fn (string $key): string => htmlspecialchars((string) ($values[$key] ?? ''), ENT_QUOTES, 'UTF-8');
$fieldError = static function (string $key) use ($fieldErrors): void { if (!empty($fieldErrors[$key])): ?><small class="field-error" id="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>-error" role="alert"><?= htmlspecialchars($fieldErrors[$key], ENT_QUOTES, 'UTF-8') ?></small><?php endif; };
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un compte — AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
    <script src="/js/form-submit.js" defer></script>
</head>
<body>
    <main class="register-container">
        <section class="register-card" aria-labelledby="register-title">
            <header class="register-header">
                <a class="register-brand" href="/">AniMiaro</a>
                <p>Créez votre espace client et prenez soin de vos compagnons.</p>
                <h1 id="register-title">Créer votre compte</h1>
                <p>Rejoignez notre clinique vétérinaire.</p>
            </header>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error" role="alert">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="/inscription" class="register-form" data-disable-on-submit>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="register-fields">
                    <div class="form-group">
                        <label for="prenom">Prénom</label>
                        <input id="prenom" name="prenom" value="<?= $value('prenom') ?>" autocomplete="given-name" maxlength="100">
                        <?php $fieldError('prenom'); ?>
                    </div>
                    <div class="form-group">
                        <label for="nom">Nom <span aria-hidden="true">*</span></label>
                        <input id="nom" name="nom" value="<?= $value('nom') ?>" autocomplete="family-name" maxlength="100" required>
                        <?php $fieldError('nom'); ?>
                    </div>
                    <div class="form-group">
                        <label for="username">Nom d’utilisateur <span aria-hidden="true">*</span></label>
                        <input id="username" name="username" value="<?= $value('username') ?>" autocomplete="username" maxlength="50" required>
                        <?php $fieldError('username'); ?>
                    </div>
                    <div class="form-group">
                        <label for="email">Adresse e-mail <span aria-hidden="true">*</span></label>
                        <input type="email" id="email" name="email" value="<?= $value('email') ?>" autocomplete="email" maxlength="254" required>
                        <?php $fieldError('email'); ?>
                    </div>
                    <div class="form-group">
                        <label for="telephone">Téléphone</label>
                        <input type="tel" id="telephone" name="telephone" value="<?= $value('telephone') ?>" autocomplete="tel" maxlength="30">
                        <?php $fieldError('telephone'); ?>
                    </div>
                    <div class="form-group">
                        <label for="adresse">Adresse</label>
                        <input id="adresse" name="adresse" value="<?= $value('adresse') ?>" autocomplete="street-address" maxlength="255">
                        <?php $fieldError('adresse'); ?>
                    </div>
                    <div class="form-group">
                        <label for="password">Mot de passe <span aria-hidden="true">*</span></label>
                        <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required aria-invalid="<?= !empty($fieldErrors['password']) ? 'true' : 'false' ?>" aria-describedby="<?= !empty($fieldErrors['password']) ? 'password-error' : '' ?>">
                        <small>8 à 72 caractères.</small>
                        <?php $fieldError('password'); ?>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirmer le mot de passe <span aria-hidden="true">*</span></label>
                        <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" minlength="8" maxlength="72" required aria-invalid="<?= !empty($fieldErrors['confirm_password']) ? 'true' : 'false' ?>" aria-describedby="<?= !empty($fieldErrors['confirm_password']) ? 'confirm_password-error' : '' ?>">
                        <?php $fieldError('confirm_password'); ?>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" data-submit-label="Création du compte…">Créer mon compte</button>
            </form>

            <footer class="register-footer">
                <p>Vous avez déjà un compte ? <a href="/login">Se connecter</a></p>
            </footer>
        </section>
    </main>
</body>
</html>
