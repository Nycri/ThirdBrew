<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
if ($user = current_user()) {
    redirect($user['role'] === 'admin' ? '/admin/index.php' : '/account.php');
}
page_start('Create Account');
?>
<div class="auth-copy">
    <p class="hero-eyebrow">ThirdBrew Cafe · Pickup Ordering</p>
    <h1>Make room for a good break.</h1>
    <p>Create a free account to order ahead for pickup, save your order history, and follow live pickup status updates.</p>
</div>
<section class="auth-card" aria-label="Create Account">
    <h2>Create Account</h2>
    <?php
    credentials_form('register', '');
    echo '<p>Already have an account? <a href="' . e(url('/login.php')) . '">Sign in</a>.</p>';
    ?>
</section>
<?php page_end(); ?>
