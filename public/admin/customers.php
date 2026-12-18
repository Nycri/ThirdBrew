<?php
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';
require_role('admin');
[$search, $activeFilter] = read_page(static fn () => [
    text_input($_GET, 'q', 100, 'Search', false),
    choice($_GET['active'] ?? '', ['', '1', '0'], 'account status filter'),
]);
$counts = customer_counts();
$list = customers($search, $activeFilter);
$currentQuery = array_filter([
    'q' => $search !== '' ? $search : null,
    'active' => $activeFilter !== '' ? $activeFilter : null,
], static fn ($v) => $v !== null);
$returnTo = '/admin/customers.php' . ($currentQuery ? '?' . http_build_query($currentQuery) : '');

page_start('Customer management');
?>
<p class="support-note">Review customer accounts, open order support details, and activate or deactivate access. Order history is always preserved.</p>

<nav class="status-tabs" aria-label="Filter customer accounts">
    <a class="status-tab<?= $activeFilter === '' ? ' is-active' : '' ?>"
       href="<?= e(url('/admin/customers.php', array_filter(['q' => $search ?: null]))) ?>">
        <span>All customers</span>
        <span class="tab-count"><?= e($counts['total']) ?></span>
    </a>
    <a class="status-tab<?= $activeFilter === '1' ? ' is-active' : '' ?>"
       href="<?= e(url('/admin/customers.php', array_filter(['active' => '1', 'q' => $search ?: null]))) ?>">
        <span>Active</span>
        <span class="tab-count"><?= e($counts['active']) ?></span>
    </a>
    <a class="status-tab<?= $activeFilter === '0' ? ' is-active' : '' ?>"
       href="<?= e(url('/admin/customers.php', array_filter(['active' => '0', 'q' => $search ?: null]))) ?>">
        <span>Inactive</span>
        <span class="tab-count"><?= e($counts['inactive']) ?></span>
    </a>
</nav>

<form class="inline-filter" method="get" action="<?= e(url('/admin/customers.php')) ?>" role="search" aria-label="Search customers">
    <?php if ($activeFilter !== ''): ?>
        <input type="hidden" name="active" value="<?= e($activeFilter) ?>">
    <?php endif; ?>
    <label>Search by username or display name
        <input type="search" name="q" maxlength="100" placeholder="Customer name or @username" value="<?= e($search) ?>">
    </label>
    <button class="button button--primary" type="submit">Search customers</button>
    <?php if ($search !== '' || $activeFilter !== ''): ?>
        <a class="text-link" href="<?= e(url('/admin/customers.php')) ?>">Clear search</a>
    <?php endif; ?>
</form>

<?php if (!$list): ?>
    <div class="empty-state">
        <h2>No customers found</h2>
        <p>Try a different name or clear your filters.</p>
        <a class="button button--secondary" href="<?= e(url('/admin/customers.php')) ?>">Show all customers</a>
    </div>
<?php else: ?>
    <div class="table-wrap" role="region" aria-label="Customers" tabindex="0"><table>
        <thead><tr>
            <th scope="col">Customer</th>
            <th scope="col">Username</th>
            <th scope="col">Orders</th>
            <th scope="col">Account status</th>
            <th scope="col">Actions</th>
        </tr></thead>
        <tbody>
        <?php foreach ($list as $customer): ?>
            <tr>
                <td>
                    <strong><a href="<?= e(url('/admin/customer-details.php', ['id' => $customer['id']])) ?>"><?= e($customer['display_name']) ?></a></strong>
                    <span class="cell-sub">Joined <?= e(display_date($customer['created_at'])) ?></span>
                </td>
                <td>@<?= e($customer['username']) ?></td>
                <td class="numeric">
                    <?= e($customer['order_count']) ?> <?= (int) $customer['order_count'] === 1 ? 'order' : 'orders' ?>
                </td>
                <td>
                    <span class="status <?= $customer['is_active'] ? 'status--completed' : 'status--cancelled' ?>">
                        <?= $customer['is_active'] ? 'Active' : 'Inactive' ?>
                    </span>
                </td>
                <td>
                    <div class="table-actions">
                        <a class="button button--secondary button--xs" href="<?= e(url('/admin/customer-details.php', ['id' => $customer['id']])) ?>">Details</a>
                        <form method="post" action="<?= e(url('/actions/admin.php')) ?>"
                              <?php if ($customer['is_active']): ?>
                                  data-confirm="Deactivate <?= e($customer['display_name']) ?> (@<?= e($customer['username']) ?>)? They will be signed out and unable to log in until reactivated. Their order history will remain preserved."
                                  data-confirm-title="Deactivate customer account"
                                  data-confirm-label="Deactivate"
                              <?php endif; ?>>
                            <?php action_fields('customer_active', (int) $customer['id']); ?>
                            <input type="hidden" name="is_active" value="<?= $customer['is_active'] ? '0' : '1' ?>">
                            <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                            <button type="submit" class="button <?= $customer['is_active'] ? 'button--danger' : 'button--primary' ?> button--xs"
                                    aria-label="<?= $customer['is_active'] ? 'Deactivate' : 'Activate' ?> <?= e($customer['display_name']) ?>">
                                <?= $customer['is_active'] ? 'Deactivate' : 'Activate' ?>
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
<?php page_end(); ?>
