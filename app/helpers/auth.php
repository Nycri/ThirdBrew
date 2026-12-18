<?php
declare(strict_types=1);

function current_user(): ?array
{
    static $loaded = false;
    static $user;
    if (!$loaded) {
        $loaded = true;
        if (isset($_SESSION['user_id'])) {
            $user = query('SELECT id, display_name, username, role FROM users WHERE id = ? AND is_active = 1',
                [$_SESSION['user_id']])->fetch() ?: null;
            if ($user === null) {
                unset($_SESSION['user_id'], $_SESSION['checkout'], $_SESSION['cart'], $_SESSION['last_added_item']);
                session_regenerate_id(true);
                flash('error', 'Your account is no longer active. Please sign in again if it is reactivated.');
            }
        }
    }
    return $user;
}

function require_role(string $role): array
{
    $user = current_user();
    if ($user === null) {
        flash('error', 'Please sign in to continue.');
        redirect($role === 'admin' ? '/admin/login.php' : '/login.php');
    }
    if ($user['role'] !== $role) {
        page_error(403, 'You do not have access to this page.');
    }
    return $user;
}

function sign_in(string $username, string $password, string $role): void
{
    $user = query('SELECT id, password_hash, is_active FROM users WHERE username = ? AND role = ?',
        [$username, $role])->fetch();

    // Verify against a fixed dummy hash when there is no matching account.
    $hash = $user['password_hash'] ?? '$2y$10$tXn.5CrO3KdZTOVPT1XJJu3zoFqbAKGnbEudUQ3HGfSHjvvKm/nlS';
    if (!password_verify($password, $hash) || !$user || !$user['is_active']) {
        throw new ValidationError('The username or password is incorrect, or the account is inactive.');
    }

    session_regenerate_id(true);
    unset($_SESSION['csrf'], $_SESSION['checkout'], $_SESSION['flash']);
    $_SESSION['user_id'] = (int) $user['id'];
}

function sign_out(): void
{
    $_SESSION = [];
    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => $cookie['path'],
        'secure' => $cookie['secure'],
        'httponly' => $cookie['httponly'],
        'samesite' => $cookie['samesite'],
    ]);
    session_destroy();
}

