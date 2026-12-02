<?php
declare(strict_types=1);
require __DIR__ . '/../config/bootstrap.php';
require_auth();
require_post();
verify_csrf();
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    flash('error', 'Reserva inválida.');
    redirect('reservas/index.php');
}
$stmt = db()->prepare("UPDATE reservas SET status = 'cancelada' WHERE id = :id AND status = 'confirmada'");
$stmt->execute(['id' => $id]);
if ($stmt->rowCount()) {
    flash('success', 'Reserva cancelada. O horário está disponível para um novo agendamento; o pagamento permanece no histórico.');
} else {
    flash('error', 'A reserva não foi encontrada ou não pode mais ser cancelada.');
}
redirect('reservas/index.php');
