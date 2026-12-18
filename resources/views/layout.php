<?php
declare(strict_types=1);

function page_start(string $title): void
{
    $user = current_user();
    $admin = ($user['role'] ?? null) === 'admin';
    $currentPath = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '');
    $basePath = rtrim((string) config('base_path'), '/');
    $relativePath = $basePath !== '' && str_starts_with($currentPath, $basePath . '/')
        ? substr($currentPath, strlen($basePath)) : $currentPath;
    $relativePath = $relativePath === '/' || $relativePath === '' ? '/index.php' : ($relativePath === '/admin/' ? '/admin/index.php' : $relativePath);
    $auth = in_array($title, ['Customer sign in', 'Create Account', 'Administrator sign in'], true);
    $error = in_array($title, ['Page not found', 'Access denied', 'Request error'], true);
    $adminArea = $admin && !$error && str_starts_with($relativePath, '/admin/');
    $member = !$admin && in_array($title, ['My account', 'My orders', 'Order placed', 'Order details'], true);
    $home = $title === 'ThirdBrew Cafe';
    $mode = $error ? 'error' : ($adminArea ? 'admin' : ($auth ? 'auth' : ($member ? 'member' : ($home ? 'home' : ($title === 'Menu' ? 'menu' : 'customer')))));
    $GLOBALS['thirdbrew_page_mode'] = $mode;
    $cssVersion = (string) filemtime(__DIR__ . '/../../public/assets/base.css');
    $uiJsPath = __DIR__ . '/../../public/assets/ui.js';
    $jsVersion = is_file($uiJsPath) ? (string) filemtime($uiJsPath) : '1';
    $GLOBALS['thirdbrew_js_version'] = $jsVersion;
    $cartCount = array_sum(cart_items());
    $cartJustUpdated = isset($_SESSION['last_added_item']);
    $pendingOrdersCount = 0;
    if ($adminArea) {
        try {
            $pendingOrdersCount = order_status_counts()['Pending'];
        } catch (Throwable) {
            $pendingOrdersCount = 0;
        }
    }
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#3E0703">
    <meta name="description" content="Browse ThirdBrew Cafe's menu, order ahead for in-store pickup, and pay at the cafe.">
    <title><?= e($title) ?> | ThirdBrew Cafe</title>
    <link rel="icon" type="image/png" href="<?= e(url('/assets/thirdbrew-logo-icon.png')) ?>">
    <link rel="stylesheet" href="<?= e(url('/assets/base.css', ['v' => $cssVersion])) ?>">
</head>
<body class="site site-<?= e($mode) ?>">
<a class="skip-link" href="#main-content">Skip to content</a>
<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="<?= e(url($adminArea ? '/admin/index.php' : '/index.php')) ?>" aria-label="ThirdBrew Cafe <?= $adminArea ? 'dashboard' : 'home' ?>">
            <img src="<?= e(url('/assets/thirdbrew-logo-icon.png')) ?>" alt="" width="54" height="54">
            <span>ThirdBrew</span>
        </a>
        <nav class="site-nav" aria-label="Main navigation">
            <?php if ($adminArea): ?>
                <?php foreach ([
                    '/admin/index.php' => 'Dashboard',
                    '/admin/orders.php' => 'Orders',
                    '/admin/menu.php' => 'Menu items',
                ] as $path => $label): ?>
                    <?php
                    $active = $relativePath === $path
                        || ($path === '/admin/menu.php' && $relativePath === '/admin/menu-edit.php')
                        || ($path === '/admin/orders.php' && $relativePath === '/admin/order-details.php');
                    ?>
                    <a href="<?= e(url($path)) ?>"<?= $active ? ' aria-current="page"' : '' ?>>
                        <?= e($label) ?>
                        <?php if ($path === '/admin/orders.php' && $pendingOrdersCount > 0): ?>
                            <span class="nav-badge" aria-label="<?= e($pendingOrdersCount) ?> pending"><?= e($pendingOrdersCount) ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <?php foreach ([
                    '/index.php' => ['Home', 'nav-home'],
                    '/menu.php' => ['Menu', 'nav-menu'],
                    '/about.php' => ['About us', 'nav-about'],
                    '/contact.php' => ['Pickup & contact', 'nav-contact'],
                ] as $path => [$label, $class]): ?>
                    <a class="<?= e($class) ?>" href="<?= e(url($path)) ?>"<?= $relativePath === $path ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
                <?php endforeach; ?>
                <?php if ($admin): ?>
                    <a href="<?= e(url('/admin/index.php')) ?>">Dashboard</a>
                <?php else: ?>
                    <?php if ($user): ?>
                        <a class="nav-orders" href="<?= e(url('/my-orders.php')) ?>"<?= in_array($relativePath, ['/my-orders.php', '/order-details.php', '/order-confirmation.php'], true) ? ' aria-current="page"' : '' ?>>My orders</a>
                    <?php endif; ?>
                    <a class="nav-account" href="<?= e(url($user ? '/account.php' : '/login.php')) ?>"<?= in_array($relativePath, ['/account.php', '/login.php', '/register.php'], true) ? ' aria-current="page"' : '' ?>><?= $user ? 'Account' : 'Sign in' ?></a>
                <?php endif; ?>
            <?php endif; ?>
        </nav>
        <div class="header-actions">
            <a class="header-cta" href="<?= e(url($adminArea ? '/index.php' : ($admin ? '/admin/index.php' : '/menu.php'))) ?>"><?= $adminArea ? 'View storefront' : ($admin ? 'Dashboard' : 'Order ahead') ?></a>
            <?php if (!$admin): ?>
                <a class="cart-link<?= $cartJustUpdated ? ' is-updated' : '' ?>" href="<?= e(url('/cart.php')) ?>" aria-label="Shopping cart, <?= e($cartCount) ?> <?= $cartCount === 1 ? 'item' : 'items' ?>">
                    <svg class="icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                    <span>Cart</span>
                    <span class="cart-count"><?= e($cartCount) ?></span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>
