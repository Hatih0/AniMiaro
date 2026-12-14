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
    <title>Mes rendez-vous — AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <header class="dashboard-header">
            <div class="header-content">
                <h1>AniMiaro</h1>
                <nav class="header-nav" aria-label="Navigation client">
                    <span class="user-info">Bonjour, <?= $escape($username) ?></span>
                    <a class="btn btn-secondary btn-small" href="/?store_category=products#shop">Produits</a>
                    <a class="btn btn-secondary btn-small" href="/mes-animaux">Mes animaux</a>
                    <a class="btn btn-secondary btn-small" href="/profil">Mon profil</a>
                    <a class="btn btn-primary btn-small" href="/rendez-vous/demander">Demander un rendez-vous</a>
                    <a class="btn btn-secondary btn-small" href="/logout">Déconnexion</a>
                </nav>
            </div>
        </header>

        <main class="dashboard-main">
            <div class="dashboard-content">
                <div class="page-header">
                    <div>
                        <h2>Mes rendez-vous</h2>
                        <p class="info-text">Suivez vos demandes et les rendez-vous planifiés.</p>
                    </div>
                    <a class="btn btn-primary" href="/rendez-vous/demander">Demander un rendez-vous</a>
                </div>

                <?php if (!empty($successMessage)): ?>
                    <div class="alert alert-success" role="status"><?= $escape($successMessage) ?></div>
                <?php endif; ?>
                <?php if (!empty($errorMessage)): ?>
                    <div class="alert alert-error" role="alert"><?= $escape($errorMessage) ?></div>
                <?php endif; ?>

                <?php include __DIR__ . '/../partials/list-controls.php'; ?>
                <?php if (empty($appointments)): ?>
                    <div class="empty-state">
                        <p><?= !empty($listState['q']) || !empty($listState['status']) || !empty($listState['start_date']) || !empty($listState['end_date']) ? 'Aucun résultat ne correspond à vos critères.' : 'Vous n’avez pas encore de rendez-vous.' ?></p>
                        <a class="btn btn-primary" href="/rendez-vous/demander">Faire une demande</a>
                    </div>
                <?php else: ?>
                    <div class="animal-grid">
                        <?php foreach ($appointments as $appointment): ?>
                            <?php $vetName = trim(($appointment['veterinarian_prenom'] ?? '') . ' ' . ($appointment['veterinarian_nom'] ?? '')); ?>
                            <article class="animal-card">
                                <h3><?= $escape($appointment['animal_name']) ?></h3>
                                <p class="animal-species"><?= $escape($appointment['service_name']) ?></p>
                                <dl class="animal-details">
                                    <div>
                                        <dt>Date demandée</dt>
                                        <dd><?= $escape(date('d/m/Y à H:i', strtotime($appointment['appointment_date']))) ?></dd>
                                    </div>
                                    <div>
                                        <dt>Vétérinaire</dt>
                                        <dd><?= $escape($vetName !== '' ? $vetName : 'Non assigné') ?></dd>
                                    </div>
                                    <div>
                                        <dt>Statut</dt>
                                        <dd><?= $escape($statusLabels[$appointment['status']] ?? $appointment['status']) ?></dd>
                                    </div>
                                    <?php if (!empty($appointment['motif'])): ?>
                                        <div>
                                            <dt>Motif</dt>
                                            <dd><?= $escape($appointment['motif']) ?></dd>
                                        </div>
                                    <?php endif; ?>
                                </dl>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
