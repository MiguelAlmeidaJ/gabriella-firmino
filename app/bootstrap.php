<?php
declare(strict_types=1);

date_default_timezone_set('America/Sao_Paulo');
function config(): array {
    static $config;
    if ($config === null) {
        $path = __DIR__ . '/config.php';
        if (!is_file($path)) throw new RuntimeException('Configuração indisponível.');
        $config = require $path;
    }
    return $config;
}
function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $c = config();
        $pdo = new PDO(
            "mysql:host={$c['db_host']};port={$c['db_port']};dbname={$c['db_name']};charset=utf8mb4",
            $c['db_user'], $c['db_password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
        );
        $pdo->exec("SET time_zone = '+00:00'");
    }
    return $pdo;
}
function h(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('gabriella_session');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>(bool)(config()['secure_cookies'] ?? true),'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
function csrf(): string {
    start_session();
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}
function valid_csrf(mixed $value): bool {
    return is_string($value) && hash_equals(csrf(), $value);
}
function logged_in(): bool {
    start_session();
    if (!isset($_SESSION['admin_id'], $_SESSION['last_activity'])) return false;
    if (time() - (int)$_SESSION['last_activity'] > 3600) {
        unset($_SESSION['admin_id'], $_SESSION['admin_username'], $_SESSION['last_activity']);
        session_regenerate_id(true);
        return false;
    }
    $_SESSION['last_activity'] = time();
    return true;
}
function require_admin(): void {
    if (!logged_in()) { header('Location: login.php'); exit; }
    header('Cache-Control: no-store, private');
}
function browser_headers(): void {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
    header('Cache-Control: no-store');
}
function safe_error(Throwable $e): void { error_log('Gabriella app: ' . get_class($e) . ' code ' . $e->getCode()); }
function date_br(string $date): string {
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $d ? $d->format('d/m/Y') : $date;
}
function date_time_br(string $date): string {
    try { return (new DateTimeImmutable($date, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('America/Sao_Paulo'))->format('d/m/Y H:i'); }
    catch (Throwable) { return $date; }
}
