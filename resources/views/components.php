<?php
declare(strict_types=1);

function action_fields(string $operation, ?int $id = null): void
{
    echo csrf_field();
    echo '<input type="hidden" name="operation" value="' . e($operation) . '">';
    if ($id !== null) {
        echo '<input type="hidden" name="id" value="' . e($id) . '">';
    }
}

function product_image_meta(array $item): array
{
    $imagePath = $item['image_path'] ?? null;
    $name = (string) ($item['name'] ?? '');
    $catalogArt = match ($name) {
        'ThirdBrew Latte' => '/assets/hero-latte.webp',
        'Brown Sugar Cold Brew' => '/assets/menu-items/brown-sugar-cold-brew.png',
        'Iced Americano' => '/assets/menu-items/iced-americano.png',
        'Caffe Latte' => '/assets/menu-items/caffe-latte.png',
        'Spanish Latte' => '/assets/menu-items/spanish-latte.png',
        'Caramel Macchiato' => '/assets/menu-items/caramel-macchiato.png',
        'Matcha Latte' => '/assets/menu-items/matcha-latte.png',
        'Mocha Frappe' => '/assets/menu-items/mocha-frappe.png',
        'Vanilla Cookie Frappe' => '/assets/menu-items/vanilla-cookie-frappe.png',
        'Java Chip' => '/assets/menu-items/java-chip.png',
        'Cookies and Cream' => '/assets/menu-items/cookies-and-cream.png',
        'Triple Chocolate' => '/assets/menu-items/triple-chocolate.png',
        'Salted Caramel' => '/assets/menu-items/salted-caramel.png',
        'Calamansi Cooler' => '/assets/menu-items/calamansi-cooler.png',
        'Mango Refresher' => '/assets/menu-items/mango-refresher.png',
        'Lychee Fruit Tea' => '/assets/menu-items/lychee-fruit-tea.png',
        'Green Apple Fruit Tea' => '/assets/menu-items/green-apple-fruit-tea.png',
        'Strawberry Fruit Tea' => '/assets/menu-items/strawberry-fruit-tea.png',
        'Lemon' => '/assets/menu-items/lemon.png',
        'Mixed Berries' => '/assets/menu-items/mixed-berries.png',
        'Garlic Chicken Rice' => '/assets/menu-items/garlic-chicken-rice.png',
        'Mushroom Rice Bowl' => '/assets/menu-items/mushroom-rice-bowl.png',
        'Bacon with Egg' => '/assets/menu-items/bacon-with-egg.png',
        'Hungarian with Egg' => '/assets/menu-items/hungarian-with-egg.png',
        'Chicken with Egg' => '/assets/menu-items/chicken-with-egg.png',
        'Tomato Cheese Toastie' => '/assets/menu-items/tomato-cheese-toastie.png',
        'Chicken Pesto Sandwich' => '/assets/menu-items/chicken-pesto-sandwich.png',
        'Grilled Cheese' => '/assets/menu-items/grilled-cheese.png',
        'Ham and Cheese' => '/assets/menu-items/ham-and-cheese.png',
        'Bacon and Cheese' => '/assets/menu-items/bacon-and-cheese.png',
        'Roasted Tomato Pasta' => '/assets/menu-items/roasted-tomato-pasta.png',
        'Creamy Mushroom Pasta' => '/assets/menu-items/creamy-mushroom-pasta.png',
        'Tuna Pesto' => '/assets/menu-items/tuna-pesto.png',
        'Chicken Pesto' => '/assets/menu-items/chicken-pesto.png',
        'Bacon Carbonara' => '/assets/menu-items/bacon-carbonara.png',
        'Chicken Alfredo' => '/assets/menu-items/chicken-alfredo.png',
        'Butter Croissant' => '/assets/hero-croissant.webp',
        'Cinnamon Roll' => '/assets/menu-items/cinnamon-roll.png',
        'Triple Choco Brownies' => '/assets/menu-items/triple-choco-brownies.png',
        'Cookies' => '/assets/menu-items/cookies.png',
        default => null,
    };
    $useLocalArt = $imagePath === null && $catalogArt !== null;
    return [
        'url' => $useLocalArt ? url($catalogArt) : image_url($imagePath),
        'is_placeholder' => $imagePath === null && !$useLocalArt,
        'is_featured_art' => $useLocalArt,
    ];
}

