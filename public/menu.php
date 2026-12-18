<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
$filters = read_page(static fn () => menu_filters($_GET));
$items = menu_items($filters);
$allCategories = categories_with_counts(true);
$added = $_SESSION['last_added_item'] ?? null;
unset($_SESSION['last_added_item']);

$railGroups = [];
$categoryById = [];
foreach (MENU_GROUPS as $groupName) {
    $railGroups[$groupName] = ['categories' => []];
}
foreach ($allCategories as $cat) {
    $categoryById[(int) $cat['id']] = $cat;
    if (isset($railGroups[$cat['menu_group']])) {
        $railGroups[$cat['menu_group']]['categories'][] = $cat;
    }
}

$activeCategory = $filters['category'] !== null ? ($categoryById[$filters['category']] ?? null) : null;
$hasActiveFilter = $filters['q'] !== '' || $filters['group'] !== '' || $filters['category'] !== null;

$currentQuery = array_filter([
    'q' => $filters['q'] !== '' ? $filters['q'] : null,
    'group' => $filters['group'] !== '' ? $filters['group'] : null,
    'category' => $filters['category'] !== null ? (string) $filters['category'] : null,
], static fn ($v) => $v !== null);
$returnTo = '/menu.php' . ($currentQuery ? '?' . http_build_query($currentQuery) : '');
$searchPreserve = $filters['q'] !== '' ? ['q' => $filters['q']] : [];

$emptyParts = [];
if ($filters['q'] !== '') {
    $emptyParts[] = 'search "' . $filters['q'] . '"';
}
if ($activeCategory !== null) {
    $emptyParts[] = $activeCategory['name'];
} elseif ($filters['group'] !== '') {
    $emptyParts[] = $filters['group'];
}
$emptyMessage = $emptyParts
    ? 'No menu items match. Nothing available was found for ' . implode(' in ', $emptyParts) . '.'
    : 'No menu items match. Only currently available items are shown here.';

page_start('Menu');
?>
<section class="menu-banner" aria-label="Menu search">
    <div class="menu-banner-inner">
        <div class="menu-banner-copy">
            <h1>Our Menu</h1>
            <p>Browse available items for café pickup. Order ahead and pay at ThirdBrew Cafe when you collect your order.</p>
        </div>
        <form class="menu-search-form" method="get" action="<?= e(url('/menu.php')) ?>" role="search" aria-label="Search cafe menu">
            <?php if ($filters['group'] !== ''): ?>
                <input type="hidden" name="group" value="<?= e($filters['group']) ?>">
            <?php endif; ?>
            <?php if ($filters['category'] !== null): ?>
                <input type="hidden" name="category" value="<?= e($filters['category']) ?>">
            <?php endif; ?>
            <label class="sr-only" for="menu-search-input">Search by product name</label>
            <input id="menu-search-input" type="search" name="q" maxlength="120" enterkeyhint="search" placeholder="<?= $activeCategory !== null ? e('Search in ' . $activeCategory['name'] . '...') : ($filters['group'] !== '' ? e('Search in ' . $filters['group'] . '...') : 'Search drinks, meals, or pastries...') ?>" value="<?= e($filters['q']) ?>">
            <button class="button button--primary" type="submit">Search</button>
            <?php if ($filters['q'] !== ''): ?>
                <a class="menu-search-clear" href="<?= e(url('/menu.php', array_filter(['group' => $filters['group'] ?: null, 'category' => $filters['category']]))) ?>">Clear</a>
            <?php endif; ?>
        </form>
    </div>
</section>

