<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rendez-vous à facturer — AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
    <script src="/js/form-submit.js" defer></script>
</head>
<body>
    <div class="dashboard-container">
        <?php include __DIR__ . '/../partials/secretary-header.php'; ?>
        <main class="dashboard-main">
            <div class="dashboard-content">
                <div class="page-header">
                    <div>
                        <h2>Rendez-vous à facturer</h2>
                        <p class="info-text">Seuls les rendez-vous terminés et non facturés sont affichés.</p>
                    </div>
                </div>
                <?php if (!empty($successMessage)): ?>
                    <div class="alert alert-success" role="status"><?= $escape($successMessage) ?></div>
                <?php endif; ?>
                <?php if (!empty($errorMessage)): ?>
                    <div class="alert alert-error" role="alert"><?= $escape($errorMessage) ?></div>
                <?php endif; ?>

                <?php include __DIR__ . '/../partials/list-controls.php'; ?>
                <?php if (empty($appointments)): ?>
                    <div class="empty-state"><p><?= !empty($listState['q']) || !empty($listState['category']) || !empty($listState['start_date']) || !empty($listState['end_date']) ? 'Aucun résultat ne correspond à vos critères.' : 'Aucun rendez-vous terminé ne reste à facturer.' ?></p></div>
                <?php else: ?>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Date du rendez-vous</th>
                                    <th>Client</th>
                                    <th>Animal</th>
                                    <th>Service</th>
                                    <th>Prix</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($appointments as $appointment): ?>
                                    <tr>
                                        <td><?= $escape(date('d/m/Y à H:i', strtotime($appointment['appointment_date']))) ?></td>
                                        <td><?= $escape($appointment['client_name']) ?></td>
                                        <td><?= $escape($appointment['animal_name']) ?></td>
                                        <td><?= $escape($appointment['service_name']) ?></td>
                                        <td><?= number_format((float) $appointment['price'], 2, ',', ' ') ?> Ar</td>
                                        <td>
                                            <form method="POST" action="/secretaire/rendez-vous/<?= (int) $appointment['id'] ?>/facturer">
                                                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                                <button class="btn btn-primary btn-small" type="submit">Créer la facture</button>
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