function credentials_form(string $operation, ?string $displayName = null, ?string $next = null): void
{
    ?>
<form class="form-panel auth-form" method="post" action="<?= e(url('/actions/customer.php')) ?>">
    <?php action_fields($operation); ?>
    <?php if ($next !== null && $next !== ''): ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
    <?php endif; ?>
    <?php if ($displayName !== null): ?>
        <label>Display name <input name="display_name" required maxlength="100" autocomplete="name" value="<?= e($displayName) ?>"></label>
    <?php endif; ?>
    <label>Username <input name="username" required minlength="3" maxlength="32" autocomplete="username"></label>
    <label>Password <input name="password" type="password" required
        autocomplete="<?= $operation === 'register' ? 'new-password' : 'current-password' ?>"></label>
    <?php if ($operation === 'register'): ?><p class="form-help">Use 3–32 letters, numbers, or underscores for your username and at least 8 characters for your password.</p><?php endif; ?>
    <button class="button button--primary"><?= $operation === 'register' ? 'Create Account' : 'Sign in' ?></button>
</form>
    <?php
}

function menu_filter_form(string $path, array $filters, bool $admin = false): void
{
    ?>
<form class="filter-panel<?= $admin ? ' filter-panel--admin' : '' ?>" method="get" action="<?= e(url($path)) ?>" role="search" aria-label="<?= $admin ? 'Filter menu management' : 'Filter cafe menu' ?>" data-menu-filters>
    <label>Search by product name <input type="search" name="q" maxlength="120" enterkeyhint="search" placeholder="e.g. Latte, Matcha, Croissant" value="<?= e($filters['q']) ?>"></label>
    <label>Menu group <select name="group">
        <option value="">All groups</option>
        <?php foreach (MENU_GROUPS as $group): ?>
            <option<?= $group === $filters['group'] ? ' selected' : '' ?>><?= e($group) ?></option>
        <?php endforeach; ?>
    </select></label>
    <label>Category <select name="category">
        <option value="">All categories</option>
        <?php foreach (categories() as $category): ?>
            <option value="<?= e($category['id']) ?>" data-group="<?= e($category['menu_group']) ?>"<?= (int) $category['id'] === $filters['category'] ? ' selected' : '' ?>>
                <?= e($category['menu_group']) ?> / <?= e($category['name']) ?>
            </option>
        <?php endforeach; ?>
    </select></label>
    <?php if ($admin): ?>
        <label>Availability <select name="availability">
            <option value="">All items</option>
            <option value="1"<?= $filters['availability'] === '1' ? ' selected' : '' ?>>Available</option>
            <option value="0"<?= $filters['availability'] === '0' ? ' selected' : '' ?>>Unavailable</option>
        </select></label>
    <?php endif; ?>
    <button class="button button--primary">Apply filters</button>
    <a class="text-link" href="<?= e(url($path)) ?>">Clear filters</a>
</form>
<script src="<?= e(url('/assets/menu-filters.js')) ?>" defer></script>
    <?php
}

function product_list(array $items, array $options = []): void
{
    if (!$items) {
        $heading = $options['empty_heading'] ?? 'No items found';
        $message = $options['empty_message'] ?? 'No menu items match. Try a different search or category.';
        $resetUrl = $options['reset_url'] ?? url('/menu.php');
        echo '<div class="empty-state"><h2>' . e($heading) . '</h2><p>' . e($message) . '</p>';
        echo '<a class="button button--primary" href="' . e($resetUrl) . '">Show all menu items</a></div>';
        return;
    }
    $viewer = current_user();
    $canOrder = ($viewer['role'] ?? null) === 'customer';
    $returnTo = $options['return_to'] ?? null;
    $addedId = $options['added_id'] ?? null;
    $gridClass = !empty($options['catalog_grid']) ? 'products products--catalog' : 'products';
    $cartItems = cart_items();
    ?>
<div class="<?= e($gridClass) ?>">
    <?php foreach ($items as $item): ?>
        <?php
        $itemId = (int) $item['id'];
        $image = product_image_meta($item);
        $justAdded = $addedId !== null && $itemId === (int) $addedId;
        $inCartQty = (int) ($cartItems[$itemId] ?? 0);
        $signInHref = $returnTo ? url('/login.php', ['next' => $returnTo]) : url('/login.php');
        ?>
        <article id="product-<?= e($itemId) ?>" class="product-card product-card--<?= e(strtolower(str_replace(' ', '-', $item['menu_group']))) ?><?= $justAdded ? ' is-just-added' : '' ?>">
            <div class="product-image<?= $image['is_placeholder'] ? ' is-placeholder' : '' ?><?= $image['is_featured_art'] ? ' is-featured-art' : '' ?>">
                <img src="<?= e($image['url']) ?>" alt="" loading="lazy" width="320" height="220">
                <?php if ($justAdded): ?>
                    <span class="product-added-badge" role="status">✓ Added to cart</span>
                <?php elseif ($canOrder && $inCartQty > 0): ?>
                    <span class="product-incart-badge"><?= e($inCartQty) ?> in cart</span>
                <?php endif; ?>
            </div>
            <div class="product-content">
                <p class="product-category"><?= e($item['category_name']) ?></p>
                <div class="product-title-row">
                    <h3><?= e($item['name']) ?></h3>
                    <strong class="price"><?= e(pesos($item['price'])) ?></strong>
                </div>
                <p class="product-description"><?= e($item['description']) ?></p>
                <?php if ($canOrder): ?>
                    <form class="add-form" method="post" action="<?= e(url('/actions/customer.php')) ?>">
                        <?php action_fields('cart_add', $itemId); ?>
                        <?php if ($returnTo): ?>
                            <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                        <?php endif; ?>
                        <div class="qty-control" data-qty-stepper>
                            <button type="button" class="qty-btn" data-qty-step="-1" aria-label="Decrease quantity for <?= e($item['name']) ?>">−</button>
                            <label class="qty-label">
                                <span class="sr-only">Quantity for <?= e($item['name']) ?></span>
                                <input type="number" name="quantity" min="1" max="99" value="1" required inputmode="numeric">
                            </label>
                            <button type="button" class="qty-btn" data-qty-step="1" aria-label="Increase quantity for <?= e($item['name']) ?>">+</button>
                        </div>
                        <button class="button button--primary add-submit" aria-label="Add <?= e($item['name']) ?> to cart"><?= $justAdded ? 'Add more' : 'Add to cart' ?></button>
                    </form>
                <?php elseif ($viewer === null): ?>
                    <a class="button button--primary product-signin" href="<?= e($signInHref) ?>" aria-label="Sign in to order <?= e($item['name']) ?>">Sign in to order</a>
                <?php else: ?>
                    <p class="product-admin-note">Sign in as a customer to place orders.</p>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</div>
    <?php
}

