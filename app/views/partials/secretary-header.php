<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<header class="dashboard-header">
    <div class="header-content">
        <h1>AniMiaro — Espace secrétaire</h1>
        <nav class="header-nav" aria-label="Navigation secrétaire">
            <span class="user-info"><?= $escape($username) ?></span>
            <a class="btn btn-secondary btn-small" href="/">Site vitrine</a>
            <a class="btn btn-secondary btn-small" href="/profil">Mon profil</a>
            <a class="btn btn-secondary btn-small" href="/logout">Déconnexion</a>
        </nav>
    </div>
</header>
<nav class="admin-nav" aria-label="Navigation secrétaire">
    <a href="/secretaire/factures">Factures</a>
    <a href="/secretaire/factures/ajouter">Créer une facture</a>
    <a href="/secretaire/rendez-vous-a-facturer">Facturer les rendez-vous</a>
</nav>
