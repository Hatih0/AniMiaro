<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$currentUser = ['username' => $user['username'] ?? 'Utilisateur', 'type' => $user['type'] ?? 'client'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil — AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../partials/site-header.php'; ?>
    <main class="dashboard-main">
        <div class="dashboard-content">
            <section class="animal-form-card" aria-labelledby="profile-title">
                <header class="animal-form-header">
                    <h2 id="profile-title">Mon profil</h2>
                </header>
                <?php if (!empty($message)): ?>
                    <div class="alert alert-success" role="status"><?= $escape($message) ?></div>
                <?php endif; ?>
                <?php if (!empty($error)): ?>
                    <div class="alert alert-error" role="alert"><?= $escape($error) ?></div>
                <?php endif; ?>
                <p><strong>Adresse actuelle :</strong> <?= $escape($user['email']) ?></p>
                <?php if (!empty($user['pending_email'])): ?>
                    <p><strong>Adresse en attente :</strong> <?= $escape($user['pending_email']) ?></p>
                <?php endif; ?>
                <form method="POST" action="/profil/e-mail" class="login-form">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <div class="form-group">
                        <label for="email">Nouvelle adresse e-mail</label>
                        <input type="email" id="email" name="email" autocomplete="email" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Envoyer le lien de confirmation</button>
                </form>
            </section>
        </div>
    </main>
</body>
</html>
