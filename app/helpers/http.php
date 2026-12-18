<?php
declare(strict_types=1);

function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path, array $parameters = []): string
{
    return rtrim(config('base_path'), '/') . '/' . ltrim($path, '/')
        . ($parameters ? '?' . http_build_query($parameters) : '');
}

function redirect(string $path, array $parameters = []): never
{
    header('Location: ' . url($path, $parameters), true, 303);
    exit;
}

function flash(string $type, string $message, ?string $actionLabel = null, ?string $actionUrl = null): void
{
    $entry = ['type' => $type, 'message' => $message];
    if ($actionLabel !== null && $actionUrl !== null) {
        $entry['action_label'] = $actionLabel;
        $entry['action_url'] = $actionUrl;
    }
    $_SESSION['flash'][] = $entry;
}

function cafe_details(): array
{
    $address = trim((string) config_optional('cafe_address', ''));
    $hours = trim((string) config_optional('cafe_hours', ''));
    $contact = trim((string) config_optional('cafe_contact', ''));

    return [
        'address' => $address !== '' ? $address : null,
        'hours' => $hours !== '' ? $hours : null,
        'contact' => $contact !== '' ? $contact : null,
    ];
}

function safe_return_target(mixed $raw, array $allowedPaths): ?array
{
    if (!is_string($raw) || $raw === '' || str_contains($raw, "\0") || str_contains($raw, "\r") || str_contains($raw, "\n")) {
        return null;
    }
    $parsed = parse_url($raw);
    if (!is_array($parsed) || isset($parsed['scheme']) || isset($parsed['host']) || isset($parsed['user'])) {
        return null;
    }
    $path = $parsed['path'] ?? '';
    if (!in_array($path, $allowedPaths, true)) {
        return null;
    }
    $params = [];
    if (isset($parsed['query']) && is_string($parsed['query'])) {
        parse_str($parsed['query'], $decoded);
        foreach (['q', 'group', 'category', 'availability', 'featured', 'status', 'view', 'active'] as $key) {
            if (isset($decoded[$key]) && is_string($decoded[$key]) && strlen($decoded[$key]) <= 120) {
                $params[$key] = $decoded[$key];
            }
        }
    }
    return ['path' => $path, 'params' => $params];
}

function current_display_time(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone(config('timezone'))))->format('g:i A T');
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        page_error(405, 'Use the form to submit this request.');
    }
    $token = $_POST['csrf'] ?? null;
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        page_error(403, 'Your form session expired. Return to the page and try again.');
    }
}

function page_error(int $status, string $message): never
{
    http_response_code($status);
    $title = match ($status) {
        404 => 'Page not found',
        403 => 'Access denied',
        default => 'Request error',
    };
    page_start($title);
    echo '<section class="error-content"><span class="error-code">' . e($status) . '</span>';
    echo '<h1>' . e($title) . '</h1><p>' . e($message) . '</p>';
    echo '<a class="button button--cream" href="' . e(url('/index.php')) . '">Go back home</a></section>';
    page_end();
    exit;
}

function display_date(string $utc): string
{
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone(config('timezone')))
        ->format('M j, Y g:i A T');
}

function pesos(string $value): string
{
    [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '00');
    return '₱' . number_format((int) $whole) . '.' . $fraction;
}

