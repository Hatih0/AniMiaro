<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Archives — AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
    <script src="/js/form-submit.js" defer></script>
</head>
<body>
    <div class="dashboard-container">
        <?php include __DIR__ . '/../partials/admin-header.php'; ?>
        <main class="dashboard-main">
            <section class="dashboard-section">
                <h2>Éléments archivés</h2>
                <p>Restaurez un élément pour le réactiver, ou supprimez-le définitivement s’il n’est lié à aucun historique.</p>
                <?php if (!empty($successMessage)): ?><div class="alert alert-success" role="status"><?= $escape($successMessage) ?></div><?php endif; ?>
                <?php if (!empty($errorMessage)): ?><div class="alert alert-error" role="alert"><?= $escape($errorMessage) ?></div><?php endif; ?>
                <?php include __DIR__ . '/../partials/list-controls.php'; ?>
                <div class="table-container">
                    <table class="data-table">
                        <thead><tr><th scope="col">Élément</th><th scope="col">Type</th><th scope="col">Archivé le</th><th scope="col">Actions</th></tr></thead>
                        <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?= $escape($item['label']) ?></td>
                                <td><?= $escape($item['category']) ?></td>
                                <td><?= $escape($item['deleted_at']) ?></td>
                                <td class="table-actions">
                                    <form method="POST" action="/admin/archive/<?= $escape($item['entity']) ?>/<?= (int) $item['id'] ?>/restaurer">
                                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                        <button type="submit" class="btn btn-secondary btn-small">Restaurer</button>
                                    </form>
                                    <?php if ($item['entity'] === 'user' && $item['category'] === 'admin'): ?>
                                        <span>Compte administrateur protégé</span>
                                    <?php else: ?>
                                        <form method="POST" action="/admin/archive/<?= $escape($item['entity']) ?>/<?= (int) $item['id'] ?>/supprimer" data-confirm="Suppression définitive irréversible. Continuer ?">
                                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                            <button type="submit" class="btn btn-danger btn-small">Supprimer définitivement</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$items): ?><tr><td colspan="4"><?= !empty($listState['q']) || !empty($listState['category']) || !empty($listState['start_date']) || !empty($listState['end_date']) ? 'Aucun résultat ne correspond à vos critères.' : 'Aucun élément archivé.' ?></td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
