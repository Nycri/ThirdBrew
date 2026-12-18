<?php
declare(strict_types=1);

final class ValidationError extends RuntimeException
{
}

function text_input(array $input, string $key, int $max, string $label, bool $required = true): string
{
    $value = $input[$key] ?? '';
    if (!is_string($value) || !preg_match('//u', $value) || str_contains($value, "\0")) {
        throw new ValidationError("$label is invalid.");
    }

    $value = trim($value);
    $length = preg_match_all('/./us', $value);
    if (($required && $length === 0) || $length > $max) {
        $rule = $required ? "must contain 1 to $max characters" : "must contain at most $max characters";
        throw new ValidationError("$label $rule.");
    }

    return $value;
}

function choice(mixed $value, array $allowed, string $label): string
{
    if (!in_array($value, $allowed, true)) {
        throw new ValidationError("Choose a valid $label.");
    }
    return $value;
}

function positive_int(mixed $value, string $label, int $max = 4294967295): int
{
    $number = is_scalar($value) && !is_bool($value) && !is_float($value)
        ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $max]])
        : false;
    if ($number === false) {
        throw new ValidationError("$label must be a whole number between 1 and $max.");
    }
    return $number;
}

function username_input(array $input): string
{
    $username = strtolower(text_input($input, 'username', 32, 'Username'));
    if (!preg_match('/\A[a-z0-9_]{3,32}\z/', $username)) {
        throw new ValidationError('Use 3 to 32 letters, numbers, or underscores for your username.');
    }
    return $username;
}

function password_input(array $input): string
{
    $password = $input['password'] ?? '';
    if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72 ||
        str_contains($password, "\0")) {
        throw new ValidationError('Use a password between 8 and 72 bytes.');
    }
    return $password;
}

function price_input(array $input): string
{
    $price = text_input($input, 'price', 9, 'Price');
    if (!preg_match('/\A\d{1,6}(?:\.\d{1,2})?\z/', $price) || cents($price) === 0) {
        throw new ValidationError('Enter a price from 0.01 to 999999.99 with up to two decimal places.');
    }
    return decimal(cents($price));
}

function cents(string $value): int
{
    [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
    return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
}

function decimal(int $value): string
{
    return sprintf('%d.%02d', intdiv($value, 100), $value % 100);
}

