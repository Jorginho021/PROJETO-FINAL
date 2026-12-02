<?php
declare(strict_types=1);
require __DIR__ . '/config/bootstrap.php';

if (current_user()) {
    redirect('index.php');
}

$count = (int) db()->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
if ($count > 0) {
    redirect('login.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $nome = trim((string) ($_POST['nome'] ?? ''));
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $senha = (string) ($_POST['senha'] ?? '');
    if ($nome === '' || mb_strlen($nome) > 120) {
        $errors[] = 'Informe seu nome (até 120 caracteres).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        $errors[] = 'Informe um e-mail válido.';
    }
    if (strlen($senha) < 10 || strlen($senha) > 200) {
        $errors[] = 'A senha deve ter pelo menos 10 caracteres.';
    }
    if (!$errors) {
        $stmt = db()->prepare("INSERT INTO usuarios (nome, email, senha, perfil) VALUES (:nome, :email, :senha, 'admin')");
        $stmt->execute(['nome' => $nome, 'email' => $email, 'senha' => password_hash($senha, PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int) db()->lastInsertId(), 'nome' => $nome, 'perfil' => 'admin'];
        flash('success', 'Conta de administrador criada. Bem-vindo ao FUT7 Arena!');
        redirect('index.php');
    }
}
?>
<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Configurar administrador | FUT7 Arena</title><link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>"></head>
<body class="auth-page"><main class="auth-card"><a class="brand auth-brand" href="<?= e(url('login.php')) ?>"><span class="brand-mark">F7</span><span><strong>FUT7</strong><small>ARENA MANAGER</small></span></a><span class="eyebrow">PRIMEIRO ACESSO</span><h1>Crie sua conta de administrador</h1><p class="auth-intro">Essa configuração só fica disponível enquanto ainda não existir nenhum usuário cadastrado.</p>
<?php foreach ($errors as $error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" class="form-stack"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Nome completo<input name="nome" required maxlength="120" autocomplete="name" value="<?= e($_POST['nome'] ?? '') ?>"></label><label>E-mail<input type="email" name="email" required maxlength="190" autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>"></label><label>Senha de administrador<input type="password" name="senha" required minlength="10" maxlength="200" autocomplete="new-password"><small>Use pelo menos 10 caracteres.</small></label><button class="button button-primary button-full" type="submit">Criar administrador</button></form></main></body></html>
