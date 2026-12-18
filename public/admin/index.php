<?php
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';
require_role('admin');
$stats = dashboard_stats();
$statusCounts = order_status_counts();
$recentOrders = recent_orders(5);
$trend = dashboard_recent_trend(7);
$topItems = dashboard_top_items(5);
$pendingCount = (int) $stats['pending_orders'];
$activeTotal = (int) $statusCounts['active'];
$maxDayCount = max(1, ...array_map(static fn (array $d): int => $d['count'], $trend));
$trendTotalOrders = array_sum(array_map(static fn (array $d): int => $d['count'], $trend));
$trendTotalCents = array_sum(array_map(static fn (array $d): int => $d['value_cents'], $trend));
$maxTopQty = $topItems ? max(1, (int) $topItems[0]['total_qty']) : 1;

page_start('Admin dashboard');
?>
<div class="admin-toolbar">
    <p class="support-note">Live pickup operations, menu availability, and completed order performance.</p>
    <div class="refresh-group">
        <span class="refresh-time">Loaded <?= e(current_display_time()) ?></span>
        <a class="button button--secondary button--sm" href="<?= e(url('/admin/index.php')) ?>">Refresh</a>
    </div>
</div>

<section class="dashboard-priority" aria-labelledby="pending-title">
    <div class="dashboard-priority-main">
        <span class="eyebrow-pill eyebrow-pill--cream">First priority · Pickup queue</span>
        <h2 id="pending-title">Pending pickup orders</h2>
        <p>
            <?php if ($pendingCount > 0): ?>
                <strong><?= e($pendingCount) ?></strong> <?= $pendingCount === 1 ? 'order needs' : 'orders need' ?> confirmation right now.
            <?php elseif ($activeTotal > 0): ?>
                No pending orders. <strong><?= e($activeTotal) ?></strong> active <?= $activeTotal === 1 ? 'order is' : 'orders are' ?> currently in progress.
            <?php else: ?>
                All caught up. New customer pickup orders will appear here.
            <?php endif; ?>
        </p>
        <div class="priority-queue-pills" aria-label="Active pickup orders by stage">
            <?php foreach (ACTIVE_ORDER_STATUSES as $stage): ?>
                <a class="queue-pill<?= $stage === 'Pending' && $statusCounts[$stage] > 0 ? ' is-urgent' : '' ?>"
                   href="<?= e(url('/admin/orders.php', ['status' => $stage])) ?>">
                    <span><?= e($stage) ?></span>
                    <strong><?= e($statusCounts[$stage]) ?></strong>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="dashboard-priority-actions">
        <?php if ($pendingCount > 0): ?>
            <a class="button button--cream button--lg" href="<?= e(url('/admin/orders.php', ['status' => 'Pending'])) ?>">Review pending orders</a>
        <?php elseif ($activeTotal > 0): ?>
            <a class="button button--cream button--lg" href="<?= e(url('/admin/orders.php', ['view' => 'active'])) ?>">View active orders</a>
        <?php else: ?>
            <a class="button button--cream button--lg" href="<?= e(url('/admin/orders.php')) ?>">View all orders</a>
        <?php endif; ?>
    </div>
</section>

<section class="dashboard-group" aria-labelledby="stats-orders-title">
    <div class="section-heading section-heading--compact">
        <h2 id="stats-orders-title">Orders &amp; completed sales</h2>
        <a class="text-link" href="<?= e(url('/admin/orders.php')) ?>">Manage orders →</a>
    </div>
    <dl class="stat-grid stat-grid--four">
        <div class="<?= $pendingCount > 0 ? 'stat-highlight' : '' ?>">
            <dt>Pending orders</dt>
            <dd><?= e($stats['pending_orders']) ?></dd>
        </div>
        <div>
            <dt>Total orders</dt>
            <dd><?= e($stats['orders']) ?></dd>
        </div>
        <div>
            <dt>Completed orders</dt>
            <dd><?= e($stats['completed_orders']) ?></dd>
        </div>
        <div class="stat-wide-accent">
            <dt>Total value of completed orders</dt>
            <dd><?= e(pesos($stats['completed_value'])) ?></dd>
        </div>
    </dl>
