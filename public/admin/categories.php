<?php
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';
require_role('admin');
$editing = isset($_GET['edit'])
    ? read_page(static fn () => category(positive_int($_GET['edit'], 'Category')), 404)
    : null;
$list = categories_with_counts(false);
page_start('Categories');
?>
<p class="support-note">Organize the customer menu under Drinks, Foods, and Pastries and Desserts. Categories with items cannot be deleted until emptied.</p>

<div class="admin-split-layout">
    <section class="admin-split-form" aria-labelledby="cat-form-title">
        <div class="form-panel">
            <h2 id="cat-form-title"><?= $editing ? 'Edit category' : 'Add category' ?></h2>
            <form method="post" action="<?= e(url('/actions/admin.php')) ?>">
                <?php action_fields($editing ? 'category_update' : 'category_create', $editing ? (int) $editing['id'] : null); ?>
                <label>Category name
                    <input name="name" maxlength="80" required value="<?= e($editing['name'] ?? '') ?>">
                </label>
                <label>Menu group
                    <select name="menu_group" required>
                        <?php foreach (MENU_GROUPS as $group): ?>
                            <option<?= ($editing['menu_group'] ?? null) === $group ? ' selected' : '' ?>><?= e($group) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div class="form-actions">
                    <button class="button button--primary" type="submit"><?= $editing ? 'Save changes' : 'Add category' ?></button>
                    <?php if ($editing): ?>
                        <a class="text-link" href="<?= e(url('/admin/categories.php')) ?>">Cancel editing</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </section>

    <section class="admin-split-list" aria-labelledby="cat-list-title">
        <h2 id="cat-list-title">Existing categories (<?= e(count($list)) ?>)</h2>
        <?php if (!$list): ?>
            <div class="empty-state">
                <h3>No categories yet</h3>
                <p>Add a category to organize the ThirdBrew menu.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap" role="region" aria-label="Categories" tabindex="0"><table>
                <thead><tr>
                    <th scope="col">Category</th>
                    <th scope="col">Menu group</th>
                    <th scope="col">Items</th>
                    <th scope="col">Actions</th>
                </tr></thead>
                <tbody>
                <?php foreach ($list as $category): ?>
                    <?php $itemCount = (int) $category['item_count']; ?>
                    <tr>
                        <td><strong><?= e($category['name']) ?></strong></td>
                        <td><?= e($category['menu_group']) ?></td>
                        <td class="numeric">
                            <?= e($itemCount) ?> <?= $itemCount === 1 ? 'item' : 'items' ?>
                        </td>
                        <td>
                            <div class="table-actions">
                                <a class="button button--secondary button--xs" href="<?= e(url('/admin/categories.php', ['edit' => $category['id']])) ?>" aria-label="Edit <?= e($category['name']) ?> category">Edit</a>
                                <form method="post" action="<?= e(url('/actions/admin.php')) ?>"
                                      data-confirm="Delete category <?= e($category['name']) ?>? This cannot be undone."
                                      data-confirm-title="Delete category"
                                      data-confirm-label="Delete category">
                                    <?php action_fields('category_delete', (int) $category['id']); ?>
                                    <button type="submit" class="button button--danger button--xs" aria-label="Delete <?= e($category['name']) ?>">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </section>
</div>
<?php page_end(); ?>
