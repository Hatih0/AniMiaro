<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$title = $isEditing ? 'Modifier le produit' : 'Ajouter un produit';
$action = $isEditing ? '/admin/produits/' . (int) $productId . '/modifier' : '/admin/produits/ajouter';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $escape($title) ?> — AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include __DIR__ . '/../partials/admin-header.php'; ?>
        <main class="dashboard-main">
            <section class="animal-form-card" aria-labelledby="product-form-title">
                <header class="animal-form-header">
                    <h2 id="product-form-title"><?= $escape($title) ?></h2>
                    <p>Les produits publiés sont visibles dans la boutique et disponibles pour la facturation.</p>
                </header>
                <?php if (!empty($error)): ?>
                    <div class="alert alert-error" role="alert"><?= $escape($error) ?></div>
                <?php endif; ?>
                <?php if (empty($categories)): ?>
                    <div class="alert alert-error" role="alert">Aucune catégorie n’est configurée. Impossible d’enregistrer un produit.</div>
                <?php endif; ?>
                <form method="POST" action="<?= $escape($action) ?>" class="register-form" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <div class="register-fields">
                        <div class="form-group">
                            <label for="name">Nom du produit</label>
                            <input id="name" name="name" value="<?= $escape($values['name']) ?>" maxlength="100" required>
                            <?php if ($errorField === 'name'): ?><small class="field-error"><?= $escape($error) ?></small><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="category_id">Catégorie</label>
                            <select id="category_id" name="category_id" required>
                                <option value="">Choisir une catégorie</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= (int) $category['id'] ?>" <?= (string) $category['id'] === $values['category_id'] ? 'selected' : '' ?>>
                                        <?= $escape($category['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($errorField === 'category_id'): ?><small class="field-error"><?= $escape($error) ?></small><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="price">Prix (Ar)</label>
                            <input type="number" id="price" name="price" value="<?= $escape($values['price']) ?>" min="0" step="0.01" required>
                            <?php if ($errorField === 'price'): ?><small class="field-error"><?= $escape($error) ?></small><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="stock">Stock disponible</label>
                            <input type="number" id="stock" name="stock" value="<?= $escape($values['stock'] ?? '0') ?>" min="0" step="1" required>
                            <?php if (($errorField ?? null) === 'stock'): ?><small class="field-error"><?= $escape($error) ?></small><?php endif; ?>
                        </div>
                        <div class="form-group admin-form-full">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" rows="5" maxlength="2000"><?= $escape($values['description']) ?></textarea>
                        </div>
                        <div class="form-group admin-form-full">
                            <label for="product_image">Photo du produit (JPEG, PNG ou WebP, 5 Mo maximum)</label>
                            <input class="file-input" type="file" id="product_image" name="product_image" accept="image/jpeg,image/png,image/webp">
                            <?php if (!empty($imagePath)): ?>
                                <img class="admin-service-preview" src="/images/products/<?= rawurlencode(basename($imagePath)) ?>" alt="Photo actuelle de <?= $escape($values['name']) ?>">
                                <small>Choisissez une nouvelle photo pour remplacer l’image actuelle.</small>
                            <?php endif; ?>
                        </div>
                        <div class="form-group admin-form-full">
                            <label class="admin-publish-option">
                                <input type="hidden" name="is_published" value="0">
                                <input type="checkbox" name="is_published" value="1" <?= $values['is_published'] === '1' ? 'checked' : '' ?>>
                                Publier ce produit dans la boutique de la vitrine
                            </label>
                        </div>
                    </div>
                    <div class="animal-form-actions">
                        <button type="submit" class="btn btn-primary" <?= empty($categories) ? 'disabled' : '' ?>><?= $isEditing ? 'Enregistrer' : 'Ajouter le produit' ?></button>
                        <a class="btn btn-secondary" href="/admin/produits">Annuler</a>
                    </div>
                </form>
            </section>
        </main>
    </div>
</body>
<script>
document.querySelectorAll('form').forEach(function (form) {
    form.addEventListener('submit', function () {
        var button = form.querySelector('button[type="submit"]');
        if (button) {
            button.disabled = true;
            button.textContent = 'Enregistrement...';
        }
    });
});
</script>
</html>
