<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$fullName = trim(($person['prenom'] ?? '') . ' ' . ($person['nom'] ?? ''));
$name = $fullName !== '' ? $fullName : $person['username'];
$action = $returnUrl . '/' . (int) $person['id'] . '/supprimer';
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
            <section class="animal-form-card" aria-labelledby="delete-person-title">
                <header class="animal-form-header">
                    <h2 id="delete-person-title">Supprimer un <?= $escape(strtolower($roleLabel)) ?></h2>
                </header>
                <p class="animal-delete-warning">Archiver le compte de <?= $escape(strtolower($roleLabel)) ?> <strong><?= $escape($name) ?></strong> (@<?= $escape($person['username']) ?>) ? Il sera masqué des listes et pourra être restauré.</p>
                <form method="POST" action="<?= $escape($action) ?>" class="animal-form-actions">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <input type="hidden" name="mode" value="archive">
                    <button type="submit" class="btn btn-primary">Archiver</button>
                </form>
                <?php if (!$hasReferences): ?>
                    <p class="animal-delete-warning">La suppression définitive efface le compte et ne peut pas être annulée.</p>
                    <form method="POST" action="<?= $escape($action) ?>" class="animal-form-actions" data-confirm="Supprimer définitivement ce compte ? Cette action est irréversible.">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                        <input type="hidden" name="mode" value="permanent">
                        <button type="submit" class="btn btn-danger">Supprimer définitivement</button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-info" role="status">Ce compte est lié à des rendez-vous, factures ou animaux; seule l’archive est possible pour préserver l’historique.</div>
                <?php endif; ?>
                <a class="btn btn-secondary" href="<?= $escape($returnUrl) ?>">Annuler</a>
            </section>
        </main>
    </div>
</body>
</html>
