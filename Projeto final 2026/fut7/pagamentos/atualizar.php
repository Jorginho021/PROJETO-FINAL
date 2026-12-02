<?php
declare(strict_types=1);
require __DIR__ . '/../config/bootstrap.php';
require_auth();
require_post();
verify_csrf();
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$status = (string) ($_POST['status'] ?? '');
$returnStatus = (string) ($_POST['return_status'] ?? 'todos');
if (!in_array($status, ['pago', 'pendente'], true)) {
    flash('error', 'Situação de pagamento inválida.');
    redirect('pagamentos/index.php');
}
if (!in_array($returnStatus, ['todos', 'pago', 'pendente'], true)) {
    $returnStatus = 'todos';
}
if (!$id) {
    flash('error', 'Pagamento inválido.');
    redirect('pagamentos/index.php?status=' . $returnStatus);
}
$paidAt = $status === 'pago' ? (new DateTimeImmutable())->format('Y-m-d H:i:s') : null;
$stmt = db()->prepare('UPDATE pagamentos SET status = :status, pago_em = :pago_em WHERE id = :id');
$stmt->execute(['status' => $status, 'pago_em' => $paidAt, 'id' => $id]);
flash('success', $status === 'pago' ? 'Pagamento registrado como pago.' : 'Pagamento reaberto como pendente.');
redirect('pagamentos/index.php?status=' . $returnStatus);
