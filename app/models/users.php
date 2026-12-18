<?php
declare(strict_types=1);

function create_user(string $displayName, string $username, string $password, string $role): void
{
    try {
        query('INSERT INTO users (display_name, username, password_hash, role) VALUES (?, ?, ?, ?)',
            [$displayName, $username, password_hash($password, PASSWORD_DEFAULT), $role]);
    } catch (PDOException $error) {
        if (db_error($error, 1062)) {
            throw new ValidationError('That username is already in use.');
        }
        throw $error;
    }
}

function save_account(int $id, string $name, string $username): void
{
    try {
        query('UPDATE users SET display_name = ?, username = ? WHERE id = ? AND role = ? AND is_active = 1',
            [$name, $username, $id, 'customer']);
    } catch (PDOException $error) {
        if (db_error($error, 1062)) {
            throw new ValidationError('That username is already in use.');
        }
        throw $error;
    }
}

function customers(string $search, string $active = ''): array
{
    $sql = "SELECT u.id, u.display_name, u.username, u.is_active, u.created_at,
            (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS order_count,
            (SELECT MAX(o.created_at) FROM orders o WHERE o.user_id = u.id) AS last_order_at
        FROM users u WHERE u.role = 'customer'
        AND (LOCATE(?, u.username) > 0 OR LOCATE(?, u.display_name) > 0)";
    $parameters = [$search, $search];
    if ($active !== '') {
        $sql .= ' AND u.is_active = ?';
        $parameters[] = $active;
    }
    return query($sql . ' ORDER BY u.username', $parameters)->fetchAll();
}

function customer_counts(): array
{
    $row = query(
        "SELECT
            COUNT(*) AS total,
            COUNT(CASE WHEN is_active = 1 THEN 1 END) AS active,
            COUNT(CASE WHEN is_active = 0 THEN 1 END) AS inactive
         FROM users WHERE role = 'customer'"
    )->fetch();

    return [
        'total' => (int) ($row['total'] ?? 0),
        'active' => (int) ($row['active'] ?? 0),
        'inactive' => (int) ($row['inactive'] ?? 0),
    ];
}

function customer_details(int $id): array
{
    $customer = query(
        "SELECT id, display_name, username, is_active, created_at
         FROM users WHERE id = ? AND role = 'customer'",
        [$id]
    )->fetch();
    if (!$customer) {
        throw new ValidationError('Customer account not found.');
    }

    $stats = query(
        "SELECT
            COUNT(*) AS order_count,
            COUNT(CASE WHEN status IN ('Pending', 'Confirmed', 'Preparing', 'Ready for Pickup') THEN 1 END) AS active_orders,
            COUNT(CASE WHEN status = 'Completed' THEN 1 END) AS completed_orders,
            COALESCE(SUM(CASE WHEN status = 'Completed' THEN total_amount END), 0.00) AS completed_value
         FROM orders WHERE user_id = ?",
        [$id]
    )->fetch();

    $customer['stats'] = $stats;
    $customer['orders'] = orders($id);
    return $customer;
}

function set_customer_active(int $id, string $active): void
{
    $customer = query("SELECT id FROM users WHERE id = ? AND role = 'customer'", [$id])->fetch();
    if (!$customer) {
        throw new ValidationError('Customer account not found.');
    }
    query("UPDATE users SET is_active = ? WHERE id = ? AND role = 'customer'", [$active, $id]);
}

