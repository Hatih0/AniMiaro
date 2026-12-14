<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Corbeille — AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
<div class="dashboard-container">
    <?php include __DIR__ . '/../partials/admin-header.php'; ?>
    <main class="dashboard-main">
        <div class="dashboard-content">
            <div class="page-header"><h2>Corbeille</h2></div>
            <?php if (!empty($successMessage)): ?><div class="alert alert-success" role="status"><?= $escape($successMessage) ?></div><?php endif; ?>
            <?php if (!empty($errorMessage)): ?><div class="alert alert-error" role="alert"><?= $escape($errorMessage) ?></div><?php endif; ?>
            <?php if (empty($products) && empty($services)): ?>
                <div class="empty-state"><p>La corbeille est vide.</p></div>
            <?php else: ?>
                <div class="table-container">
                    <table class="data-table">
                        <thead><tr><th>Type</th><th>Nom</th><th>Supprimé le</th><th>Actions</th></tr></thead>
                        <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td>Produit</td><td><?= $escape($product['name']) ?></td>
                                <td><?= $escape(date('d/m/Y H:i', strtotime($product['deleted_at']))) ?></td>
                                <td>
                                    <form method="POST" action="/admin/corbeille/restaurer" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>"><input type="hidden" name="type" value="product"><input type="hidden" name="id" value="<?= (int) $product['id'] ?>"><button class="btn btn-secondary btn-small">Restaurer</button>
                                    </form>
                                    <form method="POST" action="/admin/corbeille/purger" class="inline-form" onsubmit="return confirm('Supprimer définitivement cet élément ?');">
                                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>"><input type="hidden" name="type" value="product"><input type="hidden" name="id" value="<?= (int) $product['id'] ?>"><button class="btn btn-danger btn-small">Supprimer définitivement</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php foreach ($services as $service): ?>
                            <tr>
                                <td>Service</td><td><?= $escape($service['name']) ?></td>
                                <td><?= $escape(date('d/m/Y H:i', strtotime($service['deleted_at']))) ?></td>
                                <td>
                                    <form method="POST" action="/admin/corbeille/restaurer" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>"><input type="hidden" name="type" value="service"><input type="hidden" name="id" value="<?= (int) $service['id'] ?>"><button class="btn btn-secondary btn-small">Restaurer</button>
                                    </form>
                                    <form method="POST" action="/admin/corbeille/purger" class="inline-form" onsubmit="return confirm('Supprimer définitivement cet élément ?');">
                                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>"><input type="hidden" name="type" value="service"><input type="hidden" name="id" value="<?= (int) $service['id'] ?>"><button class="btn btn-danger btn-small">Supprimer définitivement</button>
                                    </form>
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
