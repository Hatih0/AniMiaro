<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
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
            <div class="dashboard-content">
                <div class="page-header">
                    <h2><?= $escape($title) ?></h2>
                    <span class="badge badge-primary"><?= count($people) ?> <?= $escape($roleLabel) ?></span>
                </div>
                <?php if (!empty($successMessage)): ?>
                    <div class="alert alert-success" role="status"><?= $escape($successMessage) ?></div>
                <?php endif; ?>
                <?php if (!empty($errorMessage)): ?>
                    <div class="alert alert-error" role="alert"><?= $escape($errorMessage) ?></div>
                <?php endif; ?>
                <?php if (empty($people)): ?>
                    <div class="empty-state"><p>Aucun compte dans cette catégorie.</p></div>
                <?php else: ?>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Nom</th>
                                    <th>Nom d’utilisateur</th>
                                    <th>E-mail</th>
                                    <th>Téléphone</th>
                                    <th>Inscription</th>
                                    <?php if (!empty($roleManagement)): ?><th>Rôle</th><?php endif; ?>
                                    <?php if (!empty($deletionBase)): ?><th>Action</th><?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($people as $person): ?>
                                    <?php $fullName = trim(($person['prenom'] ?? '') . ' ' . ($person['nom'] ?? '')); ?>
                                    <tr>
                                        <td><?= $escape($fullName !== '' ? $fullName : $person['username']) ?></td>
                                        <td><?= $escape($person['username']) ?></td>
                                        <td><?= $escape($person['email']) ?></td>
                                        <td><?= $escape($person['telephone'] ?? '—') ?></td>
                                        <td><?= $escape(date('d/m/Y', strtotime($person['created_at']))) ?></td>
                                        <?php if (!empty($roleManagement)): ?>
                                            <td>
                                                <form method="POST" action="/admin/personnes/<?= (int) $person['id'] ?>/role" class="inline-form">
                                                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                                    <select name="role" aria-label="Changer le rôle">
                                                        <option value="veterinaire">Vétérinaire</option>
                                                        <option value="secretaire">Secrétaire</option>
                                                        <option value="stagiaire">Stagiaire</option>
                                                    </select>
                                                    <button type="submit" class="btn btn-secondary btn-small">Changer</button>
                                                </form>
                                            </td>
                                        <?php endif; ?>
                                        <?php if (!empty($deletionBase)): ?>
                                            <td>
                                                <a class="btn btn-danger btn-small" href="<?= $escape($deletionBase . '/' . (int) $person['id'] . '/supprimer') ?>">Supprimer</a>
                                            </td>
                                        <?php endif; ?>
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
