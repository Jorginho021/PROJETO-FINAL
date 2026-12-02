<?php
declare(strict_types=1);

date_default_timezone_set(getenv('FUT7_TIMEZONE') ?: 'America/Sao_Paulo');

$baseUrl = '/' . trim(getenv('FUT7_BASE_URL') ?: '/fut7', '/');
define('FUT7_BASE_URL', $baseUrl === '/' ? '' : $baseUrl);
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_name('fut7_session');
session_set_cookie_params([
    'path' => FUT7_BASE_URL !== '' ? FUT7_BASE_URL : '/',
    'httponly' => true,
    'secure' => $https,
    'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function db(): PDO
{
    static $pdo;
    if (!$pdo instanceof PDO) {
        $pdo = require __DIR__ . '/database.php';
    }

    return $pdo;
}

function url(string $path = ''): string
{
    return FUT7_BASE_URL . ($path === '' ? '' : '/' . ltrim($path, '/'));
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $message;
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(400);
        exit('Sessão expirada ou formulário inválido. Volte e tente novamente.');
    }
}

function require_auth(): void
{
    if (empty($_SESSION['user'])) {
        flash('error', 'Entre com sua conta para continuar.');
        redirect('login.php');
    }
}

function require_admin(): void
{
    require_auth();
    if ((current_user()['perfil'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Você não tem permissão para acessar esta página.');
    }
}

function money(float|string $amount): string
{
    return 'R$ ' . number_format((float) $amount, 2, ',', '.');
}

function date_br(?string $date, string $format = 'd/m/Y H:i'): string
{
    if (!$date) {
        return '—';
    }

    return (new DateTimeImmutable($date))->format($format);
}

function date_long_br(DateTimeImmutable $date): string
{
    $weekdays = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
    $months = [1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

    return $weekdays[(int) $date->format('w')] . ', ' . $date->format('d') . ' de ' . $months[(int) $date->format('n')];
}

function current_user(): array
{
    return $_SESSION['user'] ?? [];
}

function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Método não permitido.');
    }
}
