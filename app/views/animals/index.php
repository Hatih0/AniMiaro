<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes animaux — AniMiaro</title>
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
                    <a class="btn btn-secondary btn-small" href="/mes-rendez-vous">Mes rendez-vous</a>
                    <a class="btn btn-secondary btn-small" href="/mes-commandes">Mes commandes</a>
                    <a class="btn btn-primary btn-small" href="/mes-animaux/ajouter">Ajouter un animal</a>
                    <a class="btn btn-secondary btn-small" href="/logout">Déconnexion</a>
                </nav>
            </div>
        </header>

        <main class="dashboard-main">
            <div class="dashboard-content">
                <div class="page-header">
                    <div>
                        <h2>Mes animaux</h2>
                        <p class="info-text">Consultez et mettez à jour les informations de vos compagnons.</p>
                    </div>
                    <div class="animal-form-actions">
                        <a class="btn btn-primary" href="/rendez-vous/demander">Demander un rendez-vous</a>
                        <a class="btn btn-secondary" href="/mes-animaux/ajouter">Ajouter un animal</a>
                    </div>
                </div>

                <?php if (!empty($successMessage)): ?>
                    <div class="alert alert-success" role="status"><?= $escape($successMessage) ?></div>
                <?php endif; ?>
                <?php if (!empty($errorMessage)): ?>
                    <div class="alert alert-error" role="alert"><?= $escape($errorMessage) ?></div>
                <?php endif; ?>

                <section class="admin-welcome" aria-label="Accès rapide à mon espace">
                    <h3>Mon espace</h3>
                    <p>Votre espace est disponible dès votre connexion, même avant votre première commande.</p>
                    <div class="animal-form-actions">
                        <a class="btn btn-primary" href="/mes-animaux/ajouter">Ajouter un animal</a>
                        <a class="btn btn-secondary" href="/rendez-vous/demander">Demander un rendez-vous</a>
                        <a class="btn btn-secondary" href="/mes-commandes"><?= count($orders) ?> commande<?= count($orders) > 1 ? 's' : '' ?></a>
                        <a class="btn btn-secondary" href="/mes-rendez-vous"><?= count($appointments) ?> rendez-vous</a>
                    </div>
                </section>

                <?php if (empty($animals)): ?>
                    <div class="empty-state">
                        <p>Vous n’avez pas encore ajouté d’animal.</p>
                        <a class="btn btn-primary" href="/mes-animaux/ajouter">Ajouter mon premier animal</a>
                    </div>
                <?php else: ?>
                    <div class="animal-grid">
                        <?php foreach ($animals as $animal): ?>
                            <?php
                                $sex = $animal['sexe'] === 'M'
                                    ? 'Mâle'
                                    : ($animal['sexe'] === 'F' ? 'Femelle' : ($animal['sexe'] ?? 'Non renseigné'));
                            ?>
                            <article class="animal-card">
                                <h3><?= $escape($animal['name']) ?></h3>
                                <p class="animal-species"><?= $escape($animal['species']) ?></p>
                                <dl class="animal-details">
                                    <div>
                                        <dt>Âge</dt>
                                        <dd><?= $animal['age'] === null ? 'Non renseigné' : $escape($animal['age'] . ' ans') ?></dd>
                                    </div>
                                    <div>
                                        <dt>Sexe</dt>
                                        <dd><?= $escape($sex) ?></dd>
                                    </div>
                                    <div>
                                        <dt>Poids</dt>
                                        <dd><?= $animal['poids'] === null ? 'Non renseigné' : $escape(number_format((float) $animal['poids'], 2, ',', ' ') . ' kg') ?></dd>
                                    </div>
                                </dl>
                                <a class="btn btn-secondary btn-small" href="/mes-animaux/<?= (int) $animal['id'] ?>/modifier">Modifier les informations</a>
                                <a class="btn btn-danger btn-small" href="/mes-animaux/<?= (int) $animal['id'] ?>/supprimer">Supprimer</a>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
