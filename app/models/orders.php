<?php
declare(strict_types=1);

const ORDER_TRANSITIONS = [
    'Pending' => ['Confirmed', 'Cancelled'],
    'Confirmed' => ['Preparing', 'Cancelled'],
    'Preparing' => ['Ready for Pickup'],
    'Ready for Pickup' => ['Completed'],
    'Completed' => [],
    'Cancelled' => [],
];

function find_checkout(int $userId, string $token): int
{
    return (int) query('SELECT id FROM orders WHERE user_id = ? AND checkout_token = ?',
        [$userId, $token])->fetchColumn();
}

function place_order(int $userId, string $token, string $notes): int
{
    if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
        throw new ValidationError('Open checkout again to get a valid confirmation form.');
    }
    $previous = find_checkout($userId, $token);
    if ($previous) {
        return $previous;
    }

    $checkout = $_SESSION['checkout'] ?? [];
    if (!hash_equals($checkout['token'] ?? '', $token)) {
        throw new ValidationError('Your checkout form is out of date. Review the cart and try again.');
    }
    $cart = cart_items();
    $insertedOrderId = null;
    try {
        $id = transaction(static function () use ($userId, $cart, $checkout, $token, $notes, &$insertedOrderId): int {
            $active = query("SELECT id FROM users WHERE id = ? AND role = 'customer' AND is_active = 1 FOR UPDATE",
                [$userId])->fetchColumn();
            if (!$active) {
                throw new ValidationError('Your customer account is no longer active.');
            }
            if ($cart === []) {
                throw new ValidationError('Your cart is empty.');
            }
            $summary = cart_summary($cart, true);
            if (!$summary['valid']) {
                throw new ValidationError('A cart item is unavailable or invalid. Update your cart before checking out.');
            }
            if ($checkout['context'] !== checkout_context($userId, $summary)) {
                throw new ValidationError('Your cart details changed. Review the updated checkout summary.');
            }

            $reference = 'TB-' . strtoupper(bin2hex(random_bytes(10)));
            query('INSERT INTO orders (user_id, order_number, total_amount, customer_notes, checkout_token)
                VALUES (?, ?, ?, ?, ?)', [$userId, $reference, decimal($summary['total']), $notes === '' ? null : $notes, $token]);
            $id = (int) db()->lastInsertId();
            $insertedOrderId = $id;
            $insert = db()->prepare('INSERT INTO order_items
                (order_id, menu_item_id, item_name_snapshot, unit_price, quantity) VALUES (?, ?, ?, ?, ?)');
            foreach ($summary['lines'] as $line) {
                $insert->execute([$id, $line['id'], $line['name'], $line['price'], $line['quantity']]);
            }
            return $id;
        });
    } catch (Throwable $error) {
        if ($insertedOrderId !== null) {
            try {
                // On InnoDB, transaction() already rolled back; on MyISAM (e.g., InfinityFree), remove partial rows.
                if (query('SELECT 1 FROM orders WHERE id = ?', [$insertedOrderId])->fetchColumn()) {
                    query('DELETE FROM order_items WHERE order_id = ?', [$insertedOrderId]);
                    query('DELETE FROM orders WHERE id = ?', [$insertedOrderId]);
                }
            } catch (Throwable $cleanupError) {
                error_log('ThirdBrew partial order cleanup failed: ' . $cleanupError);
            }
        }
        if ($error instanceof PDOException && db_error($error, 1062) && ($previous = find_checkout($userId, $token))) {
            return $previous;
        }
        throw $error;
    }
    unset($_SESSION['cart'], $_SESSION['checkout']);
    return $id;
}

const ACTIVE_ORDER_STATUSES = ['Pending', 'Confirmed', 'Preparing', 'Ready for Pickup'];
const ARCHIVED_ORDER_STATUSES = ['Completed', 'Cancelled'];

function orders(?int $userId, string $reference = '', string $status = '', string $view = ''): array
{
    $summaryColumns = '(SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.order_id = o.id) AS item_count,
        (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS line_count,
        (SELECT oi.item_name_snapshot FROM order_items oi WHERE oi.order_id = o.id ORDER BY oi.id LIMIT 1) AS first_item_name';

    if ($userId !== null) {
        $sql = 'SELECT o.id, o.order_number, o.status, o.total_amount, o.created_at, ' . $summaryColumns . '
            FROM orders o WHERE o.user_id = ?';
        $parameters = [$userId];
        if ($view === 'active') {
            $sql .= " AND o.status IN ('Pending', 'Confirmed', 'Preparing', 'Ready for Pickup')";
        } elseif ($view === 'completed') {
            $sql .= " AND o.status = 'Completed'";
        } elseif ($view === 'cancelled') {
            $sql .= " AND o.status = 'Cancelled'";
        }
        return query($sql . ' ORDER BY o.id DESC', $parameters)->fetchAll();
    }

    $sql = 'SELECT o.id, o.order_number, o.status, o.total_amount, o.created_at, o.customer_notes,
            u.display_name, u.username, ' . $summaryColumns . '
        FROM orders o JOIN users u ON u.id = o.user_id WHERE 1 = 1';
    $parameters = [];
    if ($reference !== '') {
        $sql .= ' AND (LOCATE(?, o.order_number) > 0 OR LOCATE(?, u.display_name) > 0 OR LOCATE(?, u.username) > 0)';
        $parameters[] = $reference;
        $parameters[] = $reference;
        $parameters[] = $reference;
    }
    if ($status !== '') {
        $sql .= ' AND o.status = ?';
        $parameters[] = $status;
    } elseif ($view === 'active') {
        $sql .= " AND o.status IN ('Pending', 'Confirmed', 'Preparing', 'Ready for Pickup')";
    } elseif ($view === 'archived') {
        $sql .= " AND o.status IN ('Completed', 'Cancelled')";
    }

    $orderClause = $view === 'active'
        ? " ORDER BY FIELD(o.status, 'Pending', 'Confirmed', 'Preparing', 'Ready for Pickup'), o.id ASC"
        : ' ORDER BY o.id DESC';

    return query($sql . $orderClause, $parameters)->fetchAll();
}

function order_status_counts(?int $userId = null): array
{
    $counts = [
        'all' => 0,
        'active' => 0,
        'archived' => 0,
        'Pending' => 0,
        'Confirmed' => 0,
        'Preparing' => 0,
        'Ready for Pickup' => 0,
        'Completed' => 0,
        'Cancelled' => 0,
    ];
    $rows = $userId === null
        ? query('SELECT status, COUNT(*) AS total FROM orders GROUP BY status')->fetchAll()
        : query('SELECT status, COUNT(*) AS total FROM orders WHERE user_id = ? GROUP BY status', [$userId])->fetchAll();

    foreach ($rows as $row) {
        $status = (string) $row['status'];
        $total = (int) $row['total'];
        if (array_key_exists($status, $counts)) {
            $counts[$status] = $total;
            $counts['all'] += $total;
            if (in_array($status, ACTIVE_ORDER_STATUSES, true)) {
                $counts['active'] += $total;
            } else {
                $counts['archived'] += $total;
            }
        }
    }

    return $counts;
}

function next_actionable_order(int $excludeId): ?array
{
    $pending = query(
        "SELECT id, order_number, status FROM orders WHERE id <> ? AND status = 'Pending' ORDER BY id ASC LIMIT 1",
        [$excludeId]
    )->fetch();
    if ($pending) {
        return $pending;
    }

    $active = query(
        "SELECT id, order_number, status FROM orders
         WHERE id <> ? AND status IN ('Confirmed', 'Preparing', 'Ready for Pickup')
         ORDER BY FIELD(status, 'Confirmed', 'Preparing', 'Ready for Pickup'), id ASC LIMIT 1",
        [$excludeId]
    )->fetch();

    return $active ?: null;
}

function recent_orders(int $limit = 5): array
{
    if ($limit < 1 || $limit > 100) {
        throw new InvalidArgumentException('Recent order limit must be between 1 and 100.');
    }

    return query('SELECT o.id, o.order_number, o.status, o.total_amount, o.created_at, o.customer_notes,
            u.display_name, u.username,
            (SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.order_id = o.id) AS item_count,
            (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS line_count,
            (SELECT oi.item_name_snapshot FROM order_items oi WHERE oi.order_id = o.id ORDER BY oi.id LIMIT 1) AS first_item_name
        FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.id DESC LIMIT ' . $limit)->fetchAll();
}

function dashboard_recent_trend(int $days = 7): array
{
    $timezone = new DateTimeZone(config('timezone'));
    $today = new DateTimeImmutable('today', $timezone);
    $buckets = [];
    for ($offset = $days - 1; $offset >= 0; --$offset) {
        $day = $today->modify("-{$offset} days");
        $key = $day->format('Y-m-d');
        $buckets[$key] = [
            'date' => $key,
            'label' => $day->format('M j'),
            'weekday' => $day->format('D'),
            'count' => 0,
            'value_cents' => 0,
        ];
    }

    $rows = query(
        "SELECT created_at, total_amount FROM orders
         WHERE status = 'Completed' AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL ? DAY)",
        [$days + 2]
    )->fetchAll();

    $utc = new DateTimeZone('UTC');
    foreach ($rows as $row) {
        $localDate = (new DateTimeImmutable((string) $row['created_at'], $utc))
            ->setTimezone($timezone)
            ->format('Y-m-d');
        if (isset($buckets[$localDate])) {
            ++$buckets[$localDate]['count'];
            $buckets[$localDate]['value_cents'] += cents((string) $row['total_amount']);
        }
    }

    return array_values($buckets);
}

function dashboard_top_items(int $limit = 5): array
{
    if ($limit < 1 || $limit > 20) {
        throw new InvalidArgumentException('Top items limit must be between 1 and 20.');
    }

    return query(
        "SELECT oi.item_name_snapshot AS name,
                SUM(oi.quantity) AS total_qty,
                SUM(oi.unit_price * oi.quantity) AS total_sales
         FROM order_items oi
         JOIN orders o ON o.id = oi.order_id
         WHERE o.status = 'Completed'
         GROUP BY oi.item_name_snapshot
         ORDER BY total_qty DESC, total_sales DESC, oi.item_name_snapshot ASC
         LIMIT " . $limit
    )->fetchAll();
}

function order_details(int $id, ?int $userId): array
{
    if ($userId === null) {
        $order = query('SELECT o.*, u.display_name, u.username FROM orders o
            JOIN users u ON u.id = o.user_id WHERE o.id = ?', [$id])->fetch();
    } else {
        $order = query('SELECT id, order_number, total_amount, status, customer_notes, created_at
            FROM orders WHERE id = ? AND user_id = ?', [$id, $userId])->fetch();
    }
    if (!$order) {
        throw new ValidationError('Order not found.');
    }

    $order['items'] = query('SELECT item_name_snapshot, unit_price, quantity FROM order_items
        WHERE order_id = ? ORDER BY id', [$id])->fetchAll();
    return $order;
}

function change_order_status(int $id, string $status): void
{
    transaction(static function () use ($id, $status): void {
        $current = query('SELECT status FROM orders WHERE id = ? FOR UPDATE', [$id])->fetchColumn();
        if (!$current) {
            throw new ValidationError('Order not found.');
        }
        if (!in_array($status, ORDER_TRANSITIONS[$current], true)) {
            throw new ValidationError('That status change is not allowed for this order.');
        }
        query('UPDATE orders SET status = ? WHERE id = ?', [$status, $id]);
    });
}

function dashboard_stats(): array
{
    return query("SELECT
        (SELECT COUNT(*) FROM users WHERE role = 'customer') AS customers,
        (SELECT COUNT(*) FROM menu_items) AS menu_items,
        (SELECT COUNT(*) FROM menu_items WHERE is_available = 1) AS available_items,
        COUNT(*) AS orders,
        COUNT(CASE WHEN status = 'Pending' THEN 1 END) AS pending_orders,
        COUNT(CASE WHEN status = 'Completed' THEN 1 END) AS completed_orders,
        COALESCE(SUM(CASE WHEN status = 'Completed' THEN total_amount END), 0.00) AS completed_value
        FROM orders")->fetch();
}

