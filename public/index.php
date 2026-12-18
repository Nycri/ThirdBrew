<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
$items = menu_items(menu_filters([]), featured: true);
$categoryList = categories_with_counts(true);
$added = $_SESSION['last_added_item'] ?? null;
unset($_SESSION['last_added_item']);

$groupsSummary = [];
foreach (MENU_GROUPS as $groupName) {
    $groupsSummary[$groupName] = ['count' => 0, 'categories' => []];
}
foreach ($categoryList as $cat) {
    $g = $cat['menu_group'];
    if (isset($groupsSummary[$g])) {
        $groupsSummary[$g]['count'] += (int) $cat['item_count'];
        if ((int) $cat['item_count'] > 0) {
            $groupsSummary[$g]['categories'][] = $cat;
        }
    }
}

page_start('ThirdBrew Cafe');
?>
<section class="home-hero" aria-labelledby="hero-title">
    <div class="home-intro">
        <h1 id="hero-title">Order ahead. Take a better break.</h1>
        <p>Choose coffee, meals, or fresh pastries. Place your order for pickup and pay at the cafe when you collect it.</p>
        <div class="hero-actions">
            <a class="button button--primary button--lg" href="<?= e(url('/menu.php')) ?>">View menu</a>
            <a class="button button--outline button--lg" href="#how-pickup-works">How pickup works</a>
        </div>
    </div>
    <div class="hero-media"><img src="<?= e(url('/assets/hero-cafe.webp')) ?>" alt="" width="1672" height="941" fetchpriority="high" decoding="async"></div>
</section>

<section class="home-section" aria-labelledby="featured-title">
    <div class="section-heading">
        <div>
            <h2 id="featured-title">Featured menu items</h2>
            <p>Live picks and prices straight from today’s available menu.</p>
        </div>
        <a class="text-link" href="<?= e(url('/menu.php')) ?>">See the full menu →</a>
    </div>
    <?php product_list($items, [
        'return_to' => '/index.php',
        'added_id' => $added['id'] ?? null,
    ]); ?>
</section>

<section id="how-pickup-works" class="pickup-steps-section" aria-labelledby="pickup-steps-title">
    <div class="pickup-steps-head">
        <span class="eyebrow-pill">Simple 3-step pickup</span>
        <h2 id="pickup-steps-title">How ThirdBrew pickup works</h2>
        <p>No online payment forms and no delivery wait—just order ahead and collect at the counter when your status is ready.</p>
    </div>
    <ol class="pickup-steps-grid">
        <li class="pickup-step-card">
            <div class="pickup-step-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16M4 12h16M4 18h10"/></svg>
            </div>
            <span class="pickup-step-num">Step 1</span>
            <h3>Browse &amp; build your cart</h3>
            <p>Explore available Drinks, Foods, and Pastries &amp; Desserts with live prices, then add items to your cart.</p>
        </li>
        <li class="pickup-step-card">
            <div class="pickup-step-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
            </div>
            <span class="pickup-step-num">Step 2</span>
            <h3>Confirm your pickup order</h3>
            <p>Review quantities, add any optional pickup notes, and submit to receive your unique <strong>TB-</strong> order reference.</p>
        </li>
        <li class="pickup-step-card">
            <div class="pickup-step-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/></svg>
            </div>
            <span class="pickup-step-num">Step 3</span>
            <h3>Pick up &amp; pay at the cafe</h3>
            <p>Follow progress in My Orders until it reads <strong>Ready for Pickup</strong>, then collect your order and pay at the cafe.</p>
        </li>
    </ol>
    <div class="pickup-steps-cta">
        <a class="button button--primary button--lg" href="<?= e(url('/menu.php')) ?>">Start your pickup order</a>
        <a class="button button--outline" href="<?= e(url('/about.php')) ?>">Learn about ThirdBrew</a>
    </div>
</section>

<section class="home-section" aria-labelledby="browse-groups-title">
    <div class="section-heading">
        <div>
            <h2 id="browse-groups-title">Browse by category</h2>
            <p>Jump straight into what you are craving today.</p>
        </div>
        <a class="text-link" href="<?= e(url('/contact.php')) ?>">Pickup &amp; contact info →</a>
    </div>
    <div class="group-highlights">
        <?php foreach ($groupsSummary as $groupName => $info): ?>
            <article class="group-highlight-card">
                <div class="group-highlight-head">
                    <h3><?= e($groupName) ?></h3>
                    <span class="count-pill"><?= e($info['count']) ?> available</span>
                </div>
                <?php if ($info['categories']): ?>
                    <div class="group-category-chips">
                        <?php foreach ($info['categories'] as $cat): ?>
                            <a href="<?= e(url('/menu.php', ['group' => $groupName, 'category' => $cat['id']])) ?>"><?= e($cat['name']) ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="detail-muted">Check back soon for items in this group.</p>
                <?php endif; ?>
                <a class="text-link group-highlight-link" href="<?= e(url('/menu.php', ['group' => $groupName])) ?>">Browse <?= e(strtolower($groupName)) ?> →</a>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php page_end(); ?>
