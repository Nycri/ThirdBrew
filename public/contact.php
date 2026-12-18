<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
$cafe = cafe_details();
$user = current_user();
page_start('Pickup & contact');
?>
<p class="support-note">Everything you need to know about picking up your order, paying at the cafe, and getting help with an order.</p>

<div class="contact-grid">
    <section class="info-card" aria-labelledby="pickup-facts-title">
        <span class="eyebrow-label">Before you order</span>
        <h2 id="pickup-facts-title">Pickup &amp; payment details</h2>
        <dl class="contact-facts">
            <div>
                <dt>Service type</dt>
                <dd>Single-location in-store pickup only (delivery is not offered).</dd>
            </div>
            <div>
                <dt>Payment</dt>
                <dd>Pay in person at the ThirdBrew Cafe counter when you collect your order. No online payment is collected on this site.</dd>
            </div>
            <div>
                <dt>Pickup hours</dt>
                <dd><?= $cafe['hours'] !== null ? e($cafe['hours']) : 'Check posted café counter hours before placing a pickup order.' ?></dd>
            </div>
            <?php if ($cafe['address'] !== null): ?>
                <div>
                    <dt>Location</dt>
                    <dd><?= e($cafe['address']) ?></dd>
                </div>
            <?php endif; ?>
            <?php if ($cafe['contact'] !== null): ?>
                <div>
                    <dt>Counter contact</dt>
                    <dd><?= e($cafe['contact']) ?></dd>
                </div>
            <?php endif; ?>
        </dl>
    </section>

    <section class="info-card" aria-labelledby="order-support-title">
        <span class="eyebrow-label">Order help</span>
        <h2 id="order-support-title">Questions about an order?</h2>
        <ul class="support-checklist">
            <li>
                <strong>Check live status first</strong>
                <p>Open <a href="<?= e(url(($user && $user['role'] === 'customer') ? '/my-orders.php' : '/login.php')) ?>">My orders</a> and reload your order details page to see whether it is Pending, Confirmed, Preparing, or <strong>Ready for Pickup</strong>.</p>
            </li>
            <li>
                <strong>Bring your order reference</strong>
                <p>Have your <strong>TB-</strong> order reference ready when collecting your items or speaking with café staff at the counter.</p>
            </li>
            <li>
                <strong>Preparation notes before checkout</strong>
                <p>Use the optional <strong>Pickup notes</strong> field at checkout for reasonable preparation preferences (such as less ice or pickup timing). Staff honor requests when possible.</p>
            </li>
            <li>
                <strong>Changes or cancellations</strong>
                <p>Because orders are confirmed directly by café staff, ask at the counter if you need a pending or confirmed order cancelled. This site does not send automated email or SMS alerts.</p>
            </li>
        </ul>
    </section>
</div>

<section class="contact-cta-strip" aria-label="Next steps">
    <div>
        <h2>Ready to order ahead?</h2>
        <p>Browse available Drinks, Foods, and Pastries &amp; Desserts with live prices.</p>
    </div>
    <div class="contact-cta-actions">
        <a class="button button--primary" href="<?= e(url('/menu.php')) ?>">Browse the menu</a>
        <?php if ($user && $user['role'] === 'customer'): ?>
            <a class="button button--outline" href="<?= e(url('/my-orders.php')) ?>">View my orders</a>
        <?php elseif ($user === null): ?>
            <a class="button button--outline" href="<?= e(url('/login.php')) ?>">Customer sign in</a>
        <?php endif; ?>
    </div>
</section>
<?php page_end(); ?>
