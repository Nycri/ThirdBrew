<?php
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';
require_role('admin');
$order = read_page(static fn () => order_details(positive_int($_GET['id'] ?? null, 'Order'), null), 404);
$transitions = ORDER_TRANSITIONS[$order['status']];
$nextOrder = next_actionable_order((int) $order['id']);

$buttonMeta = [
    'Confirmed' => ['label' => 'Confirm order', 'desc' => 'Accept this pickup order and move it to the preparation queue.', 'confirm' => null],
    'Preparing' => ['label' => 'Start preparing', 'desc' => 'Let the customer know their items are now being made.', 'confirm' => null],
    'Ready for Pickup' => ['label' => 'Mark Ready for Pickup', 'desc' => 'Signal that this order is ready at the ThirdBrew Cafe counter.', 'confirm' => null],
    'Completed' => [
        'label' => 'Mark Completed',
        'desc' => 'Complete this order after the customer collects and pays at the counter.',
        'confirm' => 'Mark order ' . $order['order_number'] . ' as Completed? Confirm that the customer has picked up and paid. Completed orders cannot be changed afterward.',
        'confirm_title' => 'Complete pickup order',
        'confirm_tone' => 'primary',
    ],
    'Cancelled' => [
        'label' => 'Cancel order',
        'desc' => 'Cancel this order before preparation starts.',
        'confirm' => 'Cancel order ' . $order['order_number'] . '? This cannot be undone and the order cannot be reopened.',
        'confirm_title' => 'Cancel pickup order',
        'confirm_tone' => 'danger',
    ],
];

page_start('Order details');
?>
<div class="detail-top-bar">
    <a class="text-link" href="<?= e(url('/admin/orders.php')) ?>">← Back to orders</a>
    <div class="refresh-group">
        <?php if ($nextOrder !== null): ?>
            <a class="button button--secondary button--sm" href="<?= e(url('/admin/order-details.php', ['id' => $nextOrder['id']])) ?>">
                Next <?= e(strtolower($nextOrder['status'])) ?> order →
            </a>
        <?php endif; ?>
        <a class="button button--secondary button--sm" href="<?= e(url('/admin/order-details.php', ['id' => $order['id']])) ?>">Refresh</a>
    </div>
</div>

<div class="admin-order-layout">
    <div class="admin-order-main">
        <?php order_summary($order, true); ?>
    </div>

    <aside class="admin-action-panel" aria-labelledby="update-status-title">
        <h2 id="update-status-title">Order status action</h2>
        <p class="action-panel-current">Current status: <?php status_badge($order['status']); ?></p>

        <?php if ($transitions): ?>
            <p class="action-panel-copy">Verify the ordered items and any customer pickup notes before advancing the status.</p>
            <div class="transition-buttons">
                <?php foreach ($transitions as $nextStatus): ?>
                    <?php
                    $meta = $buttonMeta[$nextStatus] ?? ['label' => 'Move to ' . $nextStatus, 'desc' => '', 'confirm' => null];
                    $isCancel = $nextStatus === 'Cancelled';
                    ?>
                    <form method="post" action="<?= e(url('/actions/admin.php')) ?>"
                        <?php if (!empty($meta['confirm'])): ?>
                            data-confirm="<?= e($meta['confirm']) ?>"
                            data-confirm-title="<?= e($meta['confirm_title'] ?? 'Confirm status change') ?>"
                            data-confirm-label="<?= e($meta['label']) ?>"
                            data-confirm-tone="<?= e($meta['confirm_tone'] ?? 'danger') ?>"
                        <?php endif; ?>>
                        <?php action_fields('order_status', (int) $order['id']); ?>
                        <input type="hidden" name="status" value="<?= e($nextStatus) ?>">
                        <button type="submit" class="button <?= $isCancel ? 'button--danger' : 'button--primary' ?> button--full button--lg">
                            <?= e($meta['label']) ?>
                        </button>
                        <?php if ($meta['desc'] !== ''): ?>
                            <span class="transition-hint"><?= e($meta['desc']) ?></span>
                        <?php endif; ?>
                    </form>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="terminal-status-card">
                <strong>Final status reached</strong>
                <p>This order is <strong><?= e($order['status']) ?></strong> and can no longer be changed.</p>
            </div>
        <?php endif; ?>

        <?php if ($nextOrder !== null): ?>
            <div class="next-order-card">
                <span class="eyebrow-label">Up next in queue</span>
                <strong><?= e($nextOrder['order_number']) ?></strong>
                <?php status_badge($nextOrder['status']); ?>
                <a class="button button--secondary button--full" href="<?= e(url('/admin/order-details.php', ['id' => $nextOrder['id']])) ?>">Open next order →</a>
            </div>
        <?php endif; ?>
    </aside>
</div>
<?php page_end(); ?>
