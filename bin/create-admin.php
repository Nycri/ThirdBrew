<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

ini_set('zend.exception_ignore_args', '1');
ini_set('display_errors', '0');

require __DIR__ . '/../app/config/database.php';
require __DIR__ . '/../app/helpers/validation.php';
require __DIR__ . '/../app/models/users.php';

if ($argc !== 3) {
    fwrite(STDERR, "Usage: php bin/create-admin.php USERNAME \"DISPLAY NAME\"\n");
    exit(1);
}

try {
    $input = ['username' => $argv[1], 'display_name' => $argv[2]];
    $username = username_input($input);
    $name = text_input($input, 'display_name', 100, 'Display name');
    fwrite(STDOUT, "New administrator password (terminal input may be visible): ");
    $password = rtrim((string) fgets(STDIN), "\r\n");
    fwrite(STDOUT, 'Confirm administrator password: ');
    $confirmation = rtrim((string) fgets(STDIN), "\r\n");
    if ($password !== $confirmation) {
        throw new ValidationError('Passwords do not match.');
    }

    create_user($name, $username, password_input(['password' => $password]), 'admin');
    fwrite(STDOUT, "Administrator account created.\n");
} catch (ValidationError $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
} catch (PDOException $error) {
    error_log((string) $error);
    fwrite(STDERR, "Unable to create the account. Check the database configuration and schema.\n");
    exit(1);
}

