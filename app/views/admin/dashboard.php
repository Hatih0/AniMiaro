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
$chartData = $analytics['daily'];
$chartWidth = 960;
$chartHeight = 340;
$chartLeft = 76;
$chartTop = 24;
$chartPlotWidth = 850;
$chartPlotHeight = 250;
$chartBaseline = $chartTop + $chartPlotHeight;
$chartMaximum = max(1, ...array_column($chartData, 'collected_revenue'));
$chartStep = $chartPlotWidth / max(1, count($chartData));
$chartBarWidth = max(1, min(18, $chartStep * 0.65));
$chartLabelEvery = max(1, (int) ceil(count($chartData) / 8));
$invoicePeriodUrl = '/admin/factures?start_date=' . rawurlencode($startDate)
    . '&end_date=' . rawurlencode($endDate);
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
                <?php if (!empty($alerts['low_stock']) || !empty($alerts['late_orders'])): ?>
                    <section class="admin-financials" aria-label="Alertes">
                        <h3>Alertes</h3>
                        <?php if (!empty($alerts['low_stock'])): ?>
                            <div class="alert alert-error" role="alert">
                                ⚠ Stock bas : <?= count($alerts['low_stock']) ?> produit<?= count($alerts['low_stock']) > 1 ? 's' : '' ?> ont 5 unités ou moins.
                                <a href="/admin/produits">Voir les produits</a>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($alerts['late_orders'])): ?>
                            <div class="alert alert-error" role="alert">
                                ⚠ Commandes en retard : <?= count($alerts['late_orders']) ?> commande<?= count($alerts['late_orders']) > 1 ? 's' : '' ?> validée<?= count($alerts['late_orders']) > 1 ? 's' : '' ?> depuis plus de 7 jours.
                                <a href="/admin/commandes?status=validated">Voir les commandes validées</a>
                            </div>
                        <?php endif; ?>
                    </section>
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
                    <h3>Activité des commandes</h3>
                    <div class="admin-summary-grid">
                        <a class="admin-summary-card" href="/admin/commandes">
                            <span>Commandes du jour</span>
                            <strong><?= (int) $analytics['orders_today'] ?></strong>
                            <span>Toutes les commandes de la liste →</span>
                        </a>
                        <a class="admin-summary-card" href="/admin/commandes">
                            <span>Commandes en attente de livraison</span>
                            <strong><?= (int) $analytics['pending_orders'] ?></strong>
                            <span>Commandes validées →</span>
                        </a>
                    </div>
                </section>
                <section class="admin-financials">
                    <h3>Finances</h3>
                    <div class="admin-summary-grid">
                        <a class="admin-summary-card" href="<?= $escape($invoicePeriodUrl) ?>">
                            <span>CA encaissé sur la période</span>
                            <strong><?= $formatAmount($analytics['period_revenue']) ?></strong>
                            <span>Factures du <?= $escape(date('d/m/Y', strtotime($startDate))) ?> au <?= $escape(date('d/m/Y', strtotime($endDate))) ?> →</span>
                        </a>
                        <a class="admin-summary-card" href="/admin/factures">
                            <span>CA encaissé total</span>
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
                <section class="admin-financials" aria-labelledby="admin-chart-heading">
                    <div class="page-header">
                        <div>
                            <h3 id="admin-chart-heading">Évolution du chiffre d’affaires encaissé</h3>
                            <p class="info-text">Le CA est regroupé par date de facture, comme les factures filtrées ci-dessous.</p>
                        </div>
                    </div>
                    <form method="GET" action="/admin" class="invoice-filters admin-dashboard-filters">
                        <div class="form-group">
                            <label for="dashboard_start_date">Du</label>
                            <input type="date" id="dashboard_start_date" name="start_date" value="<?= $escape($startDate) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="dashboard_end_date">Au</label>
                            <input type="date" id="dashboard_end_date" name="end_date" value="<?= $escape($endDate) ?>" required>
                        </div>
                        <div class="invoice-filter-actions">
                            <button class="btn btn-primary" type="submit">Appliquer</button>
                            <a class="btn btn-secondary" href="/admin">30 derniers jours</a>
                        </div>
                    </form>
                    <?php if (!empty($analyticsError)): ?>
                        <div class="alert alert-error" role="alert"><?= $escape($analyticsError) ?></div>
                    <?php endif; ?>
                    <?php if ((float) $analytics['period_revenue'] <= 0): ?>
                        <div class="empty-state"><p>Aucun paiement encaissé sur cette période.</p></div>
                    <?php else: ?>
                        <div class="dashboard-chart-container">
                            <svg class="dashboard-chart" viewBox="0 0 <?= $chartWidth ?> <?= $chartHeight ?>" role="img" aria-labelledby="dashboard-chart-title dashboard-chart-description">
                                <title id="dashboard-chart-title">CA encaissé par jour de facture</title>
                                <desc id="dashboard-chart-description">Graphique en colonnes du montant encaissé pour les factures émises du <?= $escape(date('d/m/Y', strtotime($startDate))) ?> au <?= $escape(date('d/m/Y', strtotime($endDate))) ?>.</desc>
                                <?php for ($tick = 0; $tick <= 4; $tick++): ?>
                                    <?php
                                    $tickValue = $chartMaximum * (4 - $tick) / 4;
                                    $tickY = $chartTop + ($chartPlotHeight * $tick / 4);
                                    ?>
                                    <line class="dashboard-chart-grid-line" x1="<?= $chartLeft ?>" y1="<?= $tickY ?>" x2="<?= $chartLeft + $chartPlotWidth ?>" y2="<?= $tickY ?>"></line>
                                    <text class="dashboard-chart-axis-label" x="<?= $chartLeft - 10 ?>" y="<?= $tickY + 4 ?>" text-anchor="end"><?= $escape(number_format($tickValue, 0, ',', ' ')) ?></text>
                                <?php endfor; ?>
                                <?php foreach ($chartData as $index => $point): ?>
                                    <?php
                                    $barHeight = ((float) $point['collected_revenue'] / $chartMaximum) * $chartPlotHeight;
                                    $barX = $chartLeft + ($index * $chartStep) + (($chartStep - $chartBarWidth) / 2);
                                    $barY = $chartBaseline - $barHeight;
                                    ?>
                                    <rect class="dashboard-chart-bar" x="<?= round($barX, 2) ?>" y="<?= round($barY, 2) ?>" width="<?= round($chartBarWidth, 2) ?>" height="<?= round($barHeight, 2) ?>" rx="2">
                                        <title><?= $escape(date('d/m/Y', strtotime($point['day'])) . ' : ' . $formatAmount($point['collected_revenue'])) ?></title>
                                    </rect>
                                    <?php if ($index % $chartLabelEvery === 0 || $index === count($chartData) - 1): ?>
                                        <text class="dashboard-chart-axis-label" x="<?= round($chartLeft + ($index * $chartStep) + ($chartStep / 2), 2) ?>" y="<?= $chartBaseline + 24 ?>" text-anchor="middle"><?= $escape(date('d/m', strtotime($point['day']))) ?></text>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </svg>
                        </div>
                    <?php endif; ?>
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
