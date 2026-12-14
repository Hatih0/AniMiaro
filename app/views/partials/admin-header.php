<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<header class="dashboard-header">
    <div class="header-content">
        <h1>AniMiaro — Administration</h1>
        <nav class="header-nav" aria-label="Navigation administrateur">
            <span class="user-info"><?= $escape($username) ?></span>
            <a class="btn btn-secondary btn-small" href="/">Site vitrine</a>
            <a class="btn btn-secondary btn-small" href="/profil">Mon profil</a>
            <a class="btn btn-secondary btn-small" href="/logout">Déconnexion</a>
        </nav>
    </div>
</header>
<nav class="admin-nav" aria-label="Navigation administration">
    <a href="/admin">Tableau de bord</a>
    <a href="/admin/clients">Clients</a>
    <a href="/admin/veterinaires">Vétérinaires</a>
    <a href="/admin/secretaires">Secrétaires</a>
    <a href="/admin/stagiaires">Stagiaires</a>
    <a href="/admin/rendez-vous">Rendez-vous</a>
    <a href="/admin/commandes">Commandes</a>
    <a href="/admin/factures">Factures</a>
    <a href="/admin/services">Services</a>
<<<<<<< HEAD
    <a href="/admin/archive">Archives</a>
=======
    <a href="/admin/produits">Produits</a>
>>>>>>> fitahiana3
</nav>
