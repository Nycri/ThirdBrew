<?php
declare(strict_types=1);

require __DIR__ . '/../../app/bootstrap.php';
if ($user = current_user()) {
    if ($user['role'] !== 'admin') {
        page_error(403, 'Sign out of your customer account to use the admin sign-in form.');
    }
    redirect('/admin/index.php');
}
page_start('Administrator sign in');
?>
<div class="auth-copy"><h1>ThirdBrew</h1><p class="auth-subtitle">Admin Portal</p><p>Manage. Monitor. Grow.</p></div>
<section class="auth-card" aria-label="Administrator sign in">
    <h2>Administrator log in</h2>
<?php
credentials_form('admin_login');
echo '<p><a href="' . e(url('/index.php')) . '">Back to the store</a></p>';
echo '</section>';
page_end();