function order_items_preview(array $order): string
{
    $count = (int) ($order['item_count'] ?? 0);
    $first = (string) ($order['first_item_name'] ?? '');
    $lines = (int) ($order['line_count'] ?? 0);
    if ($count <= 0) {
        return '—';
    }
    $itemWord = $count === 1 ? 'item' : 'items';
    if ($first === '') {
        return $count . ' ' . $itemWord;
    }
    $extra = $lines > 1 ? ' +' . ($lines - 1) . ' more' : '';
    return $count . ' ' . $itemWord . ' · ' . $first . $extra;
}

function order_table(array $orders, bool $admin = false, array $options = []): void
{
    if (!$orders) {
        $heading = $options['empty_heading'] ?? ($admin ? 'No orders found' : 'No orders found.');
        $message = $options['empty_message'] ?? ($admin
            ? 'No pickup orders match the current view. Try another tab or clear your search.'
            : 'Your pickup orders will appear here after checkout.');
        echo '<div class="empty-state"><h2>' . e($heading) . '</h2><p>' . e($message) . '</p>';
        if (!empty($options['reset_url'])) {
            echo '<a class="button button--secondary" href="' . e($options['reset_url']) . '">' . e($options['reset_label'] ?? 'View all orders') . '</a>';
        } elseif (!$admin) {
            echo '<a class="button button--primary" href="' . e(url('/menu.php')) . '">Browse the menu</a>';
        }
        echo '</div>';
        return;
    }
    ?>
<div class="table-wrap" role="region" aria-label="Order list" tabindex="0"><table class="orders-table">
    <thead><tr>
        <th scope="col">Order reference</th>
        <th scope="col">Placed</th>
        <?php if ($admin): ?><th scope="col">Customer</th><?php endif; ?>
        <th scope="col">Items</th>
        <th scope="col">Status</th>
        <th scope="col">Total</th>
        <th scope="col">Action</th>
    </tr></thead>
    <tbody>
    <?php foreach ($orders as $order): ?>
        <?php $detailUrl = url($admin ? '/admin/order-details.php' : '/order-details.php', ['id' => $order['id']]); ?>
        <tr class="<?= $order['status'] === 'Pending' && $admin ? 'row-priority' : '' ?>">
            <td>
                <a class="order-ref-link" href="<?= e($detailUrl) ?>"><?= e($order['order_number']) ?></a>
                <?php if ($admin && !empty($order['customer_notes'])): ?>
                    <span class="note-pill" title="Customer included pickup notes">Has note</span>
                <?php endif; ?>
            </td>
            <td><?= e(display_date($order['created_at'])) ?></td>
            <?php if ($admin): ?>
                <td>
                    <strong><?= e($order['display_name']) ?></strong>
                    <?php if (!empty($order['username'])): ?>
                        <span class="cell-sub">@<?= e($order['username']) ?></span>
                    <?php endif; ?>
                </td>
            <?php endif; ?>
            <td><?= e(order_items_preview($order)) ?></td>
            <td><?php status_badge($order['status']); ?></td>
            <td class="numeric"><strong><?= e(pesos($order['total_amount'])) ?></strong></td>
            <td><a class="table-action-link" href="<?= e($detailUrl) ?>"><?= $admin ? 'Review' : 'View details' ?></a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
    <?php
}

