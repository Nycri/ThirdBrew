<?php
declare(strict_types=1);

function cart_items(): array
{
    return $_SESSION['cart'] ?? [];
}

function change_cart(int $id, string $operation, ?int $quantity = null): ?string
{
    $cart = cart_items();
    $itemName = null;
    if ($operation === 'remove') {
        $existing = query('SELECT name FROM menu_items WHERE id = ?', [$id])->fetchColumn();
        $itemName = is_string($existing) ? $existing : null;
        unset($cart[$id]);
    } else {
        if ($operation === 'update' && !isset($cart[$id])) {
            throw new ValidationError('This item is no longer in your cart.');
        }
        $item = menu_item($id);
        if (!$item['is_available']) {
            throw new ValidationError('That product is currently unavailable.');
        }
        $itemName = (string) $item['name'];
        $newQuantity = $quantity + ($operation === 'add' ? ($cart[$id] ?? 0) : 0);
        $cart[$id] = positive_int($newQuantity, 'Quantity', 99);
    }
    $_SESSION['cart'] = $cart;
    unset($_SESSION['checkout']);
    return $itemName;
}

function cart_summary(array $cart, bool $lock = false): array
{
    $lines = [];
    $total = 0;
    $valid = count($cart) > 0;
    if ($cart === []) {
        return compact('lines', 'total', 'valid');
    }

    ksort($cart, SORT_NUMERIC);
    $products = [];
    foreach (array_chunk(array_keys($cart), 500) as $ids) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $products += query("SELECT m.id, m.name, m.price, m.is_available, m.image_path,
                c.name AS category_name, c.menu_group
            FROM menu_items m
            JOIN categories c ON c.id = m.category_id
            WHERE m.id IN ($placeholders) ORDER BY m.id" . ($lock ? ' FOR UPDATE' : ''), $ids)
            ->fetchAll(PDO::FETCH_UNIQUE);
    }

    foreach ($cart as $id => $quantity) {
        $product = $products[$id] ?? null;
        $available = $product && $product['is_available'] && is_int($quantity) && $quantity >= 1 && $quantity <= 99;
        $subtotal = $available ? cents($product['price']) * $quantity : 0;
        $total += $subtotal;
        $valid = $valid && $available;
        $lines[] = [
            'id' => $id, 'quantity' => $quantity, 'available' => $available, 'subtotal' => $subtotal,
            'name' => $product['name'] ?? 'Removed menu item', 'price' => $product['price'] ?? null,
            'image_path' => $product['image_path'] ?? null,
            'category_name' => $product['category_name'] ?? '',
            'menu_group' => $product['menu_group'] ?? '',
        ];
    }
    return compact('lines', 'total', 'valid');
}

function checkout_context(int $userId, array $summary): array
{
    $authoritative = array_map(static fn (array $line): array => [
        'id' => $line['id'],
        'name' => $line['name'],
        'price' => $line['price'],
        'quantity' => $line['quantity'],
        'available' => $line['available'],
    ], $summary['lines']);

    return [
        'user' => $userId,
        'signature' => hash('sha256', serialize($authoritative)),
    ];
}

function checkout_token(int $userId, array $summary): string
{
    $context = checkout_context($userId, $summary);
    $current = $_SESSION['checkout'] ?? [];
    if (($current['context'] ?? null) !== $context) {
        $_SESSION['checkout'] = ['context' => $context, 'token' => bin2hex(random_bytes(32))];
    }
    return $_SESSION['checkout']['token'];
}

