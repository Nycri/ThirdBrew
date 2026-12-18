<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
$user = require_role('customer');
page_start('My account');
?>
<p class="support-note">Update the display name and username linked to your ThirdBrew Cafe pickup orders.</p>
<div class="account-grid">
    <form class="form-panel admin-form" method="post" action="<?= e(url('/actions/customer.php')) ?>">
        <?php action_fields('account'); ?>
        <label>Display name <input name="display_name" maxlength="100" required value="<?= e($user['display_name']) ?>"></label>
        <label>Username <input name="username" minlength="3" maxlength="32" required value="<?= e($user['username']) ?>"></label>
        <p class="form-help">Use 3–32 letters, numbers, or underscores. Updating your profile keeps all existing order history intact.</p>
        <div class="form-actions">
            <button class="button button--primary" type="submit">Save account</button>
            <a class="text-link" href="<?= e(url('/my-orders.php')) ?>">View my order history →</a>
        </div>
    </form>
</div>
<?php page_end(); ?>
