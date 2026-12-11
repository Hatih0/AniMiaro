<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer une facture — AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include __DIR__ . '/../partials/secretary-header.php'; ?>
        <main class="dashboard-main">
            <section class="animal-form-card" aria-labelledby="invoice-create-title">
                <header class="animal-form-header">
                    <h2 id="invoice-create-title">Créer une facture</h2>
                    <p>Choisissez le client et les services facturés. Les montants sont calculés à partir des prix enregistrés.</p>
                </header>
                <?php if (!empty($error)): ?>
                    <div class="alert alert-error" role="alert"><?= $escape($error) ?></div>
                <?php endif; ?>

                <?php if (empty($clients) || empty($services)): ?>
                    <div class="alert alert-error" role="alert">
                        <?= empty($clients) ? 'Aucun client n’est disponible.' : 'Aucun service n’est disponible.' ?>
                    </div>
                <?php else: ?>
                    <form method="POST" action="/secretaire/factures/ajouter" class="register-form">
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                        <div class="form-group">
                            <label for="client_id">Client</label>
                            <select id="client_id" name="client_id" required>
                                <option value="">Choisir un client</option>
                                <?php foreach ($clients as $client): ?>
                                    <?php $clientName = trim(($client['prenom'] ?? '') . ' ' . ($client['nom'] ?? '')); ?>
                                    <option value="<?= (int) $client['id'] ?>" <?= (string) $values['client_id'] === (string) $client['id'] ? 'selected' : '' ?>>
                                        <?= $escape($clientName !== '' ? $clientName : $client['username']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <fieldset class="invoice-service-list">
                            <legend>Services à facturer</legend>
                            <?php foreach ($services as $service): ?>
                                <?php $serviceId = (string) $service['id']; ?>
                                <label class="invoice-service-option">
                                    <span>
                                        <input type="checkbox" name="service_ids[]" value="<?= (int) $service['id'] ?>" <?= in_array($serviceId, $values['service_ids'], true) ? 'checked' : '' ?>>
                                        <?= $escape($service['name']) ?> — <?= number_format((float) $service['price'], 2, ',', ' ') ?> Ar
                                    </span>
                                    <span class="invoice-quantity">
                                        <span>Quantité</span>
                                        <input type="number" name="quantities[<?= (int) $service['id'] ?>]" min="1" max="1000" step="1" value="<?= $escape($values['quantities'][$serviceId] ?? '1') ?>" aria-label="Quantité de <?= $escape($service['name']) ?>">
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </fieldset>

                        <div class="animal-form-actions">
                            <button type="submit" class="btn btn-primary">Créer la facture</button>
                            <a class="btn btn-secondary" href="/secretaire/factures">Annuler</a>
                        </div>
                    </form>
                <?php endif; ?>
            </section>
        </main>
    </div>
</body>
</html>
