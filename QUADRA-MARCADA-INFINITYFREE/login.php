<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

if (!empty($_SESSION['user'])) {
    redirect('painel.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = filter_var(post_string('email'), FILTER_VALIDATE_EMAIL);
    $password = $_POST['senha'] ?? '';
    $statement = db()->prepare('SELECT id, nome, email, senha, perfil, status FROM usuarios WHERE email = ? LIMIT 1');
    $statement->execute([$email ?: '']);
    $user = $statement->fetch();

    if ($user && is_string($password) && password_verify($password, $user['senha'])) {
        if ($user['status'] === 'ativo') {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int) $user['id'],
                'name' => $user['nome'],
                'email' => $user['email'],
                'role' => $user['perfil'],
            ];
            redirect('painel.php');
        }
        $error = 'Seu cadastro está aguardando aprovação do administrador.';
    } else {
        $error = 'E-mail ou senha incorretos.';
    }
}
$notice = take_flash();
$usersExist = (int) db()->query('SELECT COUNT(*) FROM usuarios')->fetchColumn() > 0;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Entrar | Quadra Marcada</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/pages/auth.css')) ?>">
</head>
<body class="login-page">
<main class="login-card">
    <a class="brand" href="<?= e(url()) ?>"><span class="brand-mark">⚽</span><span>Quadra<span class="brand-accent">Marcada</span></span></a>
    <h1>Acesse sua conta</h1>
    <p>Entre para gerenciar quadras, reservas e pagamentos.</p>
    <?php if ($notice): ?><div class="alert alert-<?= e($notice['type']) ?>"><?= e($notice['message']) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <div class="field"><label for="email">E-mail</label><input id="email" name="email" type="email" required autocomplete="username" value="<?= e($_POST['email'] ?? '') ?>"></div>
        <div class="field"><label for="senha">Senha</label><input id="senha" name="senha" type="password" required autocomplete="current-password"></div>
        <button class="button" type="submit">Entrar no sistema</button>
    </form>
    <?php if (!$usersExist): ?>
        <a class="login-help" href="<?= e(url('setup.php')) ?>">Configurar o primeiro administrador</a>
    <?php else: ?>
        <a class="login-help" href="<?= e(url('cadastro.php')) ?>">Criar uma conta (sujeita à aprovação)</a>
    <?php endif; ?>
</main>
</body>
</html>