<?php if ($adminArea): ?>
<div class="workspace-layout">
    <aside class="workspace-sidebar" aria-label="Administrator navigation">
        <div class="sidebar-intro">
            <strong>Admin Portal</strong>
            <span>Pickup Operations</span>
        </div>
        <nav class="sidebar-nav">
            <?php foreach ([
                '/admin/index.php' => 'Dashboard',
                '/admin/orders.php' => 'Orders',
                '/admin/menu.php' => 'Menu items',
                '/admin/categories.php' => 'Categories',
                '/admin/customers.php' => 'Customers',
            ] as $path => $label): ?>
                <?php
                $active = $relativePath === $path
                    || ($path === '/admin/menu.php' && $relativePath === '/admin/menu-edit.php')
                    || ($path === '/admin/orders.php' && $relativePath === '/admin/order-details.php')
                    || ($path === '/admin/customers.php' && $relativePath === '/admin/customer-details.php');
                ?>
                <a href="<?= e(url($path)) ?>"<?= $active ? ' aria-current="page"' : '' ?>>
                    <span><?= e($label) ?></span>
                    <?php if ($path === '/admin/orders.php' && $pendingOrdersCount > 0): ?>
                        <span class="nav-badge" aria-label="<?= e($pendingOrdersCount) ?> pending"><?= e($pendingOrdersCount) ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-footer">
            <div class="sidebar-user">
                <strong><?= e($user['display_name']) ?></strong>
                <span>@<?= e($user['username']) ?></span>
            </div>
            <form class="sidebar-signout" action="<?= e(url('/logout.php')) ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit">Sign out</button>
            </form>
        </div>
    </aside>
<?php elseif ($member): ?>
<div class="member-layout">
    <aside class="member-sidebar" aria-label="Account navigation">
        <div class="member-avatar" aria-hidden="true"><?= e(strtoupper(substr(trim($user['display_name']), 0, 2) ?: 'TB')) ?></div>
        <strong><?= e($user['display_name']) ?></strong>
        <span>@<?= e($user['username']) ?></span>
        <nav class="sidebar-nav">
            <a href="<?= e(url('/account.php')) ?>"<?= $relativePath === '/account.php' ? ' aria-current="page"' : '' ?>>My profile</a>
            <a href="<?= e(url('/my-orders.php')) ?>"<?= in_array($relativePath, ['/my-orders.php', '/order-details.php', '/order-confirmation.php'], true) ? ' aria-current="page"' : '' ?>>My orders</a>
            <a href="<?= e(url('/menu.php')) ?>">Browse menu</a>
        </nav>
        <form class="sidebar-signout" action="<?= e(url('/logout.php')) ?>" method="post">
            <?= csrf_field() ?>
            <button type="submit">Sign out</button>
        </form>
    </aside>
<?php endif; ?>
<main id="main-content" class="page-shell">
    <?php if (!$home && !$auth && !$error && $title !== 'Menu'): ?>
        <div class="page-heading"><h1><?= e($title) ?></h1></div>
    <?php endif; ?>
    <?php $flashes = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); ?>
    <?php if ($flashes): ?>
        <div class="notice-stack">
            <?php foreach ($flashes as $message): ?>
                <?php $isError = $message['type'] === 'error'; ?>
                <div class="notice notice--<?= e($message['type']) ?>" role="<?= $isError ? 'alert' : 'status' ?>">
                    <span class="notice-icon" aria-hidden="true">
                        <?php if ($isError): ?>
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        <?php else: ?>
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        <?php endif; ?>
                    </span>
                    <span class="notice-text"><?= e($message['message']) ?></span>
                    <?php if (!empty($message['action_label']) && !empty($message['action_url'])): ?>
                        <a class="notice-action" href="<?= e($message['action_url']) ?>"><?= e($message['action_label']) ?></a>
                    <?php endif; ?>
                    <button type="button" class="notice-dismiss" data-dismiss-notice aria-label="Dismiss message">×</button>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php
}

