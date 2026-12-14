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
    <title>Demandes de rendez-vous — AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
    <script src="/js/form-submit.js" defer></script>
</head>
<body>
    <div class="dashboard-container">
        <header class="dashboard-header">
            <div class="header-content">
                <h1>AniMiaro</h1>
                <nav class="header-nav" aria-label="Navigation vétérinaire">
                    <span class="user-info">Bonjour, <?= $escape($username) ?></span>
                    <a class="btn btn-secondary btn-small" href="/">Site vitrine</a>
                    <a class="btn btn-secondary btn-small" href="/profil">Mon profil</a>
                    <a class="btn btn-secondary btn-small" href="/logout">Déconnexion</a>
                </nav>
            </div>
        </header>

        <main class="dashboard-main">
            <div class="dashboard-content">
                <div class="page-header">
                    <div>
                        <h2>Demandes de rendez-vous</h2>
                        <p class="info-text">Seules les demandes qui vous sont adressées sont affichées ici.</p>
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
                    <div class="empty-state"><p><?= !empty($listState['q']) || !empty($listState['status']) || !empty($listState['start_date']) || !empty($listState['end_date']) ? 'Aucun résultat ne correspond à vos critères.' : 'Vous n’avez pas encore reçu de demande de rendez-vous.' ?></p></div>
                <?php else: ?>
                    <div class="animal-grid">
                        <?php foreach ($appointments as $appointment): ?>
                            <?php $clientName = trim(($appointment['client_prenom'] ?? '') . ' ' . ($appointment['client_nom'] ?? '')); ?>
                            <article class="animal-card">
                                <h3><?= $escape($appointment['animal_name']) ?></h3>
                                <p class="animal-species"><?= $escape($appointment['animal_species']) ?> — <?= $escape($appointment['service_name']) ?></p>
                                <dl class="animal-details">
                                    <div>
                                        <dt>Client</dt>
                                        <dd><?= $escape($clientName !== '' ? $clientName : $appointment['client_username']) ?></dd>
                                    </div>
                                    <?php if (!empty($appointment['client_telephone'])): ?>
                                        <div>
                                            <dt>Téléphone</dt>
                                            <dd><?= $escape($appointment['client_telephone']) ?></dd>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <dt>Date souhaitée</dt>
                                        <dd><?= $escape(date('d/m/Y à H:i', strtotime($appointment['appointment_date']))) ?></dd>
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

                                <?php if ($appointment['status'] === 'en_attente'): ?>
                                    <form method="POST" action="/veterinaire/rendez-vous/<?= (int) $appointment['id'] ?>/accepter">
                                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                        <button type="submit" class="btn btn-primary">Accepter et planifier</button>
                                    </form>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
