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
                    <a class="btn btn-secondary btn-small" href="/logout">Déconnexion</a>
                </nav>
            </div>
        </header>

        <main class="dashboard-main">
            <section class="animal-form-card" aria-labelledby="delete-title">
                <header class="animal-form-header">
                    <h2 id="delete-title">Confirmer la suppression</h2>
                </header>

                <?php if ($hasAppointments): ?>
                    <div class="alert alert-error" role="alert">
                        <?= $escape($animal['name']) ?> a des rendez-vous associés. Sa suppression est bloquée pour préserver l’historique.
                    </div>
                    <a class="btn btn-secondary" href="/mes-animaux">Retour à mes animaux</a>
                <?php else: ?>
                    <p class="animal-delete-warning">
                        Voulez-vous vraiment supprimer <strong><?= $escape($animal['name']) ?></strong> ?
                        Cette action est définitive.
                    </p>
                    <form method="POST" action="/mes-animaux/<?= (int) $animal['id'] ?>/supprimer" class="animal-form-actions">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                        <button type="submit" class="btn btn-danger">Confirmer la suppression</button>
                        <a class="btn btn-secondary" href="/mes-animaux">Annuler</a>
                    </form>
                <?php endif; ?>
            </section>
        </main>
    </div>
</body>
</html>
