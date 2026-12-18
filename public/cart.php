<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
$user = current_user();
if (($user['role'] ?? null) === 'admin') {
    page_error(403, 'Use a customer account to place orders.');
}
$summary = $user ? cart_summary(cart_items()) : ['lines' => [], 'total' => 0, 'valid' => false];
$totalUnits = 0;
foreach ($summary['lines'] as $line) {
    if ($line['available']) {
        $totalUnits += (int) $line['quantity'];
    }
}
page_start('Shopping cart');
?>
<?php if (!$summary['lines']): ?>
    <div class="empty-state">
        <h2>Your cart is empty.</h2>
        <p>Browse our available drinks, meals, and pastries to start your café pickup order.</p>
        <a class="button button--primary" href="<?= e(url('/menu.php')) ?>">Browse the menu</a>
    </div>
<?php else: ?>
    <ol class="checkout-steps" aria-label="Ordering steps">
        <li class="is-current" aria-current="step"><span>1</span> Cart</li>
        <li><span>2</span> Review &amp; confirm</li>
        <li><span>3</span> Order placed</li>
    </ol>
    <p class="support-note">Review your items and quantities below. Payment happens at ThirdBrew Cafe when you collect your order.</p>

    <?php if (!$summary['valid']): ?>
        <p class="notice notice--error" role="alert">One or more items in your cart are no longer available. Remove unavailable items before continuing to checkout.</p>
    <?php endif; ?>

    <div class="order-flow-layout">
        <div class="order-flow-main">
            <div class="cart-list" role="region" aria-label="Cart items">
                <?php foreach ($summary['lines'] as $line): ?>
                    <?php $img = product_image_meta($line); ?>
                    <article class="cart-item-card<?= !$line['available'] ? ' is-unavailable' : '' ?>">
                        <div class="cart-item-thumb<?= $img['is_placeholder'] ? ' is-placeholder' : '' ?><?= $img['is_featured_art'] ? ' is-featured-art' : '' ?>">
                            <img src="<?= e($img['url']) ?>" alt="" width="84" height="84">
                        </div>
                        <div class="cart-item-info">
                            <?php if (!empty($line['category_name'])): ?>
                                <span class="product-category"><?= e($line['category_name']) ?></span>
                            <?php endif; ?>
                            <h2><?= e($line['name']) ?></h2>
                            <p class="cart-item-unit">
                                <?php if ($line['price'] === null): ?>
                                    <span class="status status--cancelled">Removed from menu</span>
                                <?php elseif (!$line['available']): ?>
                                    <?= e(pesos($line['price'])) ?> each · <span class="status status--cancelled">Currently unavailable</span>
                                <?php else: ?>
                                    <?= e(pesos($line['price'])) ?> each
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="cart-item-controls">
                            <?php if ($line['available']): ?>
                                <form class="cart-qty-form" method="post" action="<?= e(url('/actions/customer.php')) ?>">
                                    <?php action_fields('cart_update', (int) $line['id']); ?>
                                    <div class="qty-control" data-qty-stepper>
                                        <button type="button" class="qty-btn" data-qty-step="-1" aria-label="Decrease quantity for <?= e($line['name']) ?>">−</button>
                                        <label class="qty-label">
                                            <span class="sr-only">Quantity for <?= e($line['name']) ?></span>
                                            <input name="quantity" type="number" min="1" max="99" value="<?= e($line['quantity']) ?>" required inputmode="numeric">
                                        </label>
                                        <button type="button" class="qty-btn" data-qty-step="1" aria-label="Increase quantity for <?= e($line['name']) ?>">+</button>
                                    </div>
                                    <button class="button button--secondary cart-update-btn" type="submit">Update</button>
                                </form>
                            <?php endif; ?>
                            <div class="cart-item-subtotal">
                                <span class="sr-only">Subtotal</span>
                                <strong><?= $line['available'] ? e(pesos(decimal($line['subtotal']))) : 'Unavailable' ?></strong>
                            </div>
                            <form class="cart-remove-form" method="post" action="<?= e(url('/actions/customer.php')) ?>">
                                <?php action_fields('cart_remove', (int) $line['id']); ?>
                                <button class="button button--danger cart-remove-btn" type="submit" aria-label="Remove <?= e($line['name']) ?>">Remove</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <div class="cart-continue-row">
                <a class="text-link" href="<?= e(url('/menu.php')) ?>">← Continue browsing menu</a>
            </div>
        </div>

        <aside class="summary-card" aria-label="Order summary">
            <h2>Order summary</h2>
            <dl class="summary-breakdown">
                <div><dt>Available items</dt><dd><?= e($totalUnits) ?> <?= $totalUnits === 1 ? 'item' : 'items' ?></dd></div>
                <div><dt>Fulfillment</dt><dd>In-store pickup</dd></div>
                <div><dt>Payment</dt><dd>Pay at the cafe</dd></div>
            </dl>
            <div class="summary-total-row">
                <span>Total for available items</span>
                <strong><?= e(pesos(decimal($summary['total']))) ?></strong>
            </div>
            <?php if (!$summary['valid']): ?>
                <p class="summary-warning">Remove unavailable items to continue.</p>
            <?php else: ?>
                <a class="button button--primary button--full button--lg" href="<?= e(url('/checkout.php')) ?>">Continue to checkout</a>
            <?php endif; ?>
            <p class="summary-note">No online charge—pay at the counter once your order shows <strong>Ready for Pickup</strong>.</p>
        </aside>
    </div>
<?php endif; ?>
<?php page_end(); ?>
