<?php
declare(strict_types=1);
require __DIR__ . '/../includes/functions.php';
require_login();

$pdo = db();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $paymentId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $status = post_string('status');
    if (!$paymentId || !in_array($status, ['pendente', 'pago'], true)) {
        $error = 'Pagamento ou situação inválida.';
    } else {
        $paidAt = $status === 'pago' ? date('Y-m-d H:i:s') : null;
        $statement = $pdo->prepare(
            "UPDATE pagamentos p JOIN reservas r ON r.id = p.reserva_id
             SET p.status = ?, p.pago_em = ?
             WHERE p.id = ? AND p.status <> 'cancelado' AND r.status = 'confirmada'"
        );
        $statement->execute([$status, $paidAt, $paymentId]);
        if ($statement->rowCount() > 0) {
            flash('success', $status === 'pago' ? 'Pagamento registrado como pago.' : 'Pagamento voltou para pendente.');
            redirect('pagamentos/index.php');
        }
        $error = 'Não foi possível alterar este pagamento. Ele pode estar cancelado ou vinculado a uma reserva cancelada.';
    }
}

$payments = $pdo->query(
    'SELECT p.id, p.valor, p.status AS pagamento_status, p.pago_em, r.id AS reserva_id,
            r.inicio, r.status AS reserva_status, COALESCE(r.cliente_nome, u.nome) AS responsavel,
            q.nome AS quadra
     FROM pagamentos p
     JOIN reservas r ON r.id = p.reserva_id
     LEFT JOIN usuarios u ON u.id = r.usuario_id
     JOIN quadras q ON q.id = r.quadra_id
     ORDER BY FIELD(p.status, \'pendente\', \'pago\', \'cancelado\'), r.inicio DESC'
)->fetchAll();
$totals = $pdo->query(
    "SELECT
        COALESCE(SUM(CASE WHEN status = 'pendente' THEN valor ELSE 0 END), 0) AS pendente,
        COALESCE(SUM(CASE WHEN status = 'pago' THEN valor ELSE 0 END), 0) AS pago
     FROM pagamentos"
)->fetch();
$pageTitle = 'Pagamentos';
$pageStyle = 'payments';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($error !== ''): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<section class="stats">
    <article class="stat-card"><p>Total recebido</p><strong><?= e(format_money($totals['pago'])) ?></strong><span class="stat-note">Pagamentos confirmados</span></article>
    <article class="stat-card"><p>Valor pendente</p><strong><?= e(format_money($totals['pendente'])) ?></strong><span class="stat-note">Aguardando confirmação</span></article>
</section>
<section class="panel">
    <div class="panel-heading"><div><h2>Histórico de pagamentos</h2><p>Cada reserva gera automaticamente um registro financeiro.</p></div></div>
    <div class="table-wrap"><table><thead><tr><th>Reserva</th><th>Responsável</th><th>Quadra e horário</th><th>Valor</th><th>Situação</th><th>Ações</th></tr></thead><tbody>
    <?php if (!$payments): ?><tr><td class="empty" colspan="6">Nenhum pagamento registrado.</td></tr><?php endif; ?>
    <?php foreach ($payments as $payment): ?><tr><td>#<?= (int) $payment['reserva_id'] ?></td><td><?= e($payment['responsavel']) ?></td><td><?= e($payment['quadra']) ?><br><span class="muted"><?= e(format_datetime($payment['inicio'])) ?></span></td><td><?= e(format_money($payment['valor'])) ?></td><td><span class="badge <?= $payment['pagamento_status'] === 'pendente' ? 'badge-pending' : ($payment['pagamento_status'] === 'cancelado' ? 'badge-cancelled' : '') ?>"><?= e(ucfirst($payment['pagamento_status'])) ?></span><?php if ($payment['pago_em']): ?><br><span class="muted"><?= e(format_datetime($payment['pago_em'])) ?></span><?php endif; ?></td><td><?php if ($payment['pagamento_status'] !== 'cancelado' && $payment['reserva_status'] === 'confirmada'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $payment['id'] ?>"><input type="hidden" name="status" value="<?= $payment['pagamento_status'] === 'pago' ? 'pendente' : 'pago' ?>"><button class="button button-small <?= $payment['pagamento_status'] === 'pago' ? 'button-quiet' : '' ?>" type="submit"><?= $payment['pagamento_status'] === 'pago' ? 'Voltar para pendente' : 'Marcar como pago' ?></button></form><?php else: ?><span class="muted">Sem ações</span><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
