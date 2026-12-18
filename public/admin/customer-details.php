<?php
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';
require_role('admin');
$customer = read_page(static fn () => customer_details(positive_int($_GET['id'] ?? null, 'Customer')), 404);
$stats = $customer['stats'];
page_start('Customer details');
?>
<div class="page-back-row">
    <a class="text-link" href="<?= e(url('/admin/customers.php')) ?>">← Back to customers</a>
</div>

<div class="customer-detail-card">
    <div class="customer-detail-head">
        <div>
            <span class="eyebrow-label">Customer account</span>
            <h2><?= e($customer['display_name']) ?></h2>
            <p class="detail-muted">@<?= e($customer['username']) ?> · Member since <?= e(display_date($customer['created_at'])) ?></p>
        </div>
        <div class="customer-detail-actions">
            <span class="status <?= $customer['is_active'] ? 'status--completed' : 'status--cancelled' ?>">
                <?= $customer['is_active'] ? 'Active' : 'Inactive' ?>
            </span>
            <form method="post" action="<?= e(url('/actions/admin.php')) ?>"
                  <?php if ($customer['is_active']): ?>
                      data-confirm="Deactivate <?= e($customer['display_name']) ?> (@<?= e($customer['username']) ?>)? They will be signed out and blocked from ordering until reactivated. Historical orders remain intact."
                      data-confirm-title="Deactivate customer account"
                      data-confirm-label="Deactivate"
                  <?php endif; ?>>
                <?php action_fields('customer_active', (int) $customer['id']); ?>
                <input type="hidden" name="is_active" value="<?= $customer['is_active'] ? '0' : '1' ?>">
                <input type="hidden" name="return_to" value="/admin/customer-details.php">
                <button type="submit" class="button <?= $customer['is_active'] ? 'button--danger' : 'button--primary' ?>">
                    <?= $customer['is_active'] ? 'Deactivate account' : 'Activate account' ?>
                </button>
            </form>
        </div>
    </div>

    <dl class="stat-grid stat-grid--four">
        <div><dt>Total orders</dt><dd><?= e($stats['order_count']) ?></dd></div>
        <div><dt>Active orders</dt><dd><?= e($stats['active_orders']) ?></dd></div>
        <div><dt>Completed orders</dt><dd><?= e($stats['completed_orders']) ?></dd></div>
        <div class="stat-wide-accent"><dt>Completed order total</dt><dd><?= e(pesos($stats['completed_value'])) ?></dd></div>
    </dl>
</div>

<section class="dashboard-group" aria-labelledby="customer-orders-title">
    <h2 id="customer-orders-title">Order history</h2>
    <?php if (!$customer['orders']): ?>
        <div class="empty-state">
            <h3>No orders placed yet</h3>
            <p>This customer has not placed any pickup orders yet.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap" role="region" aria-label="Customer order history" tabindex="0"><table class="orders-table">
            <thead><tr>
                <th scope="col">Order reference</th>
                <th scope="col">Placed</th>
                <th scope="col">Items</th>
                <th scope="col">Status</th>
                <th scope="col">Total</th>
                <th scope="col">Action</th>
            </tr></thead>
            <tbody>
            <?php foreach ($customer['orders'] as $order): ?>
                <?php $detailUrl = url('/admin/order-details.php', ['id' => $order['id']]); ?>
                <tr>
                    <td><a class="order-ref-link" href="<?= e($detailUrl) ?>"><?= e($order['order_number']) ?></a></td>
                    <td><?= e(display_date($order['created_at'])) ?></td>
                    <td><?= e(order_items_preview($order)) ?></td>
                    <td><?php status_badge($order['status']); ?></td>
                    <td class="numeric"><strong><?= e(pesos($order['total_amount'])) ?></strong></td>
                    <td><a class="table-action-link" href="<?= e($detailUrl) ?>">Review</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>
<?php page_end(); ?>
