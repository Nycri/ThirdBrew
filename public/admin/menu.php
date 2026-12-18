<?php
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';
require_role('admin');
$filters = read_page(static fn () => menu_filters($_GET, true));
$items = menu_items($filters, public: false);
$counts = menu_admin_counts();

$currentQuery = array_filter([
    'q' => $filters['q'] !== '' ? $filters['q'] : null,
    'group' => $filters['group'] !== '' ? $filters['group'] : null,
    'category' => $filters['category'] !== null ? (string) $filters['category'] : null,
    'availability' => $filters['availability'] !== '' ? $filters['availability'] : null,
    'featured' => $filters['featured'] !== '' ? $filters['featured'] : null,
], static fn ($v) => $v !== null);
$returnTo = '/admin/menu.php' . ($currentQuery ? '?' . http_build_query($currentQuery) : '');

page_start('Menu management');
?>
<div class="admin-toolbar">
    <p class="support-note">Add items, adjust prices, toggle availability, and review images shown on the customer menu.</p>
    <a class="button button--primary" href="<?= e(url('/admin/menu-edit.php')) ?>">+ Add a menu item</a>
</div>

<nav class="status-tabs" aria-label="Quick menu availability filter">
    <a class="status-tab<?= $filters['availability'] === '' && $filters['featured'] === '' ? ' is-active' : '' ?>"
       href="<?= e(url('/admin/menu.php')) ?>">
        <span>All items</span>
        <span class="tab-count"><?= e($counts['total']) ?></span>
    </a>
    <a class="status-tab<?= $filters['availability'] === '1' && $filters['featured'] === '' ? ' is-active' : '' ?>"
       href="<?= e(url('/admin/menu.php', ['availability' => '1'])) ?>">
        <span>Available</span>
        <span class="tab-count"><?= e($counts['available']) ?></span>
    </a>
    <a class="status-tab<?= $filters['availability'] === '0' && $filters['featured'] === '' ? ' is-active' : '' ?>"
       href="<?= e(url('/admin/menu.php', ['availability' => '0'])) ?>">
        <span>Unavailable</span>
        <span class="tab-count"><?= e($counts['unavailable']) ?></span>
    </a>
    <a class="status-tab<?= $filters['featured'] === '1' ? ' is-active' : '' ?>"
       href="<?= e(url('/admin/menu.php', ['featured' => '1'])) ?>">
        <span>Featured</span>
        <span class="tab-count"><?= e($counts['featured']) ?></span>
    </a>
</nav>

<?php menu_filter_form('/admin/menu.php', $filters, true); ?>

<?php if (!$items): ?>
    <div class="empty-state">
        <h2>No menu items found</h2>
        <p>Try clearing the filters or add a new item to the catalog.</p>
        <a class="button button--secondary" href="<?= e(url('/admin/menu.php')) ?>">Show all menu items</a>
    </div>
<?php else: ?>
    <div class="table-wrap" role="region" aria-label="Menu items" tabindex="0"><table class="admin-menu-table">
        <thead><tr>
            <th scope="col">Product</th>
            <th scope="col">Category</th>
            <th scope="col">Price</th>
            <th scope="col">Availability</th>
            <th scope="col">Featured</th>
            <th scope="col">Actions</th>
        </tr></thead>
        <tbody>
        <?php foreach ($items as $item): ?>
            <?php
            $img = product_image_meta($item);
            $detailsPayload = json_encode([
                'name' => $item['name'],
                'group' => $item['menu_group'],
                'category' => $item['category_name'],
                'price' => pesos($item['price']),
                'description' => $item['description'],
                'available' => (bool) $item['is_available'],
                'featured' => (bool) $item['is_featured'],
                'image' => $img['url'],
                'isFeaturedArt' => $img['is_featured_art'],
                'isPlaceholder' => $img['is_placeholder'],
                'editUrl' => url('/admin/menu-edit.php', ['id' => $item['id']]),
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            ?>
            <tr>
                <td>
                    <div class="table-product-cell">
                        <div class="table-thumb<?= $img['is_placeholder'] ? ' is-placeholder' : '' ?><?= $img['is_featured_art'] ? ' is-featured-art' : '' ?>">
                            <img src="<?= e($img['url']) ?>" alt="" width="64" height="52">
                        </div>
                        <div>
                            <strong><?= e($item['name']) ?></strong>
                            <span class="cell-sub cell-clamp"><?= e($item['description']) ?></span>
                        </div>
                    </div>
                </td>
                <td><?= e($item['menu_group']) ?> / <?= e($item['category_name']) ?></td>
                <td class="numeric"><strong><?= e(pesos($item['price'])) ?></strong></td>
                <td>
                    <div class="availability-cell">
                        <span class="status <?= $item['is_available'] ? 'status--completed' : 'status--cancelled' ?>">
                            <?= $item['is_available'] ? 'Available' : 'Unavailable' ?>
                        </span>
                        <form method="post" action="<?= e(url('/actions/admin.php')) ?>">
                            <?php action_fields('menu_toggle_availability', (int) $item['id']); ?>
                            <input type="hidden" name="is_available" value="<?= $item['is_available'] ? '0' : '1' ?>">
                            <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                            <button type="submit" class="link-button" aria-label="Mark <?= e($item['name']) ?> <?= $item['is_available'] ? 'unavailable' : 'available' ?>">
                                <?= $item['is_available'] ? 'Hide' : 'Make available' ?>
                            </button>
                        </form>
                    </div>
                </td>
                <td>
                    <?php if ($item['is_featured']): ?>
                        <span class="status status--ready-for-pickup">Featured</span>
                    <?php else: ?>
                        <span class="detail-muted">No</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="table-actions">
                        <button type="button" class="button button--secondary button--xs"
                                data-product-details="<?= e($detailsPayload ?: '{}') ?>"
                                aria-label="View details for <?= e($item['name']) ?>">Details</button>
                        <a class="button button--secondary button--xs" href="<?= e(url('/admin/menu-edit.php', ['id' => $item['id']])) ?>" aria-label="Edit <?= e($item['name']) ?>">Edit</a>
                        <form method="post" action="<?= e(url('/actions/admin.php')) ?>"
                              data-confirm="Delete <?= e($item['name']) ?>? Unused items are permanently removed and cannot be recovered. Items with order history cannot be deleted."
                              data-confirm-title="Delete menu item"
                              data-confirm-label="Delete item">
                            <?php action_fields('menu_delete', (int) $item['id']); ?>
                            <button type="submit" class="button button--danger button--xs" aria-label="Delete <?= e($item['name']) ?>">Delete</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
<?php page_end(); ?>
