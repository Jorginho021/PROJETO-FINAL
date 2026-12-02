<?php
declare(strict_types=1);
require __DIR__ . '/../config/bootstrap.php';
require_admin();
require_post();
verify_csrf();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || $id === (int) current_user()['id']) {
    flash('error', 'Não é possível excluir sua própria conta.');
    redirect('usuarios/index.php');
}
$stmt = db()->prepare('SELECT perfil FROM usuarios WHERE id = :id');
$stmt->execute(['id' => $id]);
$target = $stmt->fetch();
if (!$target) {
    flash('error', 'Usuário não encontrado.');
    redirect('usuarios/index.php');
}
if ($target['perfil'] === 'admin') {
    $count = (int) db()->query("SELECT COUNT(*) FROM usuarios WHERE perfil = 'admin'")->fetchColumn();
    if ($count <= 1) {
        flash('error', 'Não é possível excluir o último administrador.');
        redirect('usuarios/index.php');
    }
}
try {
    db()->prepare('DELETE FROM usuarios WHERE id = :id')->execute(['id' => $id]);
    flash('success', 'Usuário excluído.');
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        flash('error', 'Este usuário tem reservas vinculadas e não pode ser excluído. Edite o cadastro ou mantenha-o inativo fora do sistema.');
    } else {
        throw $exception;
    }
}
redirect('usuarios/index.php');