</section>

<section class="dashboard-group" aria-labelledby="stats-catalog-title">
    <div class="section-heading section-heading--compact">
        <h2 id="stats-catalog-title">Menu availability &amp; customers</h2>
        <div class="inline-links">
            <a class="text-link" href="<?= e(url('/admin/menu.php')) ?>">Manage menu →</a>
            <a class="text-link" href="<?= e(url('/admin/customers.php')) ?>">View customers →</a>
        </div>
    </div>
    <dl class="stat-grid stat-grid--three">
        <div>
            <dt>Available menu items</dt>
            <dd><?= e($stats['available_items']) ?></dd>
        </div>
        <div>
            <dt>Total menu items</dt>
            <dd><?= e($stats['menu_items']) ?></dd>
        </div>
        <div>
            <dt>Registered customers</dt>
            <dd><?= e($stats['customers']) ?></dd>
        </div>
    </dl>
</section>

<div class="insights-grid">
    <section class="insight-card" aria-labelledby="trend-title">
        <div class="insight-head">
            <div>
                <h2 id="trend-title">Completed orders (last 7 days)</h2>
                <p>Daily completed pickup volume in <?= e(config('timezone')) ?> time.</p>
            </div>
            <div class="insight-kpi">
                <strong><?= e($trendTotalOrders) ?></strong>
                <span><?= e(pesos(decimal($trendTotalCents))) ?></span>
            </div>
        </div>
        <?php if ($trendTotalOrders === 0): ?>
            <p class="insight-empty">No orders have been completed in the last 7 days yet.</p>
        <?php else: ?>
            <div class="trend-bars" role="list" aria-label="Completed orders per day for the last 7 days">
                <?php foreach ($trend as $day): ?>
                    <?php $heightPct = $day['count'] > 0 ? max(14, (int) round(($day['count'] / $maxDayCount) * 100)) : 4; ?>
                    <div class="trend-col" role="listitem" title="<?= e($day['label'] . ': ' . $day['count'] . ' completed (' . pesos(decimal($day['value_cents'])) . ')') ?>">
                        <span class="trend-value"><?= $day['count'] > 0 ? e($day['count']) : '' ?></span>
                        <div class="trend-bar-track">
                            <span class="trend-bar-fill<?= $day['count'] === 0 ? ' is-zero' : '' ?>" style="height: <?= e($heightPct) ?>%"></span>
                        </div>
                        <span class="trend-day"><?= e($day['weekday']) ?></span>
                        <span class="trend-date"><?= e($day['label']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="insight-card" aria-labelledby="top-items-title">
        <div class="insight-head">
            <div>
                <h2 id="top-items-title">Most ordered items</h2>
                <p>Top 5 items by quantity across completed pickup orders.</p>
            </div>
        </div>
        <?php if (!$topItems): ?>
            <p class="insight-empty">Top-selling menu items will appear here once pickup orders are completed.</p>
        <?php else: ?>
            <ol class="top-items-list">
                <?php foreach ($topItems as $item): ?>
                    <?php $pct = (int) round(((int) $item['total_qty'] / $maxTopQty) * 100); ?>
                    <li>
                        <div class="top-item-row">
                            <strong><?= e($item['name']) ?></strong>
                            <span class="numeric"><?= e($item['total_qty']) ?> sold · <?= e(pesos((string) $item['total_sales'])) ?></span>
                        </div>
                        <div class="top-item-track" aria-hidden="true">
                            <span class="top-item-fill" style="width: <?= e($pct) ?>%"></span>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>
</div>

<section class="dashboard-group" aria-labelledby="recent-orders-title">
    <div class="section-heading section-heading--compact">
        <h2 id="recent-orders-title">Recent pickup orders</h2>
        <a class="text-link" href="<?= e(url('/admin/orders.php')) ?>">View all orders →</a>
    </div>
    <?php order_table($recentOrders, true); ?>
</section>
<?php page_end(); ?>
