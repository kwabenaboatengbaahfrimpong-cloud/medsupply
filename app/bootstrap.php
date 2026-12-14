<?php
declare(strict_types=1);
// AI contribution: Codex generated the application bootstrap and request helpers.

define('ROOT', dirname(__DIR__));
// Shared school hosting can't set server environment variables, so a private
// config.local.php in the project root (outside the web folder, not in git) may set them with putenv().
// AI contribution: Claude added this for the school server deployment.
if (is_file(ROOT . '/config.local.php')) {
    require ROOT . '/config.local.php';
}
spl_autoload_register(function (string $class): void {
    if (str_starts_with($class, 'MedSupply\\')) {
        require ROOT . '/app/' . str_replace('\\', '/', substr($class, 10)) . '.php';
    }
});

function isSchoolEnvironment(): bool
{
    return match (getenv('MEDSUPPLY_ENV') ?: 'local') {
        'local' => false,
        'school' => true,
        default => throw new RuntimeException('Unknown MedSupply environment.'),
    };
}

function database(): PDO
{
    $dsn = getenv('MEDSUPPLY_DSN') ?: '';
    if (isSchoolEnvironment() && !str_starts_with($dsn, 'mysql:')) {
        throw new RuntimeException('School mode requires an explicit MySQL DSN.');
    }
    $dsn = $dsn !== '' ? $dsn : 'sqlite:' . ROOT . '/var/demo.sqlite';
    $db = new PDO($dsn, getenv('MEDSUPPLY_DB_USER') ?: null, getenv('MEDSUPPLY_DB_PASSWORD') ?: null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec('PRAGMA busy_timeout = 5000');
    }
    return $db;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(int|string $pesewas): string
{
    return 'GH₵ ' . number_format((int) $pesewas / 100, 2);
}

function token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e(token()) . '">';
}

function url(string $page, array $params = []): string
{
    return '?' . http_build_query(['page' => $page] + $params);
}

function go(string $page, array $params = []): never
{
    header('Location: ' . url($page, $params), true, 303);
    exit;
}

function input(string $key, array $source = []): string
{
    return is_string($source[$key] ?? null) ? trim($source[$key]) : '';
}
