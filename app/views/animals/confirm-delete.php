<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmer la suppression — AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
    <script src="/js/form-submit.js" defer></script>
</head>
<body>
    <div class="dashboard-container">
        <header class="dashboard-header">
            <div class="header-content">
                <h1>AniMiaro</h1>
                <nav class="header-nav" aria-label="Navigation client">
                    <span class="user-info">Bonjour, <?= $escape($username) ?></span>
                    <a class="btn btn-secondary btn-small" href="/?store_category=products#shop">Produits</a>
                    <a class="btn btn-secondary btn-small" href="/mes-animaux">Mes animaux</a>
                    <a class="btn btn-secondary btn-small" href="/profil">Mon profil</a>
                    <a class="btn btn-secondary btn-small" href="/logout">Déconnexion</a>
                </nav>
            </div>
        </header>

        <main class="dashboard-main">
            <section class="animal-form-card" aria-labelledby="delete-title">
                <header class="animal-form-header">
                    <h2 id="delete-title">Confirmer la suppression</h2>
                </header>

                <p class="animal-delete-warning">Archiver <strong><?= $escape($animal['name']) ?></strong> ? Il sera masqué de votre liste et pourra être restauré par l’administration.</p>
                <form method="POST" action="/mes-animaux/<?= (int) $animal['id'] ?>/supprimer" class="animal-form-actions">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <input type="hidden" name="mode" value="archive">
                    <button type="submit" class="btn btn-primary">Archiver</button>
                </form>
                <?php if (!$hasAppointments): ?>
                    <p class="animal-delete-warning">La suppression définitive ne peut pas être annulée.</p>
                    <form method="POST" action="/mes-animaux/<?= (int) $animal['id'] ?>/supprimer" class="animal-form-actions" data-confirm="Supprimer définitivement cet animal ? Cette action est irréversible.">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                        <input type="hidden" name="mode" value="permanent">
                        <button type="submit" class="btn btn-danger">Supprimer définitivement</button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-info" role="status">Cet animal a des rendez-vous associés; seule l’archive est possible pour préserver l’historique.</div>
                <?php endif; ?>
                <a class="btn btn-secondary" href="/mes-animaux">Annuler</a>
            </section>
        </main>
    </div>
</body>
</html>
