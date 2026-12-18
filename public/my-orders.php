<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
$user = require_role('customer');
$view = read_page(static fn () => choice($_GET['view'] ?? '', ['', 'active', 'completed', 'cancelled'], 'order filter'));
$counts = order_status_counts((int) $user['id']);
$list = orders((int) $user['id'], '', '', $view);
page_start('My orders');
?>
<p class="support-note">Track your ThirdBrew Cafe pickup orders. Open any reference to view full items and reload for the latest status.</p>

<nav class="status-tabs" aria-label="Filter your orders">
    <?php foreach ([
        '' => ['All', $counts['all']],
        'active' => ['Active', $counts['active']],
        'completed' => ['Completed', $counts['Completed']],
        'cancelled' => ['Cancelled', $counts['Cancelled']],
    ] as $key => [$label, $count]): ?>
        <a class="status-tab<?= $view === $key ? ' is-active' : '' ?>"
           href="<?= e(url('/my-orders.php', $key === '' ? [] : ['view' => $key])) ?>"
           <?= $view === $key ? 'aria-current="page"' : '' ?>>
            <span><?= e($label) ?></span>
            <span class="tab-count"><?= e($count) ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<?php if (!$list): ?>
    <div class="empty-state">
        <h2><?= $view === '' ? 'No orders found.' : 'No ' . e($view) . ' orders' ?></h2>
        <p><?= $view === '' ? 'Your pickup orders will appear here after checkout.' : 'None of your orders match this filter right now.' ?></p>
        <?php if ($view !== ''): ?>
            <a class="button button--secondary" href="<?= e(url('/my-orders.php')) ?>">View all orders</a>
        <?php else: ?>
            <a class="button button--primary" href="<?= e(url('/menu.php')) ?>">Browse the menu</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="customer-orders-list">
        <?php foreach ($list as $order): ?>
            <?php $detailUrl = url('/order-details.php', ['id' => $order['id']]); ?>
            <article class="customer-order-card<?= $order['status'] === 'Ready for Pickup' ? ' is-ready' : '' ?>">
                <div class="customer-order-head">
                    <div>
                        <a class="order-ref-link" href="<?= e($detailUrl) ?>"><?= e($order['order_number']) ?></a>
                        <p class="customer-order-date"><?= e(display_date($order['created_at'])) ?></p>
                    </div>
                    <?php status_badge($order['status']); ?>
                </div>
                <p class="customer-order-items"><?= e(order_items_preview($order)) ?></p>
                <p class="customer-order-hint"><?= e(order_status_description($order['status'])) ?></p>
                <div class="customer-order-foot">
                    <div class="customer-order-total">
                        <span>Total (pay at cafe)</span>
                        <strong class="numeric"><?= e(pesos($order['total_amount'])) ?></strong>
                    </div>
                    <a class="button button--primary" href="<?= e($detailUrl) ?>">View details</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php page_end(); ?>
