<?php
declare(strict_types=1);
require __DIR__ . '/../includes/functions.php';
require_admin();

$pdo = db();
$error = '';
$editing = null;
$editId = filter_input(INPUT_GET, 'editar', FILTER_VALIDATE_INT) ?: 0;
if ($editId > 0) {
    $statement = $pdo->prepare('SELECT id, nome, email, telefone, perfil FROM usuarios WHERE id = ?');
    $statement->execute([$editId]);
    $editing = $statement->fetch();
    if (!$editing) {
        flash('error', 'O usuário solicitado não foi encontrado.');
        redirect('usuarios/index.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post_string('action');
    if ($action === 'approve') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            $error = 'Usuário inválido.';
        } else {
            $statement = $pdo->prepare("UPDATE usuarios SET status = 'ativo' WHERE id = ? AND status = 'pendente'");
            $statement->execute([$id]);
            if ($statement->rowCount() > 0) {
                flash('success', 'Cadastro aprovado. O usuário já pode entrar no sistema.');
                redirect('usuarios/index.php');
            }
            $error = 'O cadastro pendente não foi encontrado.';
        }
    } elseif ($action === 'delete') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id === (int) $_SESSION['user']['id']) {
            $error = 'Não é possível excluir sua própria conta.';
        } else {
            try {
                $statement = $pdo->prepare('DELETE FROM usuarios WHERE id = ?');
                $statement->execute([$id]);
                flash('success', 'Usuário excluído com sucesso.');
                redirect('usuarios/index.php');
            } catch (PDOException $exception) {
                if ($exception->getCode() !== '23000') {
                    throw $exception;
                }
                $error = 'Este usuário possui reservas vinculadas e não pode ser excluído.';
            }
        }
    } elseif ($action === 'save') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $name = post_string('nome');
        $email = filter_var(post_string('email'), FILTER_VALIDATE_EMAIL);
        $phone = post_string('telefone');
        $digits = preg_replace('/\D+/', '', $phone);
        $role = post_string('perfil');
        $password = $_POST['senha'] ?? '';

        if (strlen($name) < 3 || strlen($name) > 120 || !$email || strlen($phone) > 25 ||
            strlen((string) $digits) < 8 || strlen((string) $digits) > 15 ||
            !in_array($role, ['admin', 'operador'], true)) {
            $error = 'Confira o nome, e-mail, telefone e perfil informados.';
        } elseif ($id === (int) $_SESSION['user']['id'] && $role !== 'admin') {
            $error = 'Não é possível remover o perfil administrador da sua própria conta.';
        } elseif ($id === 0 && (!is_string($password) || strlen($password) < 10)) {
            $error = 'A senha do usuário deve ter pelo menos 10 caracteres.';
        } elseif ($password !== '' && (!is_string($password) || strlen($password) < 10)) {
            $error = 'Quando alterada, a senha deve ter pelo menos 10 caracteres.';
        } else {
            $statement = $pdo->prepare('SELECT id FROM usuarios WHERE email = ? AND id <> ?');
            $statement->execute([$email, $id]);
            if ($statement->fetch()) {
                $error = 'Já existe um usuário cadastrado com este e-mail.';
            } else {
                if ($id > 0) {
                    if ($password !== '') {
                        $statement = $pdo->prepare('UPDATE usuarios SET nome = ?, email = ?, telefone = ?, perfil = ?, senha = ? WHERE id = ?');
                        $statement->execute([$name, $email, $phone, $role, password_hash($password, PASSWORD_DEFAULT), $id]);
                    } else {
                        $statement = $pdo->prepare('UPDATE usuarios SET nome = ?, email = ?, telefone = ?, perfil = ? WHERE id = ?');
                        $statement->execute([$name, $email, $phone, $role, $id]);
                    }
                    if ($id === (int) $_SESSION['user']['id']) {
                        $_SESSION['user']['name'] = $name;
                        $_SESSION['user']['email'] = $email;
                    }
                } else {
                    $statement = $pdo->prepare('INSERT INTO usuarios (nome, email, telefone, senha, perfil) VALUES (?, ?, ?, ?, ?)');
                    $statement->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT), $role]);
                }
                flash('success', $id > 0 ? 'Usuário atualizado com sucesso.' : 'Usuário cadastrado com sucesso.');
                redirect('usuarios/index.php');
            }
        }
    } else {
        http_response_code(400);
        exit('Ação inválida.');
    }
}

