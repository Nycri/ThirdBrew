<?php
declare(strict_types=1);

function config_all(): array
{
    static $settings;
    if ($settings === null) {
        $override = getenv('THIRDBREW_CONFIG');
        $local = __DIR__ . '/local.php';
        if ($override && !is_file($override)) {
            throw new RuntimeException('The configured ThirdBrew settings file does not exist.');
        }
        $settings = require ($override ?: (is_file($local) ? $local : __DIR__ . '/example.php'));
    }

    return $settings;
}

function config(string $key): mixed
{
    return config_all()[$key];
}

function config_optional(string $key, mixed $default = null): mixed
{
    $settings = config_all();
    return array_key_exists($key, $settings) ? $settings[$key] : $default;
}

function db(): PDO
{
    static $connection;
    if ($connection === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            config('db_host'),
            config('db_port'),
            config('db_name')
        );
        $connection = new PDO($dsn, config('db_user'), config('db_password'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $connection->exec("SET time_zone = '+00:00'");
    }

    return $connection;
}

function query(string $sql, array $values = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($values);
    return $statement;
}

function transaction(callable $operation): mixed
{
    $connection = db();
    $connection->beginTransaction();
    try {
        $result = $operation();
        $connection->commit();
        return $result;
    } catch (Throwable $error) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $error;
    }
}

function db_error(PDOException $error, int $code): bool
{
    return (int) ($error->errorInfo[1] ?? 0) === $code;
}

