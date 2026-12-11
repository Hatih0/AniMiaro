<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$title = $isEditing ? 'Modifier un animal' : 'Ajouter un animal';
$action = $isEditing ? '/mes-animaux/' . (int) $animalId . '/modifier' : '/mes-animaux/ajouter';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $escape($title) ?> — AniMiaro</title>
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
                    <a class="btn btn-secondary btn-small" href="/logout">Déconnexion</a>
                </nav>
            </div>
        </header>

        <main class="dashboard-main">
            <section class="animal-form-card" aria-labelledby="animal-form-title">
                <header class="animal-form-header">
                    <h2 id="animal-form-title"><?= $escape($title) ?></h2>
                    <p>Renseignez les informations de votre compagnon.</p>
                </header>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-error" role="alert"><?= $escape($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="<?= $escape($action) ?>" class="register-form">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <div class="register-fields">
                        <div class="form-group">
                            <label for="name">Nom <span aria-hidden="true">*</span></label>
                            <input id="name" name="name" value="<?= $escape($values['name']) ?>" maxlength="100" required>
                        </div>
                        <div class="form-group">
                            <label for="species">Espèce <span aria-hidden="true">*</span></label>
                            <input id="species" name="species" value="<?= $escape($values['species']) ?>" maxlength="100" placeholder="Chien, chat, lapin…" required>
                        </div>
                        <div class="form-group">
                            <label for="age">Âge (années)</label>
                            <input type="number" id="age" name="age" value="<?= $escape($values['age']) ?>" min="0" step="1">
                        </div>
                        <div class="form-group">
                            <label for="sexe">Sexe</label>
                            <input id="sexe" name="sexe" value="<?= $escape($values['sexe']) ?>" maxlength="20" placeholder="Mâle, femelle…">
                        </div>
                        <div class="form-group">
                            <label for="poids">Poids (kg)</label>
                            <input type="number" id="poids" name="poids" value="<?= $escape($values['poids']) ?>" min="0" step="0.01">
                        </div>
                    </div>

                    <div class="animal-form-actions">
                        <button type="submit" class="btn btn-primary"><?= $isEditing ? 'Enregistrer les modifications' : 'Ajouter l’animal' ?></button>
                        <a class="btn btn-secondary" href="/mes-animaux">Annuler</a>
                    </div>
                </form>
            </section>
        </main>
    </div>
</body>
</html>
