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
        <?php include __DIR__ . '/../partials/admin-header.php'; ?>
        <main class="dashboard-main">
            <section class="animal-form-card" aria-labelledby="delete-product-title">
                <header class="animal-form-header">
                    <h2 id="delete-product-title">Supprimer un produit</h2>
                </header>
                <?php if ($hasReferences): ?>
                    <div class="alert alert-error" role="alert">
                        Le produit « <?= $escape($product['name']) ?> » figure dans une commande ou une facture. Il ne peut pas être supprimé afin de préserver l’historique.
                    </div>
                    <a class="btn btn-secondary" href="/admin/produits">Retour aux produits</a>
                <?php else: ?>
                    <p class="animal-delete-warning">
                        Voulez-vous vraiment supprimer le produit <strong><?= $escape($product['name']) ?></strong> ?
                        Cette action masque le produit des listes et de la boutique. L’historique des commandes liées est conservé.
                    </p>
                    <form method="POST" action="/admin/produits/<?= (int) $product['id'] ?>/supprimer" class="animal-form-actions">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                        <button type="submit" class="btn btn-danger">Confirmer la suppression</button>
                        <a class="btn btn-secondary" href="/admin/produits">Annuler</a>
                    </form>
                <?php endif; ?>
            </section>
        </main>
    </div>
</body>
</html>