function page_end(): void
{
    $mode = $GLOBALS['thirdbrew_page_mode'] ?? 'customer';
    $jsVersion = $GLOBALS['thirdbrew_js_version'] ?? '1';
    $user = current_user();
    $isAdmin = ($user['role'] ?? null) === 'admin';
    $cafe = cafe_details();
    ?>
</main>
<?php if (in_array($mode, ['admin', 'member'], true)): ?></div><?php endif; ?>
<?php if ($mode !== 'admin'): ?>
<footer class="site-footer">
    <div class="footer-grid">
        <div class="footer-brand">
            <a class="footer-logo" href="<?= e(url('/index.php')) ?>" aria-label="ThirdBrew Cafe home">
                <img src="<?= e(url('/assets/thirdbrew-logo-wordmark.png')) ?>" alt="" width="206" height="160">
            </a>
            <p>Single-location café pickup ordering. Browse the live menu, place your order ahead, and pay at the counter when your order is ready.</p>
        </div>
        <div class="footer-col">
            <h2>Explore</h2>
            <ul>
                <li><a href="<?= e(url('/index.php')) ?>">Home</a></li>
                <li><a href="<?= e(url('/menu.php')) ?>">Full menu</a></li>
                <li><a href="<?= e(url('/about.php')) ?>">About ThirdBrew</a></li>
                <li><a href="<?= e(url('/contact.php')) ?>">Pickup &amp; contact</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h2>Ordering</h2>
            <ul>
                <?php if (!$isAdmin): ?>
                    <li><a href="<?= e(url('/cart.php')) ?>">Shopping cart</a></li>
                <?php endif; ?>
                <?php if ($user === null): ?>
                    <li><a href="<?= e(url('/login.php')) ?>">Customer sign in</a></li>
                    <li><a href="<?= e(url('/register.php')) ?>">Create an account</a></li>
                    <li><a href="<?= e(url('/admin/login.php')) ?>">Admin sign in</a></li>
                <?php elseif ($isAdmin): ?>
                    <li><a href="<?= e(url('/admin/index.php')) ?>">Admin dashboard</a></li>
                    <li><a href="<?= e(url('/admin/orders.php')) ?>">Manage orders</a></li>
                <?php else: ?>
                    <li><a href="<?= e(url('/my-orders.php')) ?>">My orders</a></li>
                    <li><a href="<?= e(url('/account.php')) ?>">My account</a></li>
                <?php endif; ?>
            </ul>
        </div>
        <div class="footer-col">
            <h2>Pickup &amp; payment</h2>
            <ul class="footer-facts">
                <li><strong>Service:</strong> In-store pickup only</li>
                <li><strong>Payment:</strong> Pay at the cafe upon pickup</li>
                <?php if ($cafe['hours'] !== null): ?>
                    <li><strong>Hours:</strong> <?= e($cafe['hours']) ?></li>
                <?php endif; ?>
                <?php if ($cafe['address'] !== null): ?>
                    <li><strong>Location:</strong> <?= e($cafe['address']) ?></li>
                <?php endif; ?>
                <?php if ($cafe['contact'] !== null): ?>
                    <li><strong>Contact:</strong> <?= e($cafe['contact']) ?></li>
                <?php endif; ?>
                <?php if ($cafe['hours'] === null && $cafe['address'] === null): ?>
                    <li><a href="<?= e(url('/contact.php')) ?>">How pickup &amp; order support work</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <span>ThirdBrew Cafe</span>
        <span>Order ahead · Pick up at the cafe · Pay when you collect</span>
    </div>
</footer>
<?php endif; ?>
<div class="modal-backdrop" id="tb-dialog" role="dialog" aria-modal="true" aria-labelledby="tb-dialog-title" hidden>
    <div class="modal-card" role="document">
        <div class="modal-header">
            <h2 id="tb-dialog-title">Confirm action</h2>
            <button type="button" class="modal-close" data-dialog-close aria-label="Close dialog">×</button>
        </div>
        <div class="modal-body" id="tb-dialog-body"></div>
        <div class="modal-footer" id="tb-dialog-footer"></div>
    </div>
</div>
<script src="<?= e(url('/assets/ui.js', ['v' => $jsVersion])) ?>" defer></script>
</body>
</html>
    <?php
}

function read_page(callable $read, int $status = 400): mixed
{
    try {
        return $read();
    } catch (ValidationError $error) {
        page_error($status, $error->getMessage());
    }
}
