<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Services — Administration AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include __DIR__ . '/../partials/admin-header.php'; ?>
        <main class="dashboard-main">
            <div class="dashboard-content">
                <div class="page-header">
                    <div>
                        <h2>Gestion des services</h2>
                        <p class="info-text">Les services publiés apparaissent sur la vitrine et dans les demandes de rendez-vous.</p>
                    </div>
                    <a class="btn btn-primary" href="/admin/services/ajouter">Ajouter un service</a>
                </div>
                <?php if (!empty($successMessage)): ?>
                    <div class="alert alert-success" role="status"><?= $escape($successMessage) ?></div>
                <?php endif; ?>
                <?php if (!empty($errorMessage)): ?>
                    <div class="alert alert-error" role="alert"><?= $escape($errorMessage) ?></div>
                <?php endif; ?>
                <?php include __DIR__ . '/../partials/list-controls.php'; ?>
                <?php if (empty($services)): ?>
                    <div class="empty-state"><p><?= !empty($listState['q']) || !empty($listState['status']) || !empty($listState['category']) ? 'Aucun résultat ne correspond à vos critères.' : 'Aucun service. Ajoutez-en un pour l’afficher sur la vitrine.' ?></p></div>
                <?php else: ?>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Service</th>
                                    <th>Description</th>
                                    <th>Prix</th>
                                    <th>Publication</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($services as $service): ?>
                                    <tr>
                                        <td><?= $escape($service['name']) ?></td>
                                        <td><?= $escape($service['description'] ?? '—') ?></td>
                                        <td><?= number_format((float) $service['price'], 0, ',', ' ') ?> Ar</td>
                                        <td>
                                            <span class="badge <?= (int) $service['is_published'] === 1 ? 'badge-success' : 'badge-secondary' ?>">
                                                <?= (int) $service['is_published'] === 1 ? 'Publié' : 'Non publié' ?>
                                            </span>
                                        </td>
                                        <td class="admin-actions">
                                            <a class="btn btn-secondary btn-small" href="/admin/services/<?= (int) $service['id'] ?>/modifier">Modifier</a>
                                            <a class="btn btn-danger btn-small" href="/admin/services/<?= (int) $service['id'] ?>/supprimer">Supprimer</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
