<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$fieldError = static function (string $key) use ($fieldErrors, $escape): void { if (!empty($fieldErrors[$key])): ?><small class="field-error" role="alert"><?= $escape($fieldErrors[$key]) ?></small><?php endif; };
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer une facture — AniMiaro</title>
    <link rel="stylesheet" href="/css/style.css">
    <script src="/js/client-autocomplete.js" nonce="<?= $escape($csp_nonce ?? '') ?>" defer></script>
    <script src="/js/form-submit.js" defer></script>
</head>
<body>
    <div class="dashboard-container">
        <?php include __DIR__ . '/../partials/secretary-header.php'; ?>
        <main class="dashboard-main">
            <section class="animal-form-card" aria-labelledby="invoice-create-title">
                <header class="animal-form-header">
                    <h2 id="invoice-create-title">Créer une facture</h2>
                    <p>Choisissez le client, puis les services et produits à inclure. Les montants utilisent les prix enregistrés.</p>
                </header>
                <?php if (!empty($error)): ?>
                    <div class="alert alert-error" role="alert"><?= $escape($error) ?></div>
                <?php endif; ?>

                <?php if (empty($services) && empty($products)): ?>
                    <div class="alert alert-error" role="alert">
                        Aucun service ni produit n’est disponible.
                    </div>
                <?php else: ?>
                    <form method="POST" action="/secretaire/factures/ajouter" class="register-form" data-disable-on-submit>
                        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                        <div
                            class="form-group client-autocomplete"
                            data-client-autocomplete
                            data-search-url="/secretaire/clients/recherche"
                            data-create-url="/secretaire/clients/partiels"
                        >
                            <label for="client_search">Client</label>
                            <input
                                type="search"
                                id="client_search"
                                name="client_label"
                                value="<?= $escape($values['client_label']) ?>"
                                data-client-input
                                autocomplete="off"
                                maxlength="150"
                                placeholder="Rechercher un client par nom complet"
                                required
                            >
                            <input type="hidden" name="client_key" value="<?= $escape($values['client_key']) ?>" data-client-key>
                            <?php $fieldError('client_key'); ?>
                            <div class="client-autocomplete-results" data-client-results role="listbox" aria-label="Suggestions de clients" hidden></div>
                            <p class="client-autocomplete-status" data-client-status aria-live="polite">
                                <?php if (!empty($values['client_key'])): ?>Client sélectionné.<?php else: ?>Saisissez au moins deux caractères.<?php endif; ?>
                            </p>
                            <button class="btn btn-secondary btn-small" type="button" data-create-client hidden>Ajouter comme nouveau client non connecté</button>
                        </div>

<<<<<<< HEAD
                        <fieldset class="invoice-service-list">
                            <legend>Services à facturer</legend>
                            <?php $fieldError('service_ids'); ?>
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
                                        <?php if (!empty($fieldErrors['quantities'][$serviceId])): ?><small class="field-error" role="alert"><?= $escape($fieldErrors['quantities'][$serviceId]) ?></small><?php endif; ?>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </fieldset>
=======
                        <?php if (!empty($services)): ?>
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
                        <?php endif; ?>

                        <?php if (!empty($products)): ?>
                            <fieldset class="invoice-service-list">
                                <legend>Produits à facturer</legend>
                                <?php foreach ($products as $product): ?>
                                    <?php $productId = (string) $product['id']; ?>
                                    <label class="invoice-service-option">
                                        <span>
                                            <input type="checkbox" name="product_ids[]" value="<?= (int) $product['id'] ?>" <?= in_array($productId, $values['product_ids'], true) ? 'checked' : '' ?>>
                                            <?= $escape($product['name']) ?> — <?= number_format((float) $product['price'], 2, ',', ' ') ?> Ar
                                        </span>
                                        <span class="invoice-quantity">
                                            <span>Quantité</span>
                                            <input type="number" name="product_quantities[<?= (int) $product['id'] ?>]" min="1" max="1000" step="1" value="<?= $escape($values['product_quantities'][$productId] ?? '1') ?>" aria-label="Quantité de <?= $escape($product['name']) ?>">
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </fieldset>
                        <?php endif; ?>
>>>>>>> fitahiana3

                        <div class="animal-form-actions">
                            <button type="submit" class="btn btn-primary" data-submit-label="Création de la facture…">Créer la facture</button>
                            <a class="btn btn-secondary" href="/secretaire/factures">Annuler</a>
                        </div>
                    </form>
                <?php endif; ?>
            </section>
        </main>
    </div>
</body>
</html>
