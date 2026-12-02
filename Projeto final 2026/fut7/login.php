<?php
declare(strict_types=1);
require __DIR__ . '/config/bootstrap.php';
if (current_user()) {
    redirect('index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $senha = (string) ($_POST['senha'] ?? '');
    $stmt = db()->prepare('SELECT id, nome, email, senha, perfil FROM usuarios WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();
    if ($user && password_verify($senha, $user['senha'])) {
        session_regenerate_id(true);
        unset($user['senha'], $user['email']);
        $_SESSION['user'] = $user;
        redirect('index.php');
    }
    $error = 'E-mail ou senha incorretos.';
}
?>
<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Entrar | FUT7 Arena</title><link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>"></head>
<body class="auth-page"><main class="auth-card"><a class="brand auth-brand" href="<?= e(url('login.php')) ?>"><span class="brand-mark">F7</span><span><strong>FUT7</strong><small>ARENA MANAGER</small></span></a><span class="eyebrow">BEM-VINDO DE VOLTA</span><h1>Acesse sua arena.</h1><p class="auth-intro">Entre para gerenciar quadras, jogos e pagamentos.</p>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="form-stack"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>E-mail<input type="email" name="email" required autocomplete="username" value="<?= e($_POST['email'] ?? '') ?>"></label><label>Senha<input type="password" name="senha" required autocomplete="current-password"></label><button class="button button-primary button-full" type="submit">Entrar na plataforma <span>→</span></button></form><p class="auth-footnote">Primeiro acesso? <a href="<?= e(url('setup_admin.php')) ?>">Configure o administrador</a></p></main></body></html>
