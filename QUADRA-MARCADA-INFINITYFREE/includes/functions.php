<?php
declare(strict_types=1);

date_default_timezone_set('America/Sao_Paulo');

if (!defined('FUT7_BASE_URL')) {
    $baseUrl = getenv('FUT7_BASE_URL');
    if ($baseUrl === false) {
        $localConfigPath = __DIR__ . '/../config/database.local.php';
        $localConfig = is_file($localConfigPath) ? require $localConfigPath : [];
        $baseUrl = is_array($localConfig) ? ($localConfig['base_url'] ?? '') : '';
    }
    define('FUT7_BASE_URL', rtrim((string) $baseUrl, '/'));
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

function db(): PDO
{
    static $connection;
    if (!$connection instanceof PDO) {
        $connection = require __DIR__ . '/../config/database.php';
    }
    return $connection;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return FUT7_BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $provided = $_POST['csrf_token'] ?? '';
    if (!is_string($provided) || !hash_equals(csrf_token(), $provided)) {
        http_response_code(419);
        exit('Sua sessão expirou. Atualize a página e tente novamente.');
    }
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

function require_login(): void
{
    $userId = filter_var($_SESSION['user']['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$userId) {
        flash('error', 'Entre com sua conta para acessar o sistema.');
        redirect('login.php');
    }

    $statement = db()->prepare('SELECT nome, email, perfil, status FROM usuarios WHERE id = ?');
    $statement->execute([$userId]);
    $user = $statement->fetch();
    if (!$user) {
        unset($_SESSION['user']);
        flash('error', 'Sua conta não está mais ativa. Entre novamente.');
        redirect('login.php');
    }
    if ($user['status'] !== 'ativo') {
        unset($_SESSION['user']);
        flash('error', 'Sua conta ainda aguarda aprovação do administrador.');
        redirect('login.php');
    }

    $_SESSION['user'] = [
        'id' => $userId,
        'name' => $user['nome'],
        'email' => $user['email'],
        'role' => $user['perfil'],
    ];
}

function require_admin(): void
{
    require_login();
    if (($_SESSION['user']['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Você não tem permissão para acessar esta página.');
    }
}

function format_money(mixed $amount): string
{
    return 'R$ ' . number_format((float) $amount, 2, ',', '.');
}

function format_datetime(string $value): string
{
    return (new DateTimeImmutable($value))->format('d/m/Y H:i');
}

function post_string(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

