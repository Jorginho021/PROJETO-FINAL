<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';
require_login();

$pdo = db();
$today = date('Y-m-d');
$stats = [
    'courts' => (int) $pdo->query('SELECT COUNT(*) FROM quadras')->fetchColumn(),
    'users' => (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn(),
];
$statement = $pdo->prepare("SELECT COUNT(*) FROM reservas WHERE DATE(inicio) = ? AND status = 'confirmada'");
$statement->execute([$today]);
$stats['today'] = (int) $statement->fetchColumn();
$statement = $pdo->query("SELECT COALESCE(SUM(valor), 0) FROM pagamentos WHERE status = 'pago'");
$stats['paid'] = (float) $statement->fetchColumn();
$statement = $pdo->prepare(
    "SELECT r.id, r.inicio, r.fim, r.valor_total, r.status, q.nome AS quadra,
            COALESCE(r.cliente_nome, u.nome) AS responsavel,
            COALESCE(r.cliente_telefone, u.telefone) AS telefone
     FROM reservas r JOIN quadras q ON q.id = r.quadra_id
     LEFT JOIN usuarios u ON u.id = r.usuario_id
     WHERE r.status = 'confirmada' AND r.inicio >= ? ORDER BY r.inicio ASC LIMIT 8"
);
$statement->execute([date('Y-m-d H:i:s')]);
$reservations = $statement->fetchAll();

$pageTitle = 'Painel administrativo';
$pageStyle = 'dashboard';
require __DIR__ . '/includes/header.php';
?>
<section class="stats">
    <article class="stat-card"><p>Quadras cadastradas</p><strong><?= $stats['courts'] ?></strong><span class="stat-note">Estrutura esportiva</span></article>
    <article class="stat-card"><p>Reservas de hoje</p><strong><?= $stats['today'] ?></strong><span class="stat-note"><?= e(date('d/m/Y')) ?></span></article>
    <article class="stat-card"><p>Usuários cadastrados</p><strong><?= $stats['users'] ?></strong><span class="stat-note">Acessos registrados</span></article>
    <article class="stat-card"><p>Pagamentos recebidos</p><strong><?= e(format_money($stats['paid'])) ?></strong><span class="stat-note">Total confirmado</span></article>
</section>
<section class="panel">
    <div class="panel-heading"><div><h2>Próximas reservas</h2><p>Reservas confirmadas mais recentes.</p></div><a class="button" href="<?= e(url('reservas/index.php')) ?>">+ Nova reserva</a></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Responsável</th><th>Quadra</th><th>Data e horário</th><th>Valor</th><th>Situação</th></tr></thead>
        <tbody>
        <?php if (!$reservations): ?><tr><td class="empty" colspan="5">Nenhuma reserva cadastrada.</td></tr><?php endif; ?>
        <?php foreach ($reservations as $reservation): ?>
            <tr><td><?= e($reservation['responsavel']) ?><?php if ($reservation['telefone']): ?><br><span class="muted"><?= e($reservation['telefone']) ?></span><?php endif; ?></td><td><?= e($reservation['quadra']) ?></td><td><?= e(format_datetime($reservation['inicio'])) ?> – <?= e((new DateTimeImmutable($reservation['fim']))->format('H:i')) ?></td><td><?= e(format_money($reservation['valor_total'])) ?></td><td><span class="badge">Confirmada</span></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
