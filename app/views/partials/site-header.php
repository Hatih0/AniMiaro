<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$roleLabels = [
    'admin' => 'Administrateur',
    'veterinaire' => 'Vétérinaire',
    'secretaire' => 'Secrétaire',
    'client' => 'Client',
];
$language = $_SESSION['language'] ?? 'fr';
if ($language === 'mg') {
    $roleLabels = [
        'admin' => 'Mpitantana',
        'veterinaire' => 'Mpitsabo biby',
        'secretaire' => 'Mpitan-tsoratra',
        'client' => 'Mpanjifa',
    ];
}
?>
<script src="/js/offline.js" defer></script>
<header class="site-header">
    <div class="site-header-content">
        <a class="site-brand" href="/">AniMiaro</a>
        <nav class="site-nav" aria-label="Navigation principale">
            <?php if (!empty($currentUser)): ?>
                <span class="site-welcome">
                    Bonjour, <?= $escape($currentUser['username']) ?>
                    <span class="site-role"><?= $escape($roleLabels[$currentUser['type']] ?? 'Utilisateur') ?></span>
                </span>
                <?php if ($currentUser['type'] === 'client'): ?>
                    <a class="site-button site-button-secondary" href="/profil">Mon profil</a>
                    <a class="site-button site-button-secondary" href="/?store_category=products#shop">Produits</a>
                    <a class="site-button" href="/mes-animaux">Mon espace</a>
                    <a class="site-button site-button-secondary" href="/mes-rendez-vous">Mes rendez-vous</a>
                    <a class="site-button site-button-secondary" href="/mes-commandes">Mes commandes</a>
                <?php elseif ($currentUser['type'] === 'veterinaire'): ?>
                    <a class="site-button" href="/veterinaire/rendez-vous">Demandes de rendez-vous</a>
                <?php elseif ($currentUser['type'] === 'admin'): ?>
                    <a class="site-button" href="/admin">Administration</a>
                <?php endif; ?>
                <a class="site-button site-button-secondary" href="/logout">Déconnexion</a>
            <?php else: ?>
                <a class="site-button site-button-secondary" href="/login">Se connecter</a>
                <a class="site-button" href="/inscription">Créer un compte</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
