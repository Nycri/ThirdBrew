<?php
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';
require_role('admin');
$item = isset($_GET['id'])
    ? read_page(static fn () => menu_item(positive_int($_GET['id'], 'Menu item')), 404)
    : null;
$list = categories();
$preview = $item ? product_image_meta($item) : ['url' => url('/assets/placeholder.png'), 'is_placeholder' => true, 'is_featured_art' => false];
page_start($item ? 'Edit menu item' : 'Add menu item');
?>
<div class="page-back-row">
    <a class="text-link" href="<?= e(url('/admin/menu.php')) ?>">← Back to menu management</a>
</div>
<?php if (!$list): ?>
    <div class="empty-state">
        <h2>Add a category first</h2>
        <p>Every menu item belongs to a category.</p>
        <a class="button button--primary" href="<?= e(url('/admin/categories.php')) ?>">Add a category</a>
    </div>
<?php else: ?>
    <form class="form-panel admin-edit-form" method="post" enctype="multipart/form-data" action="<?= e(url('/actions/admin.php')) ?>">
        <?php action_fields($item ? 'menu_update' : 'menu_create', $item ? (int) $item['id'] : null); ?>
        <div class="admin-edit-grid">
            <div class="admin-edit-fields">
                <label>Category
                    <select name="category_id" required>
                        <option value="">Choose a category</option>
                        <?php foreach ($list as $category): ?>
                            <option value="<?= e($category['id']) ?>"<?= ($item['category_id'] ?? null) === $category['id'] ? ' selected' : '' ?>>
                                <?= e($category['menu_group']) ?> / <?= e($category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Product name
                    <input name="name" maxlength="120" required value="<?= e($item['name'] ?? '') ?>">
                </label>
                <label>Description
                    <textarea name="description" maxlength="500" required data-char-counter="menu-desc-count"><?= e($item['description'] ?? '') ?></textarea>
                </label>
                <div class="field-meta-row">
                    <span class="form-help">Keep descriptions short and appetizing for quick scanning on the menu.</span>
                    <span id="menu-desc-count" class="char-counter" aria-live="polite">0 / 500</span>
                </div>
                <label>Price in pesos (₱)
                    <input name="price" type="number" min="0.01" max="999999.99" step="0.01" required value="<?= e($item['price'] ?? '') ?>">
                </label>
            </div>

            <div class="admin-edit-side">
                <fieldset class="edit-side-box">
                    <legend>Visibility &amp; placement</legend>
                    <label class="checkbox-label">
                        <input name="is_available" value="1" type="checkbox"<?= ($item['is_available'] ?? true) ? ' checked' : '' ?>>
                        <span><strong>Available</strong> — visible and orderable on the customer menu</span>
                    </label>
                    <label class="checkbox-label">
                        <input name="is_featured" value="1" type="checkbox"<?= ($item['is_featured'] ?? false) ? ' checked' : '' ?>>
                        <span><strong>Featured</strong> — highlighted on the homepage when available</span>
                    </label>
                </fieldset>

                <div class="edit-side-box">
                    <h3>Product image</h3>
                    <div class="edit-image-preview<?= $preview['is_placeholder'] ? ' is-placeholder' : '' ?><?= $preview['is_featured_art'] ? ' is-featured-art' : '' ?>">
                        <img src="<?= e($preview['url']) ?>" alt="<?= $item ? 'Current product image' : 'Default product placeholder' ?>" width="240" height="160">
                    </div>
                    <p class="form-help">
                        <?php if ($item && $item['image_path'] !== null): ?>
                            Showing uploaded product photo.
                        <?php elseif ($preview['is_featured_art']): ?>
                            Using built-in ThirdBrew artwork (upload a photo to replace it).
                        <?php else: ?>
                            Using default placeholder image.
                        <?php endif; ?>
                    </p>
                    <label><?= $item ? 'Replace image' : 'Upload image' ?> (optional)
                        <input name="image" type="file" accept="image/jpeg,image/png,image/webp">
                    </label>
                    <p class="form-help">Accepted formats: JPEG, PNG, or WebP up to 2 MB.</p>
                </div>
            </div>
        </div>

        <div class="form-actions">
            <button class="button button--primary button--lg" type="submit">Save menu item</button>
            <a class="text-link" href="<?= e(url('/admin/menu.php')) ?>">Cancel</a>
        </div>
    </form>
<?php endif; ?>
<?php page_end(); ?>
