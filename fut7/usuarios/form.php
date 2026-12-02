<?php
declare(strict_types=1);
require __DIR__ . '/../config/bootstrap.php';
require_admin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$usuario = ['nome' => '', 'email' => '', 'telefone' => '', 'perfil' => 'operador'];
if ($id) {
    $stmt = db()->prepare('SELECT id, nome, email, telefone, perfil FROM usuarios WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $found = $stmt->fetch();
    if (!$found) {
        http_response_code(404);
        exit('Usuário não encontrado.');
    }
    $usuario = $found;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $usuario['nome'] = trim((string) ($_POST['nome'] ?? ''));
    $usuario['email'] = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $usuario['telefone'] = trim((string) ($_POST['telefone'] ?? ''));
    $usuario['perfil'] = (string) ($_POST['perfil'] ?? '');
    $senha = (string) ($_POST['senha'] ?? '');
    if ($usuario['nome'] === '' || mb_strlen($usuario['nome']) > 120) {
        $errors[] = 'Informe o nome (até 120 caracteres).';
    }
    if (!filter_var($usuario['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($usuario['email']) > 190) {
        $errors[] = 'Informe um e-mail válido.';
    }
    if (mb_strlen($usuario['telefone']) > 30) {
        $errors[] = 'O telefone deve ter até 30 caracteres.';
    }
    if (!in_array($usuario['perfil'], ['admin', 'operador'], true)) {
        $errors[] = 'Selecione um perfil válido.';
    }
    if ($id === 0 && strlen($senha) < 10) {
        $errors[] = 'A senha inicial deve ter pelo menos 10 caracteres.';
    } elseif ($senha !== '' && (strlen($senha) < 10 || strlen($senha) > 200)) {
        $errors[] = 'A nova senha deve ter entre 10 e 200 caracteres.';
    }
    if ($id === (int) current_user()['id'] && $usuario['perfil'] !== 'admin') {
        $stmt = db()->query("SELECT COUNT(*) FROM usuarios WHERE perfil = 'admin'");
        if ((int) $stmt->fetchColumn() <= 1) {
            $errors[] = 'Não é possível remover o perfil do último administrador.';
        }
    }
    if (!$errors) {
        try {
            if ($id) {
                $sql = 'UPDATE usuarios SET nome = :nome, email = :email, telefone = :telefone, perfil = :perfil';
                $params = ['nome' => $usuario['nome'], 'email' => $usuario['email'], 'telefone' => $usuario['telefone'] ?: null, 'perfil' => $usuario['perfil'], 'id' => $id];
                if ($senha !== '') {
                    $sql .= ', senha = :senha';
                    $params['senha'] = password_hash($senha, PASSWORD_DEFAULT);
                }
                $sql .= ' WHERE id = :id';
                db()->prepare($sql)->execute($params);
                if ($id === (int) current_user()['id']) {
                    $_SESSION['user']['nome'] = $usuario['nome'];
                    $_SESSION['user']['perfil'] = $usuario['perfil'];
                }
            } else {
                db()->prepare('INSERT INTO usuarios (nome, email, telefone, senha, perfil) VALUES (:nome, :email, :telefone, :senha, :perfil)')
                    ->execute(['nome' => $usuario['nome'], 'email' => $usuario['email'], 'telefone' => $usuario['telefone'] ?: null, 'senha' => password_hash($senha, PASSWORD_DEFAULT), 'perfil' => $usuario['perfil']]);
            }
            flash('success', $id ? 'Usuário atualizado com sucesso.' : 'Usuário cadastrado com sucesso.');
            redirect('usuarios/index.php');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors[] = 'Este e-mail já está cadastrado.';
            } else {
                throw $exception;
            }
        }
    }
}

$pageTitle = $id ? 'Editar usuário' : 'Novo usuário';
require __DIR__ . '/../includes/header.php';
?>
<div class="section-heading"><div><span class="eyebrow">ACESSO À PLATAFORMA</span><h2><?= $id ? 'Atualize os dados' : 'Adicione alguém à equipe' ?></h2></div><a class="button button-outline" href="<?= e(url('usuarios/index.php')) ?>">← Voltar</a></div>
<section class="panel form-panel"><?php foreach ($errors as $error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" class="form-grid"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Nome completo<input name="nome" required maxlength="120" value="<?= e($usuario['nome']) ?>"></label><label>E-mail<input type="email" name="email" required maxlength="190" value="<?= e($usuario['email']) ?>"></label><label>Telefone <span class="optional">(opcional)</span><input name="telefone" maxlength="30" value="<?= e($usuario['telefone'] ?? '') ?>"></label><label>Perfil<select name="perfil" required><option value="operador"<?= $usuario['perfil'] === 'operador' ? ' selected' : '' ?>>Operador</option><option value="admin"<?= $usuario['perfil'] === 'admin' ? ' selected' : '' ?>>Administrador</option></select></label><label class="full-span">Senha <?= $id ? '<span class="optional">(deixe em branco para manter a atual)</span>' : '' ?><input type="password" name="senha" <?= $id ? '' : 'required' ?> minlength="10" maxlength="200" autocomplete="new-password"></label><div class="form-actions full-span"><button class="button button-primary" type="submit"><?= $id ? 'Salvar alterações' : 'Cadastrar usuário' ?></button><a class="button button-outline" href="<?= e(url('usuarios/index.php')) ?>">Cancelar</a></div></form></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
