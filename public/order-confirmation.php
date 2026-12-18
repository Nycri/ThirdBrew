<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
$user = require_role('customer');
$order = read_page(static fn () => order_details(positive_int($_GET['id'] ?? null, 'Order'), (int) $user['id']), 404);
page_start('Order placed');
?>
<section class="confirmation-banner" role="status" aria-labelledby="confirm-title">
    <div class="confirmation-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
    </div>
    <span class="eyebrow-pill eyebrow-pill--cream">Order confirmed</span>
    <h2 id="confirm-title">Thank you for your pickup order!</h2>
    <p class="confirmation-sub">Your order has been sent to ThirdBrew Cafe. Track its progress below or in My orders, and pay at the counter when it shows <strong>Ready for Pickup</strong>.</p>
    <div class="confirmation-ref-box">
        <span>Order reference</span>
        <strong><?= e($order['order_number']) ?></strong>
        <?php status_badge($order['status']); ?>
    </div>
    <div class="confirmation-actions">
        <a class="button button--cream" href="<?= e(url('/my-orders.php')) ?>">Track in My orders</a>
        <a class="button button--outline" href="<?= e(url('/menu.php')) ?>">Browse menu</a>
    </div>
</section>

<?php order_summary($order); ?>
<?php page_end(); ?>
