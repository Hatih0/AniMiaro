<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$selected = static fn (string $field, $id): string => (string) ($values[$field] ?? '') === (string) $id ? ' selected' : '';
$fieldError = static function (string $key) use ($fieldErrors, $escape): void { if (!empty($fieldErrors[$key])): ?><small class="field-error" id="<?= $escape($key) ?>-error" role="alert"><?= $escape($fieldErrors[$key]) ?></small><?php endif; };
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demander un rendez-vous — AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
    <script src="/js/form-submit.js" defer></script>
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
                    <a class="btn btn-secondary btn-small" href="/mes-animaux">Mes animaux</a>
                    <a class="btn btn-secondary btn-small" href="/profil">Mon profil</a>
                    <a class="btn btn-secondary btn-small" href="/logout">Déconnexion</a>
                </nav>
            </div>
        </header>

        <main class="dashboard-main">
            <section class="animal-form-card" aria-labelledby="request-title">
                <header class="animal-form-header">
                    <h2 id="request-title">Demander un rendez-vous</h2>
                    <p>Choisissez votre animal, un vétérinaire, un service et une date souhaitée. Le rendez-vous sera planifié après acceptation.</p>
                </header>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-error" role="alert"><?= $escape($error) ?></div>
                <?php endif; ?>

                <?php if (empty($animals)): ?>
                    <div class="alert alert-error" role="alert">Ajoutez d’abord un animal à votre compte pour demander un rendez-vous.</div>
                    <a class="btn btn-primary" href="/mes-animaux/ajouter">Ajouter un animal</a>
                <?php elseif (empty($veterinarians)): ?>
                    <div class="alert alert-error" role="alert">Aucun vétérinaire n’est disponible pour le moment.</div>
                    <a class="btn btn-secondary" href="/mes-rendez-vous">Retour à mes rendez-vous</a>
                <?php elseif (empty($services)): ?>
                    <div class="alert alert-error" role="alert">Aucun service n’est disponible pour le moment.</div>
                    <a class="btn btn-secondary" href="/mes-rendez-vous">Retour à mes rendez-vous</a>
                <?php else: ?>
                    <form method="POST" action="/rendez-vous/demander" class="register-form" data-disable-on-submit>
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                        <div class="register-fields">
                            <div class="form-group">
                                <label for="animal_id">Animal <span aria-hidden="true">*</span></label>
                                <select class="form-select" id="animal_id" name="animal_id" required>
                                    <option value="">Choisir un animal</option>
                                    <?php foreach ($animals as $animal): ?>
                                        <option value="<?= (int) $animal['id'] ?>"<?= $selected('animal_id', $animal['id']) ?>>
                                            <?= $escape($animal['name'] . ' — ' . $animal['species']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php $fieldError('animal_id'); ?>
                            </div>
                            <div class="form-group">
                                <label for="veterinarian_id">Vétérinaire <span aria-hidden="true">*</span></label>
                                <select class="form-select" id="veterinarian_id" name="veterinarian_id" required>
                                    <option value="">Choisir un vétérinaire</option>
                                    <?php foreach ($veterinarians as $veterinarian): ?>
                                        <?php $vetName = trim(($veterinarian['prenom'] ?? '') . ' ' . ($veterinarian['nom'] ?? '')); ?>
                                        <option value="<?= (int) $veterinarian['id'] ?>"<?= $selected('veterinarian_id', $veterinarian['id']) ?>>
                                            <?= $escape($vetName !== '' ? $vetName : $veterinarian['username']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php $fieldError('veterinarian_id'); ?>
                            </div>
                            <div class="form-group">
                                <label for="service_id">Service <span aria-hidden="true">*</span></label>
                                <select class="form-select" id="service_id" name="service_id" required>
                                    <option value="">Choisir un service</option>
                                    <?php foreach ($services as $service): ?>
                                        <option value="<?= (int) $service['id'] ?>"<?= $selected('service_id', $service['id']) ?>>
                                            <?= $escape($service['name'] . ' — ' . number_format((float) $service['price'], 0, ',', ' ') . ' Ar') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php $fieldError('service_id'); ?>
                            </div>
                            <div class="form-group">
                                <label for="appointment_date">Date et heure souhaitées <span aria-hidden="true">*</span></label>
                                <input type="datetime-local" id="appointment_date" name="appointment_date" value="<?= $escape($values['appointment_date']) ?>" min="<?= $escape($minAppointmentDateTime) ?>" required>
                                <?php $fieldError('appointment_date'); ?>
                            </div>
                            <div class="form-group">
                                <label for="motif">Motif de la demande</label>
                                <input id="motif" name="motif" value="<?= $escape($values['motif']) ?>" maxlength="500" placeholder="Facultatif">
                                <?php $fieldError('motif'); ?>
                            </div>
                        </div>

                        <div class="animal-form-actions">
                            <button type="submit" class="btn btn-primary" data-submit-label="Envoi de la demande…">Envoyer la demande</button>
                            <a class="btn btn-secondary" href="/mes-rendez-vous">Annuler</a>
                        </div>
                    </form>
                <?php endif; ?>
            </section>
        </main>
    </div>
</body>
</html>
