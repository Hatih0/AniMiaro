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
</head>
<body>
    <div class="dashboard-container">
        <?php include __DIR__ . '/../partials/admin-header.php'; ?>
        <main class="dashboard-main">
            <section class="animal-form-card" aria-labelledby="delete-person-title">
                <header class="animal-form-header">
                    <h2 id="delete-person-title">Supprimer un <?= $escape(strtolower($roleLabel)) ?></h2>
                </header>
                <?php if ($hasAppointments): ?>
                    <div class="alert alert-error" role="alert">
                        <?= $escape($roleLabel) ?> <?= $escape($name) ?> a des rendez-vous associés. Sa suppression est bloquée afin de préserver l’historique.
                    </div>
                    <a class="btn btn-secondary" href="<?= $escape($returnUrl) ?>">Retour</a>
                <?php else: ?>
                    <p class="animal-delete-warning">
                        Voulez-vous vraiment supprimer le compte de <?= $escape(strtolower($roleLabel)) ?>
                        <strong><?= $escape($name) ?></strong> (@<?= $escape($person['username']) ?>) ?
                        Cette action est définitive.
                    </p>
                    <form method="POST" action="<?= $escape($action) ?>" class="animal-form-actions">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                        <button type="submit" class="btn btn-danger">Confirmer la suppression</button>
                        <a class="btn btn-secondary" href="<?= $escape($returnUrl) ?>">Annuler</a>
                    </form>
                <?php endif; ?>
            </section>
        </main>
    </div>
</body>
</html>
