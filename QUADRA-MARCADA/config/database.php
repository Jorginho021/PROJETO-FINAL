<?php
declare(strict_types=1);

$host = getenv('FUT7_DB_HOST') ?: '127.0.0.1';
$port = getenv('FUT7_DB_PORT') ?: '3306';
$database = getenv('FUT7_DB_NAME') ?: 'fut7_db';
$username = getenv('FUT7_DB_USER') ?: 'root';
$password = getenv('FUT7_DB_PASSWORD');

if (!defined('FUT7_BASE_URL')) {
    define('FUT7_BASE_URL', rtrim(getenv('FUT7_BASE_URL') ?: '/fut7', '/'));
}

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
        $username,
        $password === false ? '' : $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    error_log('Falha ao conectar ao banco Fut7: ' . $exception->getMessage());
    http_response_code(500);
    exit('Não foi possível conectar ao banco de dados. Confira a configuração do MySQL no README.');
}

return $pdo;
