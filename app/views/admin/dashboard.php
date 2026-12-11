<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$formatAmount = static fn ($amount): string => number_format((float) $amount, 2, ',', ' ') . ' Ar';
$sections = [
    ['label' => 'Clients', 'count' => $counts['clients'], 'url' => '/admin/clients'],
    ['label' => 'Vétérinaires', 'count' => $counts['veterinarians'], 'url' => '/admin/veterinaires'],
    ['label' => 'Secrétaires', 'count' => $counts['secretaries'], 'url' => '/admin/secretaires'],
    ['label' => 'Stagiaires', 'count' => $counts['trainees'], 'url' => '/admin/stagiaires'],
    ['label' => 'Rendez-vous', 'count' => $counts['appointments'], 'url' => '/admin/rendez-vous'],
    ['label' => 'Services', 'count' => $counts['services'], 'url' => '/admin/services'],
    ['label' => 'Produits', 'count' => $counts['products'], 'url' => '/admin/produits'],
    ['label' => 'Commandes', 'count' => $counts['orders'], 'url' => '/admin/commandes'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration — AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include __DIR__ . '/../partials/admin-header.php'; ?>
        <main class="dashboard-main">
            <div class="dashboard-content">
                <h2>Tableau de bord</h2>
                <?php if (!empty($successMessage)): ?>
                    <div class="alert alert-success" role="status"><?= $escape($successMessage) ?></div>
                <?php endif; ?>
                <div class="admin-summary-grid">
                    <?php foreach ($sections as $section): ?>
                        <a class="admin-summary-card" href="<?= $escape($section['url']) ?>">
                            <span><?= $escape($section['label']) ?></span>
                            <strong><?= (int) $section['count'] ?></strong>
                            <span>Consulter →</span>
                        </a>
                    <?php endforeach; ?>
                </div>
                <section class="admin-financials">
                    <h3>Finances</h3>
                    <div class="admin-summary-grid">
                        <a class="admin-summary-card" href="/admin/factures">
                            <span>CA encaissé</span>
                            <strong><?= $formatAmount($financials['collected_revenue']) ?></strong>
                            <span>Consulter les factures →</span>
                        </a>
                        <a class="admin-summary-card" href="/admin/factures?payment_status=unpaid">
                            <span>Reste à payer</span>
                            <strong><?= $formatAmount($financials['outstanding_amount']) ?></strong>
                            <span>Consulter les factures non réglées →</span>
                        </a>
                    </div>
                </section>
                <section class="admin-welcome">
                    <h3>Gestion de la clinique</h3>
                    <p>Consultez les comptes et les rendez-vous, et gérez les services et produits de la clinique.</p>
                </section>
            </div>
        </main>
    </div>
</body>
</html>
