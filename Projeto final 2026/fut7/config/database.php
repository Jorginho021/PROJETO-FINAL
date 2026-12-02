<?php
declare(strict_types=1);

$host = getenv('FUT7_DB_HOST') ?: '127.0.0.1';
$port = getenv('FUT7_DB_PORT') ?: '3306';
$database = getenv('FUT7_DB_NAME') ?: 'fut7_db';
$username = getenv('FUT7_DB_USER') ?: 'root';
$password = getenv('FUT7_DB_PASSWORD') ?: '';

$dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";

return new PDO($dsn, $username, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
