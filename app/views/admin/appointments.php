<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$statusLabels = [
    'en_attente' => 'En attente',
    'planifie' => 'Planifié',
    'confirme' => 'Confirmé',
    'termine' => 'Terminé',
    'annule' => 'Annulé',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rendez-vous — Administration AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include __DIR__ . '/../partials/admin-header.php'; ?>
        <main class="dashboard-main">
            <div class="dashboard-content">
                <div class="page-header">
                    <h2>Tous les rendez-vous</h2>
                    <span class="badge badge-primary"><?= count($appointments) ?> rendez-vous</span>
                </div>
                <?php include __DIR__ . '/../partials/list-controls.php'; ?>
                <?php if (empty($appointments)): ?>
                    <div class="empty-state"><p><?= !empty($listState['q']) || !empty($listState['status']) || !empty($listState['start_date']) || !empty($listState['end_date']) ? 'Aucun résultat ne correspond à vos critères.' : 'Aucun rendez-vous enregistré.' ?></p></div>
                <?php else: ?>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Client</th>
                                    <th>Animal</th>
                                    <th>Service</th>
                                    <th>Vétérinaire</th>
                                    <th>Statut</th>
                                    <th>Motif</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($appointments as $appointment): ?>
                                    <?php
                                        $clientName = trim(($appointment['client_prenom'] ?? '') . ' ' . ($appointment['client_nom'] ?? ''));
                                        $vetName = trim(($appointment['veterinarian_prenom'] ?? '') . ' ' . ($appointment['veterinarian_nom'] ?? ''));
                                    ?>
                                    <tr>
                                        <td><?= $escape(date('d/m/Y H:i', strtotime($appointment['appointment_date']))) ?></td>
                                        <td><?= $escape($clientName !== '' ? $clientName : $appointment['client_username']) ?></td>
                                        <td><?= $escape($appointment['animal_name']) ?></td>
                                        <td><?= $escape($appointment['service_name']) ?></td>
                                        <td><?= $escape($vetName !== '' ? $vetName : ($appointment['veterinarian_username'] ?? 'Non assigné')) ?></td>
                                        <td><?= $escape($statusLabels[$appointment['status']] ?? $appointment['status']) ?></td>
                                        <td><?= $escape($appointment['motif'] ?? '—') ?></td>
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
