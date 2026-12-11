<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$count = (int) db()->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
if ($count > 0) {
    redirect('login.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = post_string('nome');
    $email = filter_var(post_string('email'), FILTER_VALIDATE_EMAIL);
    $phone = post_string('telefone');
    $phoneDigits = preg_replace('/\D+/', '', $phone);
    $password = $_POST['senha'] ?? '';
    $confirmation = $_POST['confirmar_senha'] ?? '';

    if (strlen($name) < 3 || strlen($name) > 120 || !$email || strlen($phone) > 25 ||
        strlen((string) $phoneDigits) < 8 || strlen((string) $phoneDigits) > 15) {
        $error = 'Preencha nome, e-mail e telefone com dados válidos.';
    } elseif (!is_string($password) || strlen($password) < 12) {
        $error = 'A senha do administrador precisa ter pelo menos 12 caracteres.';
    } elseif (!is_string($confirmation) || !hash_equals($password, $confirmation)) {
        $error = 'A confirmação da senha não confere.';
    } else {
        $statement = db()->prepare('INSERT INTO usuarios (nome, email, telefone, senha, perfil) VALUES (?, ?, ?, ?, "admin")');
        $statement->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);
        flash('success', 'Administrador criado. Entre para começar a configurar o sistema.');
        redirect('login.php');
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Configuração inicial | Quadra Marcada</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/pages/auth.css')) ?>">
</head>
<body class="login-page">
<main class="login-card">
    <a class="brand" href="<?= e(url()) ?>"><span class="brand-mark">⚽</span><span>Quadra<span class="brand-accent">Marcada</span></span></a>
    <h1>Configure o acesso</h1>
    <p>Crie o primeiro usuário administrador. Esta configuração fica bloqueada depois do primeiro cadastro.</p>
    <?php if ($error !== ''): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?>
    <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <div class="field field-full"><label for="nome">Nome completo</label><input id="nome" name="nome" required minlength="3" maxlength="120" autocomplete="name" value="<?= e($_POST['nome'] ?? '') ?>"></div>
        <div class="field field-full"><label for="email">E-mail</label><input id="email" name="email" type="email" required maxlength="190" autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>"></div>
        <div class="field field-full"><label for="telefone">Telefone</label><input id="telefone" name="telefone" type="tel" required minlength="8" maxlength="25" value="<?= e($_POST['telefone'] ?? '') ?>"></div>
        <div class="field field-full"><label for="senha">Senha (mínimo 12 caracteres)</label><input id="senha" name="senha" type="password" required minlength="12" autocomplete="new-password"></div>
        <div class="field field-full"><label for="confirmar_senha">Confirme a senha</label><input id="confirmar_senha" name="confirmar_senha" type="password" required minlength="12" autocomplete="new-password"></div>
        <div class="field field-full"><button class="button" type="submit">Criar administrador</button></div>
    </form>
</main>
</body>
</html>
