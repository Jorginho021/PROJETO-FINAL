<?php
declare(strict_types=1);

$localConfigPath = __DIR__ . '/database.local.php';
$localConfig = is_file($localConfigPath) ? require $localConfigPath : [];
if (!is_array($localConfig)) {
    error_log('Configuração local do banco Fut7 inválida.');
    http_response_code(500);
    exit('A configuração local do banco de dados é inválida.');
}

$readSetting = static function (string $envName, string $key, string $default = '') use ($localConfig): string {
    $envValue = getenv($envName);
    if ($envValue !== false && $envValue !== '') {
        return (string) $envValue;
    }
    return isset($localConfig[$key]) ? (string) $localConfig[$key] : $default;
};

$host = $readSetting('FUT7_DB_HOST', 'host');
$port = $readSetting('FUT7_DB_PORT', 'port', '3306');
$database = $readSetting('FUT7_DB_NAME', 'database');
$username = $readSetting('FUT7_DB_USER', 'username');
$password = $readSetting('FUT7_DB_PASSWORD', 'password');

if ($host === '' || $database === '' || $username === '' || $password === '' ||
    str_contains($password, 'COLOQUE_') || str_contains($password, 'SUA_SENHA')) {
    error_log('Credenciais do MySQL não configuradas em config/database.local.php.');
    http_response_code(500);
    exit('Configure host, banco, usuário e senha do MySQL no arquivo config/database.local.php.');
}

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    error_log('Falha ao conectar ao banco Fut7: ' . $exception->getMessage());
    http_response_code(500);
    exit('Não foi possível conectar ao MySQL. Confira host, banco, usuário, senha e se o banco foi criado no painel da hospedagem.');
}

return $pdo;
