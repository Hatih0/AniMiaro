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
        <?php include __DIR__ . '/../partials/admin-header.php'; ?>
        <main class="dashboard-main">
            <section class="animal-form-card" aria-labelledby="delete-service-title">
                <header class="animal-form-header">
                    <h2 id="delete-service-title">Supprimer un service</h2>
                </header>
<<<<<<< HEAD
                <p class="animal-delete-warning">Archiver le service <strong><?= $escape($service['name']) ?></strong> ? Il sera masqué des listes et pourra être restauré.</p>
                <form method="POST" action="/admin/services/<?= (int) $service['id'] ?>/supprimer" class="animal-form-actions">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <input type="hidden" name="mode" value="archive">
                    <button type="submit" class="btn btn-primary">Archiver</button>
                </form>
                <?php if (!$hasReferences): ?>
                    <p class="animal-delete-warning">La suppression définitive ne peut pas être annulée.</p>
                    <form method="POST" action="/admin/services/<?= (int) $service['id'] ?>/supprimer" class="animal-form-actions" data-confirm="Supprimer définitivement ce service ? Cette action est irréversible.">
=======
                <?php if ($hasReferences): ?>
                    <div class="alert alert-error" role="alert">
                        Le service « <?= $escape($service['name']) ?> » est utilisé dans des rendez-vous ou des factures. Il ne peut pas être supprimé afin de préserver l’historique.
                    </div>
                    <a class="btn btn-secondary" href="/admin/services">Retour aux services</a>
                <?php else: ?>
                    <p class="animal-delete-warning">
                        Voulez-vous vraiment supprimer le service <strong><?= $escape($service['name']) ?></strong> ?
                        Cette action masque le service des listes et de la vitrine. L’historique des rendez-vous liés est conservé.
                    </p>
                    <form method="POST" action="/admin/services/<?= (int) $service['id'] ?>/supprimer" class="animal-form-actions">
>>>>>>> fitahiana3
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                        <input type="hidden" name="mode" value="permanent">
                        <button type="submit" class="btn btn-danger">Supprimer définitivement</button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-info" role="status">Ce service est utilisé dans des rendez-vous ou factures; seule l’archive est possible pour préserver l’historique.</div>
                <?php endif; ?>
                <a class="btn btn-secondary" href="/admin/services">Annuler</a>
            </section>
        </main>
    </div>
</body>
</html>
