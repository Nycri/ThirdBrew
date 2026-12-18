<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
$user = require_role('customer');
$order = read_page(static fn () => order_details(positive_int($_GET['id'] ?? null, 'Order'), (int) $user['id']), 404);
page_start('Order details');
?>
<div class="detail-top-bar">
    <a class="text-link" href="<?= e(url('/my-orders.php')) ?>">← Back to my orders</a>
    <div class="refresh-group">
        <span class="refresh-time">Checked <?= e(current_display_time()) ?></span>
        <a class="button button--secondary button--sm" href="<?= e(url('/order-details.php', ['id' => $order['id']])) ?>">Refresh status</a>
    </div>
</div>
<?php order_summary($order); ?>
<?php page_end(); ?>
