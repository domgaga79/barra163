<?php
declare(strict_types=1);
ini_set('display_errors', '0');
error_reporting(E_ALL);

define('BARRA_ROOT', dirname(__DIR__));
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Domain.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/PublicBooking.php';

function config(): array
{
    static $config;
    if ($config === null) {
        $path = getenv('BARRA_CONFIG') ?: BARRA_ROOT . '/config/config.php';
        if (!is_file($path)) {
            throw new RuntimeException('Configuração ausente. Siga o guia INSTALAR.md.');
        }
        $config = require $path;
        if (!is_array($config)) {
            throw new RuntimeException('Configuração inválida.');
        }
        date_default_timezone_set($config['timezone'] ?? 'America/Bahia');
    }
    return $config;
}

function app_url(string $path = ''): string
{
    return rtrim(config()['app_url'], '/') . ($path === '' ? '' : '/' . ltrim($path, '/'));
}

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function security_headers(bool $private = true): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
    if ($private) {
        header('Cache-Control: no-store, private');
        header('X-Robots-Tag: noindex, nofollow');
    }
}

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    exit;
}

function log_error(Throwable $e): string
{
    $ref = bin2hex(random_bytes(4));
    $dir = BARRA_ROOT . '/storage/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    error_log(date('c') . " [$ref] " . get_class($e) . ': ' . $e->getMessage() . "\n", 3, $dir . '/app.log');
    return $ref;
}
