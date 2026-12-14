<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$title = $isEditing ? 'Modifier le service' : 'Ajouter un service';
$action = $isEditing ? '/admin/services/' . (int) $serviceId . '/modifier' : '/admin/services/ajouter';
$fieldError = static function (string $key) use ($fieldErrors, $escape): void { if (!empty($fieldErrors[$key])): ?><small class="field-error" id="<?= $escape($key) ?>-error" role="alert"><?= $escape($fieldErrors[$key]) ?></small><?php endif; };
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $escape($title) ?> — AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
    <script src="/js/form-submit.js" defer></script>
</head>
<body>
    <div class="dashboard-container">
        <?php include __DIR__ . '/../partials/admin-header.php'; ?>
        <main class="dashboard-main">
            <section class="animal-form-card" aria-labelledby="service-form-title">
                <header class="animal-form-header">
                    <h2 id="service-form-title"><?= $escape($title) ?></h2>
                    <p>Choisissez si le service doit être publié sur la vitrine.</p>
                </header>
                <?php if (!empty($error)): ?>
                    <div class="alert alert-error" role="alert"><?= $escape($error) ?></div>
                <?php endif; ?>
                <form method="POST" action="<?= $escape($action) ?>" class="register-form" enctype="multipart/form-data" data-disable-on-submit>
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <div class="register-fields">
                        <div class="form-group">
                            <label for="name">Nom du service</label>
                            <input id="name" name="name" value="<?= $escape($values['name']) ?>" maxlength="100" required>
                            <?php $fieldError('name'); ?>
                        </div>
                        <div class="form-group">
                            <label for="price">Prix (Ar)</label>
                            <input type="number" id="price" name="price" value="<?= $escape($values['price']) ?>" min="0" max="1000000000" step="0.01" required>
                            <?php $fieldError('price'); ?>
                        </div>
                        <div class="form-group admin-form-full">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" rows="5" maxlength="2000"><?= $escape($values['description']) ?></textarea>
                            <?php $fieldError('description'); ?>
                        </div>
                        <div class="form-group admin-form-full">
                            <label for="service_image">Photo du service (JPEG, PNG ou WebP, 5 Mo maximum)</label>
                            <input class="file-input" type="file" id="service_image" name="service_image" accept="image/jpeg,image/png,image/webp">
                            <?php $fieldError('service_image'); ?>
                            <?php if (!empty($imagePath)): ?>
                                <img class="admin-service-preview" src="/images/services/<?= rawurlencode(basename($imagePath)) ?>" alt="Photo actuelle de <?= $escape($values['name']) ?>">
                                <small>Choisissez une nouvelle photo pour remplacer l’image actuelle.</small>
                            <?php endif; ?>
                        </div>
                        <div class="form-group admin-form-full">
                            <label class="admin-publish-option">
                                <input type="hidden" name="is_published" value="0">
                                <input type="checkbox" name="is_published" value="1" <?= $values['is_published'] === '1' ? 'checked' : '' ?>>
                                Publier ce service sur la vitrine et le proposer aux rendez-vous
                            </label>
                        </div>
                    </div>
                    <div class="animal-form-actions">
                        <button type="submit" class="btn btn-primary" data-submit-label="Enregistrement…"><?= $isEditing ? 'Enregistrer' : 'Ajouter le service' ?></button>
                        <a class="btn btn-secondary" href="/admin/services">Annuler</a>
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