<div class="menu-workspace">
    <aside class="menu-rail" aria-label="Menu categories">
        <a class="rail-all<?= !$filters['group'] && $filters['category'] === null ? ' is-active' : '' ?>"
           href="<?= e(url('/menu.php', $searchPreserve)) ?>"
           <?= !$filters['group'] && $filters['category'] === null ? 'aria-current="page"' : '' ?>>
            <span>All products</span>
        </a>
        <?php foreach ($railGroups as $groupName => $groupInfo): ?>
            <?php $groupActive = $filters['group'] === $groupName && $filters['category'] === null; ?>
            <div class="rail-group">
                <a class="rail-group-title<?= $groupActive ? ' is-active' : '' ?>"
                   href="<?= e(url('/menu.php', [...$searchPreserve, 'group' => $groupName])) ?>"
                   <?= $groupActive ? 'aria-current="page"' : '' ?>>
                    <span><?= e($groupName) ?></span>
                </a>
                <?php if ($groupInfo['categories']): ?>
                    <ul class="rail-list">
                        <?php foreach ($groupInfo['categories'] as $cat): ?>
                            <?php $catActive = $filters['category'] === (int) $cat['id']; ?>
                            <li>
                                <a class="rail-item<?= $catActive ? ' is-active' : '' ?>"
                                   href="<?= e(url('/menu.php', [...$searchPreserve, 'group' => $groupName, 'category' => $cat['id']])) ?>"
                                   <?= $catActive ? 'aria-current="page"' : '' ?>>
                                    <span><?= e($cat['name']) ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </aside>

    <div class="menu-catalog">
        <div class="menu-mobile-controls">
            <nav class="mobile-cat-strip" aria-label="Quick category filter">
                <a class="chip<?= !$filters['group'] && $filters['category'] === null ? ' is-active' : '' ?>"
                   href="<?= e(url('/menu.php', $searchPreserve)) ?>">All</a>
                <?php foreach ($allCategories as $cat): ?>
                    <?php if ((int) $cat['item_count'] === 0 && $filters['category'] !== (int) $cat['id']) continue; ?>
                    <a class="chip<?= $filters['category'] === (int) $cat['id'] ? ' is-active' : '' ?>"
                       href="<?= e(url('/menu.php', [...$searchPreserve, 'group' => $cat['menu_group'], 'category' => $cat['id']])) ?>">
                        <?= e($cat['name']) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
            <details class="mobile-filter-drawer">
                <summary>More filters (group &amp; category)</summary>
                <?php menu_filter_form('/menu.php', $filters); ?>
            </details>
        </div>

        <?php if (!$items): ?>
            <div class="empty-state">
                <h2>No items found</h2>
                <p><?= e($emptyMessage) ?></p>
                <div class="form-actions">
                    <?php if ($filters['q'] !== '' && ($filters['group'] !== '' || $filters['category'] !== null)): ?>
                        <a class="button button--primary" href="<?= e(url('/menu.php', ['q' => $filters['q']])) ?>">Search all categories for “<?= e($filters['q']) ?>”</a>
                    <?php endif; ?>
                    <a class="button <?= ($filters['q'] !== '' && ($filters['group'] !== '' || $filters['category'] !== null)) ? 'button--secondary' : 'button--primary' ?>" href="<?= e(url('/menu.php')) ?>">Show all menu items</a>
                </div>
            </div>
        <?php else: ?>
            <?php
            $grouped = [];
            foreach ($items as $item) {
                $grouped[$item['menu_group']][$item['category_name']][] = $item;
            }
            $sectionCount = 0;
            foreach ($grouped as $categoriesInGroup) {
                $sectionCount += count($categoriesInGroup);
            }
            ?>
            <?php if ($sectionCount > 1 && !$hasActiveFilter): ?>
                <nav class="category-jump" aria-label="Jump to menu section">
                    <span>Jump to</span>
                    <?php $idx = 0; foreach ($grouped as $categoriesInGroup): foreach ($categoriesInGroup as $category => $categoryItems): ++$idx; ?>
                        <a href="#menu-section-<?= $idx ?>"><?= e($category) ?></a>
                    <?php endforeach; endforeach; ?>
                </nav>
            <?php endif; ?>
            <?php $sectionNumber = 0; ?>
            <?php foreach ($grouped as $group => $categoriesInGroup): ?>
                <?php foreach ($categoriesInGroup as $category => $categoryItems): ?>
                    <?php ++$sectionNumber; ?>
                    <section id="menu-section-<?= $sectionNumber ?>" class="catalog-section">
                        <div class="catalog-section-heading">
                            <div>
                                <span class="catalog-section-group"><?= e($group) ?></span>
                                <h2><?= e($category) ?></h2>
                            </div>
                            <span class="catalog-section-count"><?= e(count($categoryItems)) ?> <?= count($categoryItems) === 1 ? 'item' : 'items' ?></span>
                        </div>
                        <?php product_list($categoryItems, [
                            'return_to' => $returnTo,
                            'added_id' => $added['id'] ?? null,
                            'catalog_grid' => true,
                        ]); ?>
                    </section>
                <?php endforeach; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?php page_end(); ?>
