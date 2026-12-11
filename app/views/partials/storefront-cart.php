<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$cartItems = $cartOrder['items'] ?? [];
$cartCount = array_sum(array_map(static function (array $item): int {
    return (int) $item['quantity'];
}, $cartItems));
$cartReturnUrl = $cartReturnUrl ?? '/';
?>
<?php if (!empty($currentUser) && ($currentUser['type'] ?? '') === 'client'): ?>
    <details class="storefront-cart">
        <summary class="storefront-cart-bubble" aria-label="Ouvrir mon panier">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M3.5 4h2l2.1 11.1a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.4L21 8H7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="10" cy="20" r="1.25" fill="currentColor"/>
                <circle cx="18" cy="20" r="1.25" fill="currentColor"/>
            </svg>
            <span class="storefront-cart-count" aria-label="<?= $cartCount ?> article<?= $cartCount === 1 ? '' : 's' ?>"><?= $cartCount ?></span>
        </summary>
        <section class="storefront-cart-panel" aria-label="Mon panier">
            <header class="storefront-cart-heading">
                <div>
                    <span class="storefront-section-kicker">AniMiaro</span>
                    <h2>Mon panier</h2>
                </div>
                <span><?= count($cartItems) ?> produit<?= count($cartItems) === 1 ? '' : 's' ?></span>
            </header>
            <?php if (!empty($cartSuccessMessage)): ?>
                <div class="alert alert-success" role="status"><?= $escape($cartSuccessMessage) ?></div>
            <?php endif; ?>
            <?php if (!empty($cartErrorMessage)): ?>
                <div class="alert alert-error" role="alert"><?= $escape($cartErrorMessage) ?></div>
            <?php endif; ?>
            <?php if ($cartItems === []): ?>
                <p class="storefront-cart-empty">Votre panier est vide. Parcourez les produits pour commencer.</p>
            <?php else: ?>
                <ul class="storefront-cart-items">
                    <?php foreach ($cartItems as $item): ?>
                        <li class="storefront-cart-item">
                            <div class="storefront-cart-item-info">
                                <strong><?= $escape($item['product_name']) ?></strong>
                                <span><?= number_format((float) $item['unit_price'], 0, ',', ' ') ?> Ar l’unité</span>
                            </div>
                            <div class="storefront-cart-item-actions">
                                <form method="POST" action="/panier/ligne/modifier" class="storefront-cart-quantity">
                                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                    <input type="hidden" name="line_id" value="<?= (int) $item['id'] ?>">
                                    <input type="hidden" name="return_to" value="<?= $escape($cartReturnUrl) ?>">
                                    <label class="sr-only" for="cart-quantity-<?= (int) $item['id'] ?>">Quantité de <?= $escape($item['product_name']) ?></label>
                                    <input id="cart-quantity-<?= (int) $item['id'] ?>" type="number" name="quantity" min="1" max="1000" value="<?= (int) $item['quantity'] ?>" required>
                                    <button type="submit" aria-label="Mettre à jour la quantité de <?= $escape($item['product_name']) ?>">Mettre à jour</button>
                                </form>
                                <form method="POST" action="/panier/ligne/modifier">
                                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                    <input type="hidden" name="line_id" value="<?= (int) $item['id'] ?>">
                                    <input type="hidden" name="quantity" value="0">
                                    <input type="hidden" name="return_to" value="<?= $escape($cartReturnUrl) ?>">
                                    <button class="storefront-cart-remove" type="submit">Retirer</button>
                                </form>
                            </div>
                            <strong class="storefront-cart-subtotal"><?= number_format((float) $item['subtotal'], 0, ',', ' ') ?> Ar</strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="storefront-cart-total">
                    <span>Total</span>
                    <strong><?= number_format((float) $cartOrder['total_amount'], 0, ',', ' ') ?> Ar</strong>
                </div>
                <form method="POST" action="/commande/valider">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <button class="storefront-cart-checkout" type="submit">Passer commande</button>
                </form>
                <p class="storefront-cart-note">Une facture impayée sera créée à la confirmation.</p>
            <?php endif; ?>
        </section>
    </details>
<?php endif; ?>
