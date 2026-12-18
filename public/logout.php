<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require_post();
$admin = (current_user()['role'] ?? null) === 'admin';
sign_out();
redirect($admin ? '/admin/login.php' : '/index.php');