function status_badge(string $status): void
{
    $class = strtolower(str_replace(' ', '-', $status));
    echo '<span class="status status--' . e($class) . '">' . e($status) . '</span>';
}

function order_status_description(string $status): string
{
    return match ($status) {
        'Pending' => 'Order received and waiting for confirmation from ThirdBrew staff.',
        'Confirmed' => 'Your pickup order is confirmed and queued for preparation.',
        'Preparing' => 'Our café team is currently preparing your order.',
        'Ready for Pickup' => 'Your order is ready! Head to the ThirdBrew Cafe counter to collect and pay.',
        'Completed' => 'Picked up and completed. Thank you for ordering with ThirdBrew Cafe.',
        'Cancelled' => 'This order was cancelled and will not be prepared.',
        default => '',
    };
}

function order_summary(array $order, bool $admin = false): void
{
    $steps = ['Pending', 'Confirmed', 'Preparing', 'Ready for Pickup', 'Completed'];
    $currentStep = array_search($order['status'], $steps, true);
    $hasNotes = isset($order['customer_notes']) && trim((string) $order['customer_notes']) !== '';
    ?>
<div class="order-overview">
    <div class="order-overview-head">
        <div>
            <span class="eyebrow-label">Order reference</span>
            <p class="order-ref-large"><?= e($order['order_number']) ?></p>
        </div>
        <div class="order-status-block">
            <?php status_badge($order['status']); ?>
            <p class="status-hint"><?= e(order_status_description($order['status'])) ?></p>
        </div>
    </div>
    <dl class="detail-list">
        <dt>Date placed</dt><dd><?= e(display_date($order['created_at'])) ?></dd>
        <dt>Fulfillment</dt><dd>In-store pickup · Pay at ThirdBrew Cafe</dd>
        <?php if ($admin): ?>
            <dt>Customer</dt>
            <dd>
                <a href="<?= e(url('/admin/customer-details.php', ['id' => $order['user_id']])) ?>"><?= e($order['display_name']) ?></a>
                <span class="detail-muted">(@<?= e($order['username']) ?>)</span>
            </dd>
        <?php endif; ?>
        <?php if (!$hasNotes): ?>
            <dt>Pickup notes</dt><dd class="detail-muted">None provided</dd>
        <?php endif; ?>
    </dl>
    <?php if ($hasNotes): ?>
        <div class="notes-callout" role="note">
            <strong>Customer pickup notes</strong>
            <p><?= nl2br(e($order['customer_notes'])) ?></p>
        </div>
    <?php endif; ?>
</div>
<?php if ($order['status'] === 'Cancelled'): ?>
    <p class="notice notice--error" role="status">This order was cancelled and cannot be resumed.</p>
<?php else: ?>
    <section class="progress-section" aria-labelledby="order-progress-title">
        <h2 id="order-progress-title">Pickup progress</h2>
        <ol class="order-progress">
            <?php foreach ($steps as $index => $step): ?>
                <li class="<?= $index < $currentStep ? 'is-past' : ($index === $currentStep ? 'is-current' : 'is-upcoming') ?>"<?= $index === $currentStep ? ' aria-current="step"' : '' ?>>
                    <span class="progress-dot" aria-hidden="true"><?= $index < $currentStep ? '✓' : e($index + 1) ?></span>
                    <span><?= e($step) ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>
<?php endif; ?>
<h2>Items ordered</h2>
<div class="table-wrap" role="region" aria-label="Order items" tabindex="0"><table class="line-items-table">
    <thead><tr><th>Item</th><th>Unit price</th><th>Quantity</th><th>Subtotal</th></tr></thead>
    <tbody>
    <?php foreach ($order['items'] as $item): ?>
        <tr>
            <td data-label="Item"><strong><?= e($item['item_name_snapshot']) ?></strong></td>
            <td class="numeric" data-label="Unit price"><?= e(pesos($item['unit_price'])) ?></td>
            <td data-label="Quantity"><span class="qty-pill">×<?= e($item['quantity']) ?></span></td>
            <td class="numeric" data-label="Subtotal"><strong><?= e(pesos(decimal(cents($item['unit_price']) * (int) $item['quantity']))) ?></strong></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<p class="order-total"><span>Total due at pickup</span><strong><?= e(pesos($order['total_amount'])) ?></strong></p>
<p class="support-note">Pick up and pay at ThirdBrew Cafe once the order status shows <strong>Ready for Pickup</strong>.</p>
    <?php
}
