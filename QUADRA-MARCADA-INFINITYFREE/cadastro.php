<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

if (!empty($_SESSION['user'])) {
    redirect('painel.php');
}

$pdo = db();
$usersExist = (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn() > 0;
if (!$usersExist) {
    redirect('setup.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = post_string('nome');
    $emailInput = post_string('email');
    $email = filter_var($emailInput, FILTER_VALIDATE_EMAIL);
    $phone = post_string('telefone');
    $phoneDigits = preg_replace('/\D+/', '', $phone);
    $password = $_POST['senha'] ?? null;
    $confirmation = $_POST['confirmar_senha'] ?? null;

    if (strlen($name) < 3 || strlen($name) > 120 || !$email ||
        strlen($phone) > 25 || strlen((string) $phoneDigits) < 8 || strlen((string) $phoneDigits) > 15) {
        $error = 'Preencha nome, e-mail e telefone com dados válidos.';
    } elseif (!is_string($password) || strlen($password) < 12) {
        $error = 'A senha precisa ter pelo menos 12 caracteres.';
    } elseif (!is_string($confirmation) || !hash_equals($password, $confirmation)) {
        $error = 'A confirmação da senha não confere.';
    } else {
        $statement = $pdo->prepare('SELECT id FROM usuarios WHERE email = ?');
        $statement->execute([$email]);
        if ($statement->fetch()) {
            $error = 'Já existe uma conta cadastrada com esse e-mail.';
        } else {
            try {
                $statement = $pdo->prepare(
                    "INSERT INTO usuarios (nome, email, telefone, senha, perfil, status)
                     VALUES (?, ?, ?, ?, 'operador', 'pendente')"
                );
                $statement->execute([
                    $name,
                    $email,
                    $phone,
                    password_hash($password, PASSWORD_DEFAULT),
                ]);
                flash('success', 'Cadastro enviado. Aguarde a aprovação de um administrador para acessar o sistema.');
                redirect('login.php');
            } catch (PDOException $exception) {
                if ($exception->getCode() !== '23000') {
                    throw $exception;
                }
                $error = 'Já existe uma conta cadastrada com esse e-mail.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Criar conta | Quadra Marcada</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/pages/auth.css')) ?>">
</head>
<body class="login-page">
<main class="login-card register-card">
    <a class="brand" href="<?= e(url('login.php')) ?>"><span class="brand-mark">⚽</span><span>Quadra<span class="brand-accent">Marcada</span></span></a>
    <h1>Criar conta</h1>
    <p>Seu acesso será liberado após a aprovação de um administrador.</p>
    <?php if ($error !== ''): ?><p class="form-error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <div class="field field-full"><label for="nome">Nome completo</label><input id="nome" name="nome" required minlength="3" maxlength="120" autocomplete="name" value="<?= e(post_string('nome')) ?>"></div>
        <div class="field field-full"><label for="email">E-mail</label><input id="email" name="email" type="email" required maxlength="190" autocomplete="email" value="<?= e(post_string('email')) ?>"></div>
        <div class="field field-full"><label for="telefone">Telefone</label><input id="telefone" name="telefone" type="tel" required minlength="8" maxlength="25" autocomplete="tel" value="<?= e(post_string('telefone')) ?>"></div>
        <div class="field field-full"><label for="senha">Senha (mínimo 12 caracteres)</label><input id="senha" name="senha" type="password" required minlength="12" autocomplete="new-password"></div>
        <div class="field field-full"><label for="confirmar_senha">Confirme a senha</label><input id="confirmar_senha" name="confirmar_senha" type="password" required minlength="12" autocomplete="new-password"></div>
        <div class="field field-full"><button class="button" type="submit">Enviar cadastro</button></div>
    </form>
    <a class="login-help" href="<?= e(url('login.php')) ?>">Já possui conta? Entrar</a>
</main>
</body>
</html>
