<?php
declare(strict_types=1);
require __DIR__ . '/../config/bootstrap.php';
require_auth();
require_post();
verify_csrf();
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    flash('error', 'Quadra inválida.');
    redirect('quadras/index.php');
}
try {
    db()->prepare('DELETE FROM quadras WHERE id = :id')->execute(['id' => $id]);
    flash('success', 'Quadra excluída.');
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        flash('error', 'Esta quadra tem reservas vinculadas e não pode ser excluída. Você pode marcá-la como indisponível.');
    } else {
        throw $exception;
    }
}
redirect('quadras/index.php');
