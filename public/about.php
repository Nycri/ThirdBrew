<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
$categoryList = categories_with_counts(true);
$grouped = [];
foreach (MENU_GROUPS as $g) {
    $grouped[$g] = [];
}
foreach ($categoryList as $cat) {
    if (isset($grouped[$cat['menu_group']])) {
        $grouped[$cat['menu_group']][] = $cat;
    }
}
page_start('About ThirdBrew');
?>
<section class="about-hero" aria-labelledby="about-title">
    <div class="about-image" role="img" aria-label="Steaming latte and roasted coffee beans on a dark red café backdrop"></div>
    <div class="about-hero-content">
        <span class="eyebrow-pill">Single-location café pickup</span>
        <h2 id="about-title">More than coffee, a moment to pause.</h2>
    </div>
</section>

<section class="about-story">
    <h2>Welcome to ThirdBrew Cafe</h2>
    <p>ThirdBrew Cafe offers drinks, warm meals, pastries, and desserts prepared for convenient in-store pickup. Everything you see on the menu reflects live availability and real peso pricing.</p>
    <p>Build your pickup order ahead of time, include optional preparation notes if needed, and monitor your progress directly from your account. Once your order reaches <strong>Ready for Pickup</strong>, collect it at the counter and pay in person.</p>
    <div class="about-actions">
        <a class="button button--primary" href="<?= e(url('/menu.php')) ?>">Explore the menu</a>
        <a class="button button--secondary" href="<?= e(url('/contact.php')) ?>">Pickup &amp; contact details</a>
    </div>
</section>

<section class="about-panel" aria-labelledby="about-menu-range">
    <h2 id="about-menu-range">What’s on the ThirdBrew menu</h2>
    <p class="about-panel-sub">Browse our live database-backed catalog across three core groups:</p>
    <div class="about-cards-grid">
        <?php foreach ($grouped as $groupName => $cats): ?>
            <?php $groupCount = array_sum(array_map(static fn ($c) => (int) $c['item_count'], $cats)); ?>
            <article class="about-info-card">
                <div class="group-highlight-head">
                    <h3><?= e($groupName) ?></h3>
                    <span class="count-pill"><?= e($groupCount) ?> available</span>
                </div>
                <p><?= e(implode(' · ', array_column($cats, 'name')) ?: 'Live menu categories') ?></p>
                <a class="text-link" href="<?= e(url('/menu.php', ['group' => $groupName])) ?>">Browse <?= e($groupName) ?> →</a>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="about-panel" aria-labelledby="about-status-guide">
    <h2 id="about-status-guide">Understanding your pickup order status</h2>
    <p class="about-panel-sub">After placing an order, reload your order details page anytime to see its current stage:</p>
    <ol class="status-guide-grid">
        <li>
            <?php status_badge('Pending'); ?>
            <p>We received your order and our café team will confirm it shortly.</p>
        </li>
        <li>
            <?php status_badge('Confirmed'); ?>
            <p>Your pickup order is accepted and lined up for preparation.</p>
        </li>
        <li>
            <?php status_badge('Preparing'); ?>
            <p>Your drinks, meals, or pastries are actively being prepared.</p>
        </li>
        <li>
            <?php status_badge('Ready for Pickup'); ?>
            <p>Your order is ready at ThirdBrew Cafe—head to the counter to collect and pay.</p>
        </li>
        <li>
            <?php status_badge('Completed'); ?>
            <p>Your order has been picked up and settled at the counter.</p>
        </li>
    </ol>
</section>
<?php page_end(); ?>
