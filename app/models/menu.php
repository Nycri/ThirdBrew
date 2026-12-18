<?php
declare(strict_types=1);

const MENU_GROUPS = ['Drinks', 'Foods', 'Pastries and Desserts'];

function categories(): array
{
    return query('SELECT id, name, menu_group FROM categories ORDER BY menu_group, name')->fetchAll();
}

function categories_with_counts(bool $public = true): array
{
    $availability = $public ? ' AND m.is_available = 1' : '';
    return query(
        'SELECT c.id, c.name, c.menu_group, COUNT(m.id) AS item_count
         FROM categories c
         LEFT JOIN menu_items m ON m.category_id = c.id' . $availability . '
         GROUP BY c.id, c.name, c.menu_group
         ORDER BY c.menu_group, c.name'
    )->fetchAll();
}

function menu_admin_counts(): array
{
    $row = query(
        'SELECT
            COUNT(*) AS total,
            COUNT(CASE WHEN is_available = 1 THEN 1 END) AS available,
            COUNT(CASE WHEN is_available = 0 THEN 1 END) AS unavailable,
            COUNT(CASE WHEN is_featured = 1 THEN 1 END) AS featured
         FROM menu_items'
    )->fetch();

    return [
        'total' => (int) ($row['total'] ?? 0),
        'available' => (int) ($row['available'] ?? 0),
        'unavailable' => (int) ($row['unavailable'] ?? 0),
        'featured' => (int) ($row['featured'] ?? 0),
    ];
}

function set_menu_item_availability(int $id, string $available): array
{
    return transaction(static function () use ($id, $available): array {
        $item = menu_item($id, true);
        query('UPDATE menu_items SET is_available = ? WHERE id = ?', [$available, $id]);
        $item['is_available'] = (int) $available;
        return $item;
    });
}

function category(int $id): array
{
    return query('SELECT id, name, menu_group FROM categories WHERE id = ?', [$id])->fetch()
        ?: throw new ValidationError('Category not found.');
}

function save_category(?int $id, string $name, string $group): void
{
    try {
        if ($id === null) {
            query('INSERT INTO categories (name, menu_group) VALUES (?, ?)', [$name, $group]);
        } else {
            category($id);
            query('UPDATE categories SET name = ?, menu_group = ? WHERE id = ?', [$name, $group, $id]);
        }
    } catch (PDOException $error) {
        if (db_error($error, 1062)) {
            throw new ValidationError('That category already exists in this menu group.');
        }
        throw $error;
    }
}

function delete_category(int $id): void
{
    if (query('SELECT 1 FROM menu_items WHERE category_id = ? LIMIT 1', [$id])->fetchColumn()) {
        throw new ValidationError('Move or remove all menu items in this category before deleting it.');
    }
    try {
        if (!query('DELETE FROM categories WHERE id = ?', [$id])->rowCount()) {
            throw new ValidationError('Category not found.');
        }
    } catch (PDOException $error) {
        if (db_error($error, 1451)) {
            throw new ValidationError('Move or remove all menu items in this category before deleting it.');
        }
        throw $error;
    }
}

function menu_items(array $filters, bool $public = true, bool $featured = false): array
{
    $conditions = [];
    $parameters = [];

    if ($public) {
        $conditions[] = 'm.is_available = 1';
    } elseif ($filters['availability'] !== '') {
        $conditions[] = 'm.is_available = ?';
        $parameters[] = $filters['availability'];
    }
    if ($featured || ($filters['featured'] ?? '') === '1') {
        $conditions[] = 'm.is_featured = 1';
    }
    if ($filters['group'] !== '') {
        $conditions[] = 'c.menu_group = ?';
        $parameters[] = $filters['group'];
    }
    if ($filters['category'] !== null) {
        $conditions[] = 'm.category_id = ?';
        $parameters[] = $filters['category'];
    }
    if ($filters['q'] !== '') {
        $conditions[] = 'LOCATE(?, m.name) > 0';
        $parameters[] = $filters['q'];
    }

    $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    return query('SELECT m.*, c.name AS category_name, c.menu_group FROM menu_items m
        JOIN categories c ON c.id = m.category_id' . $where . ' ORDER BY c.menu_group, c.name, m.name',
        $parameters)->fetchAll();
}

function menu_item(int $id, bool $lock = false): array
{
    return query('SELECT * FROM menu_items WHERE id = ?' . ($lock ? ' FOR UPDATE' : ''), [$id])->fetch()
        ?: throw new ValidationError('Menu item not found.');
}

function menu_filters(array $input, bool $admin = false): array
{
    $group = choice($input['group'] ?? '', ['', ...MENU_GROUPS], 'menu group');
    $category = ($input['category'] ?? '') === '' ? null : positive_int($input['category'], 'Category');
    return [
        'q' => text_input($input, 'q', 120, 'Search', false),
        'group' => $group,
        'category' => $category,
        'availability' => $admin ? choice($input['availability'] ?? '', ['', '0', '1'], 'availability') : '',
        'featured' => $admin ? choice($input['featured'] ?? '', ['', '1'], 'featured filter') : '',
    ];
}

function save_menu_item(?int $id, array $fields, ?array $upload): void
{
    $newImage = store_image($upload);
    try {
        $previousImage = transaction(static function () use ($id, $fields, $newImage): ?string {
            if (!query('SELECT 1 FROM categories WHERE id = ? LIMIT 1', [$fields[0]])->fetchColumn()) {
                throw new ValidationError('Choose an existing category.');
            }
            $previous = $id === null ? null : menu_item($id, true);
            $values = [...$fields, $newImage ?? $previous['image_path'] ?? null];
            if ($id === null) {
                query('INSERT INTO menu_items
                    (category_id, name, description, price, is_available, is_featured, image_path)
                    VALUES (?, ?, ?, ?, ?, ?, ?)', $values);
            } else {
                query('UPDATE menu_items SET category_id = ?, name = ?, description = ?, price = ?,
                    is_available = ?, is_featured = ?, image_path = ? WHERE id = ?', [...$values, $id]);
            }
            return $previous['image_path'] ?? null;
        });
    } catch (Throwable $error) {
        remove_image($newImage);
        if ($error instanceof PDOException && db_error($error, 1452)) {
            throw new ValidationError('Choose an existing category.');
        }
        throw $error;
    }
    if ($newImage !== null) {
        remove_image($previousImage);
    }
}

function delete_menu_item(int $id): void
{
    try {
        $image = transaction(static function () use ($id): ?string {
            $item = menu_item($id, true);
            if (query('SELECT 1 FROM order_items WHERE menu_item_id = ? LIMIT 1', [$id])->fetchColumn()) {
                throw new ValidationError('This product has order history. Mark it unavailable to hide it from the menu.');
            }
            query('DELETE FROM menu_items WHERE id = ?', [$id]);
            return $item['image_path'];
        });
    } catch (PDOException $error) {
        if (db_error($error, 1451)) {
            throw new ValidationError('This product has order history. Mark it unavailable to hide it from the menu.');
        }
        throw $error;
    }
    remove_image($image);
}