$users = $pdo->query('SELECT id, nome, email, telefone, perfil, status, criado_em FROM usuarios ORDER BY status, nome')->fetchAll();
$pageTitle = 'Usuários';
$pageStyle = 'users';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($error !== ''): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<div class="form-layout">
    <section class="panel">
        <div class="panel-heading"><div><h2><?= $editing ? 'Editar usuário' : 'Novo usuário' ?></h2><p>Dados de acesso e contato.</p></div></div>
        <form method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
            <div class="field" style="margin-bottom:13px"><label for="nome">Nome completo</label><input id="nome" name="nome" required minlength="3" maxlength="120" value="<?= e($_POST['nome'] ?? $editing['nome'] ?? '') ?>"></div>
            <div class="field" style="margin-bottom:13px"><label for="email">E-mail</label><input id="email" name="email" type="email" required maxlength="190" value="<?= e($_POST['email'] ?? $editing['email'] ?? '') ?>"></div>
            <div class="field" style="margin-bottom:13px"><label for="telefone">Telefone</label><input id="telefone" name="telefone" type="tel" required maxlength="25" value="<?= e($_POST['telefone'] ?? $editing['telefone'] ?? '') ?>"></div>
            <div class="field" style="margin-bottom:13px"><label for="perfil">Perfil</label><select id="perfil" name="perfil"><option value="operador" <?= ($_POST['perfil'] ?? $editing['perfil'] ?? 'operador') === 'operador' ? 'selected' : '' ?>>Operador</option><option value="admin" <?= ($_POST['perfil'] ?? $editing['perfil'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrador</option></select></div>
            <div class="field"><label for="senha">Senha <?= $editing ? '(deixe em branco para manter)' : '(mínimo 10 caracteres)' ?></label><input id="senha" name="senha" type="password" <?= $editing ? '' : 'required minlength="10"' ?> autocomplete="new-password"></div>
            <div class="form-actions"><button class="button" type="submit"><?= $editing ? 'Salvar alterações' : 'Cadastrar usuário' ?></button><?php if ($editing): ?><a class="button button-quiet" href="<?= e(url('usuarios/index.php')) ?>">Cancelar</a><?php endif; ?></div>
        </form>
    </section>
    <section class="panel">
        <div class="panel-heading"><div><h2>Usuários cadastrados</h2><p><?= count($users) ?> acesso(s) no sistema.</p></div></div>
        <div class="table-wrap"><table><thead><tr><th>Nome</th><th>Contato</th><th>Perfil</th><th>Situação</th><th>Ações</th></tr></thead><tbody>
        <?php if (!$users): ?><tr><td class="empty" colspan="5">Nenhum usuário cadastrado.</td></tr><?php endif; ?>
        <?php foreach ($users as $user): ?><tr><td><strong><?= e($user['nome']) ?></strong><br><span class="muted"><?= e($user['email']) ?></span></td><td><?= e($user['telefone']) ?></td><td><?= $user['perfil'] === 'admin' ? 'Administrador' : 'Operador' ?></td><td><span class="badge <?= $user['status'] === 'pendente' ? 'badge-pending' : '' ?>"><?= $user['status'] === 'pendente' ? 'Pendente' : 'Ativo' ?></span></td><td><div class="row-actions"><?php if ($user['status'] === 'pendente'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="approve"><input type="hidden" name="id" value="<?= (int) $user['id'] ?>"><button class="button button-small" type="submit">Aprovar</button></form><?php endif; ?><a class="button button-small button-quiet" href="<?= e(url('usuarios/index.php?editar=' . $user['id'])) ?>">Editar</a><?php if ((int) $user['id'] !== (int) $_SESSION['user']['id']): ?><form method="post" data-confirm="Excluir este usuário? Reservas relacionadas impedem a exclusão."><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $user['id'] ?>"><button class="button button-small button-danger" type="submit">Excluir</button></form><?php endif; ?></div></td></tr><?php endforeach; ?>
        </tbody></table></div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
