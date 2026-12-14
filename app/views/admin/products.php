<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produits — Administration AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include __DIR__ . '/../partials/admin-header.php'; ?>
        <main class="dashboard-main">
            <div class="dashboard-content">
                <div class="page-header">
                    <div>
                        <h2>Gestion des produits</h2>
                        <p class="info-text">Les produits publiés apparaissent dans la boutique de la vitrine et peuvent être ajoutés aux factures.</p>
                    </div>
                    <a class="btn btn-primary" href="/admin/produits/ajouter">Ajouter un produit</a>
                </div>
                <?php if (!empty($successMessage)): ?>
                    <div class="alert alert-success" role="status"><?= $escape($successMessage) ?></div>
                <?php endif; ?>
                <?php if (!empty($errorMessage)): ?>
                    <div class="alert alert-error" role="alert"><?= $escape($errorMessage) ?></div>
                <?php endif; ?>
                <?php if (empty($products)): ?>
                    <div class="empty-state"><p>Aucun produit. Ajoutez-en un pour le proposer sur la vitrine.</p></div>
                <?php else: ?>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Produit</th>
                                    <th>Catégorie</th>
                                    <th>Description</th>
                                    <th>Prix</th>
                                    <th>Stock</th>
                                    <th>Publication</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $product): ?>
                                    <tr>
                                        <td><?= $escape($product['name']) ?></td>
                                        <td><?= $escape($product['category_name']) ?></td>
                                        <td><?= $escape($product['description'] ?? '—') ?></td>
                                        <td><?= number_format((float) $product['price'], 0, ',', ' ') ?> Ar</td>
                                        <td><?= (int) ($product['stock'] ?? 0) ?><?= (int) ($product['stock'] ?? 0) <= 5 ? ' — bas' : '' ?></td>
                                        <td>
                                            <span class="badge <?= (int) $product['is_published'] === 1 ? 'badge-success' : 'badge-secondary' ?>">
                                                <?= (int) $product['is_published'] === 1 ? 'Publié' : 'Non publié' ?>
                                            </span>
                                        </td>
                                        <td class="admin-actions">
                                            <a class="btn btn-secondary btn-small" href="/admin/produits/<?= (int) $product['id'] ?>/modifier">Modifier</a>
                                            <a class="btn btn-danger btn-small" href="/admin/produits/<?= (int) $product['id'] ?>/supprimer">Supprimer</a>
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
