<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
$user = require_role('customer');
$summary = cart_summary(cart_items());
if (!$summary['valid']) {
    flash('error', $summary['lines'] ? 'Remove unavailable items before checking out.' : 'Your cart is empty.');
    redirect('/cart.php');
}
$token = checkout_token((int) $user['id'], $summary);
$cafe = cafe_details();
$totalUnits = array_sum(array_column($summary['lines'], 'quantity'));
page_start('Checkout');
?>
<div class="page-back-row">
    <a class="text-link" href="<?= e(url('/cart.php')) ?>">← Back to cart</a>
</div>
<ol class="checkout-steps" aria-label="Ordering steps">
    <li class="is-past"><span>✓</span> <a href="<?= e(url('/cart.php')) ?>">Cart</a></li>
    <li class="is-current" aria-current="step"><span>2</span> Review &amp; confirm</li>
    <li><span>3</span> Order placed</li>
</ol>

<div class="order-flow-layout">
    <div class="order-flow-main">
        <section class="checkout-panel" aria-labelledby="checkout-review-title">
            <div class="checkout-panel-head">
                <h2 id="checkout-review-title">1. Review your items</h2>
                <a class="text-link" href="<?= e(url('/cart.php')) ?>">Edit cart</a>
            </div>
            <ul class="checkout-item-list">
                <?php foreach ($summary['lines'] as $line): ?>
                    <?php $img = product_image_meta($line); ?>
                    <li class="checkout-item-row">
                        <div class="checkout-item-thumb<?= $img['is_placeholder'] ? ' is-placeholder' : '' ?><?= $img['is_featured_art'] ? ' is-featured-art' : '' ?>">
                            <img src="<?= e($img['url']) ?>" alt="" width="56" height="56">
                        </div>
                        <div class="checkout-item-meta">
                            <strong><?= e($line['name']) ?></strong>
                            <span><?= e($line['quantity']) ?> × <?= e(pesos($line['price'])) ?></span>
                        </div>
                        <strong class="checkout-item-sub numeric"><?= e(pesos(decimal($line['subtotal']))) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <section class="checkout-panel" aria-labelledby="checkout-pickup-title">
            <h2 id="checkout-pickup-title">2. Pickup &amp; payment details</h2>
            <dl class="detail-list">
                <dt>Ordering as</dt>
                <dd><?= e($user['display_name']) ?> <span class="detail-muted">(@<?= e($user['username']) ?>)</span></dd>
                <dt>Fulfillment</dt>
                <dd>Single-location in-store pickup at ThirdBrew Cafe</dd>
                <dt>Payment method</dt>
                <dd><strong>Pay at the cafe upon pickup</strong> (no online payment)</dd>
                <?php if ($cafe['hours'] !== null): ?>
                    <dt>Cafe hours</dt><dd><?= e($cafe['hours']) ?></dd>
                <?php endif; ?>
                <?php if ($cafe['address'] !== null): ?>
                    <dt>Pickup location</dt><dd><?= e($cafe['address']) ?></dd>
                <?php endif; ?>
                <?php if ($cafe['contact'] !== null): ?>
                    <dt>Counter contact</dt><dd><?= e($cafe['contact']) ?></dd>
                <?php endif; ?>
                <dt>Pickup &amp; support</dt>
                <dd><a href="<?= e(url('/contact.php')) ?>">View pickup &amp; contact details</a></dd>
            </dl>
            <p class="checkout-reassurance">Follow your order progress in <strong>My orders</strong> and head to ThirdBrew Cafe once its status changes to <strong>Ready for Pickup</strong>.</p>
        </section>

        <section class="checkout-panel" aria-labelledby="checkout-notes-title">
            <h2 id="checkout-notes-title">3. Pickup notes (optional)</h2>
            <form id="checkout-form" method="post" action="<?= e(url('/actions/customer.php')) ?>">
                <?php action_fields('checkout'); ?>
                <input type="hidden" name="checkout_token" value="<?= e($token) ?>">
                <label for="customer-notes-input">Preparation or pickup note (optional)
                    <textarea id="customer-notes-input" name="customer_notes" maxlength="500" data-char-counter="checkout-notes-count" placeholder="Example: Less ice on the latte, no utensils needed, or picking up around 3:00 PM"></textarea>
                </label>
                <div class="field-meta-row">
                    <span class="form-help">Optional notes for café staff. The café will honor preparation requests when possible.</span>
                    <span id="checkout-notes-count" class="char-counter" aria-live="polite">0 / 500</span>
                </div>
            </form>
        </section>
    </div>

    <aside class="summary-card" aria-label="Order total and confirmation">
        <h2>Order summary</h2>
        <dl class="summary-breakdown">
            <div><dt>Items</dt><dd><?= e($totalUnits) ?> <?= $totalUnits === 1 ? 'item' : 'items' ?></dd></div>
            <div><dt>Pickup fee</dt><dd>Free</dd></div>
            <div><dt>Payment due</dt><dd>At the cafe counter</dd></div>
        </dl>
        <div class="summary-total-row">
            <span>Total due at pickup</span>
            <strong><?= e(pesos(decimal($summary['total']))) ?></strong>
        </div>
        <button class="button button--primary button--full button--lg" type="submit" form="checkout-form">Place pickup order</button>
        <p class="summary-note">By placing this order, you agree to collect and pay at ThirdBrew Cafe once it is <strong>Ready for Pickup</strong>.</p>
        <div class="summary-links">
            <a class="text-link" href="<?= e(url('/cart.php')) ?>">← Back to cart</a>
            <a class="text-link" href="<?= e(url('/menu.php')) ?>">Browse menu</a>
        </div>
    </aside>
</div>
<?php page_end(); ?>
