<?php
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';
require_role('admin');
[$search, $status, $view] = read_page(static fn () => [
    text_input($_GET, 'q', 100, 'Search', false),
    choice($_GET['status'] ?? '', ['', ...array_keys(ORDER_TRANSITIONS)], 'status'),
    choice($_GET['view'] ?? '', ['', 'active', 'archived'], 'order view'),
]);
$counts = order_status_counts();
$list = orders(null, $search, $status, $view);
$currentParams = array_filter([
    'q' => $search !== '' ? $search : null,
    'status' => $status !== '' ? $status : null,
    'view' => $view !== '' ? $view : null,
], static fn ($v) => $v !== null);

page_start('Order management');
?>
<div class="admin-toolbar">
    <p class="support-note">Review pending and active pickup orders first, or search by order reference or customer name.</p>
    <div class="refresh-group">
        <span class="refresh-time">Loaded <?= e(current_display_time()) ?></span>
        <a class="button button--secondary button--sm" href="<?= e(url('/admin/orders.php', $currentParams)) ?>">Refresh</a>
    </div>
</div>

<nav class="status-tabs" aria-label="Filter orders by workflow stage">
    <a class="status-tab<?= $view === 'active' && $status === '' ? ' is-active' : '' ?>"
       href="<?= e(url('/admin/orders.php', array_filter(['view' => 'active', 'q' => $search ?: null]))) ?>">
        <span>Active queue</span>
        <span class="tab-count"><?= e($counts['active']) ?></span>
    </a>
    <a class="status-tab<?= $view === '' && $status === '' ? ' is-active' : '' ?>"
       href="<?= e(url('/admin/orders.php', array_filter(['q' => $search ?: null]))) ?>">
        <span>All orders</span>
        <span class="tab-count"><?= e($counts['all']) ?></span>
    </a>
    <?php foreach (array_keys(ORDER_TRANSITIONS) as $stage): ?>
        <a class="status-tab<?= $status === $stage ? ' is-active' : '' ?><?= $stage === 'Pending' && $counts['Pending'] > 0 ? ' is-urgent' : '' ?>"
           href="<?= e(url('/admin/orders.php', array_filter(['status' => $stage, 'q' => $search ?: null]))) ?>">
            <span><?= e($stage) ?></span>
            <span class="tab-count"><?= e($counts[$stage]) ?></span>
        </a>
    <?php endforeach; ?>
    <a class="status-tab<?= $view === 'archived' && $status === '' ? ' is-active' : '' ?>"
       href="<?= e(url('/admin/orders.php', array_filter(['view' => 'archived', 'q' => $search ?: null]))) ?>">
        <span>Archived</span>
        <span class="tab-count"><?= e($counts['archived']) ?></span>
    </a>
</nav>

<form class="inline-filter" method="get" action="<?= e(url('/admin/orders.php')) ?>" role="search" aria-label="Search orders">
    <label>Order reference or customer
        <input type="search" name="q" maxlength="100" placeholder="TB-... or customer name / username" value="<?= e($search) ?>">
    </label>
    <label>Status
        <select name="status">
            <option value="">All statuses</option>
            <?php foreach (array_keys(ORDER_TRANSITIONS) as $option): ?>
                <option<?= $option === $status ? ' selected' : '' ?>><?= e($option) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button class="button button--primary" type="submit">Filter orders</button>
    <?php if ($search !== '' || $status !== '' || $view !== ''): ?>
        <a class="text-link" href="<?= e(url('/admin/orders.php')) ?>">Clear filters</a>
    <?php endif; ?>
</form>

<?php order_table($list, true, [
    'reset_url' => ($search !== '' || $status !== '' || $view !== '') ? url('/admin/orders.php') : null,
    'reset_label' => 'Show all orders',
]); ?>
<?php page_end(); ?>
