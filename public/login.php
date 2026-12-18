<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
if ($user = current_user()) {
    redirect($user['role'] === 'admin' ? '/admin/index.php' : '/account.php');
}
$nextTarget = safe_return_target($_GET['next'] ?? null, ['/menu.php', '/cart.php', '/checkout.php', '/index.php']);
$nextValue = $nextTarget !== null
    ? $nextTarget['path'] . ($nextTarget['params'] ? '?' . http_build_query($nextTarget['params']) : '')
    : null;
page_start('Customer sign in');
?>
<div class="auth-copy">
    <p class="hero-eyebrow">ThirdBrew Cafe · Pickup Ordering</p>
    <h1>Welcome back!</h1>
    <p>Sign in to add items to your cart, place an order ahead, and track when it is Ready for Pickup. You always pay at the cafe.</p>
</div>
<section class="auth-card" aria-label="Customer sign in">
    <h2>Customer sign in</h2>
    <?php
    credentials_form('login', null, $nextValue);
    echo '<p>New to ThirdBrew? <a href="' . e(url('/register.php')) . '">Create Account</a>.</p>';
    echo '<p class="auth-back-link"><a href="' . e(url('/menu.php')) . '">← Back to menu</a></p>';
    ?>
</section>
<?php page_end(); ?>
