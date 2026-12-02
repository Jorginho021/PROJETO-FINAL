<?php
declare(strict_types=1);
require __DIR__ . '/config/bootstrap.php';
require_auth();

$todayDate = new DateTimeImmutable('today');
$today = $todayDate->format('Y-m-d');
$stats = [
    'quadras' => (int) db()->query('SELECT COUNT(*) FROM quadras WHERE disponivel = 1')->fetchColumn(),
];
$stmt = db()->prepare("SELECT COUNT(*) FROM reservas WHERE DATE(inicio) = :hoje AND status <> 'cancelada'");
$stmt->execute(['hoje' => $today]);
$stats['reservas_hoje'] = (int) $stmt->fetchColumn();
$stmt = db()->prepare("SELECT COALESCE(SUM(valor_total), 0) FROM pagamentos p JOIN reservas r ON r.id = p.reserva_id WHERE p.status = 'pendente' AND r.status <> 'cancelada'");
$stmt->execute();
$stats['pendente'] = (float) $stmt->fetchColumn();
$stmt = db()->prepare("SELECT COALESCE(SUM(p.valor_total), 0) FROM pagamentos p JOIN reservas r ON r.id = p.reserva_id WHERE p.status = 'pago' AND DATE(p.pago_em) = :hoje");
$stmt->execute(['hoje' => $today]);
$stats['recebido'] = (float) $stmt->fetchColumn();
$stmt = db()->prepare("SELECT r.id, r.inicio, r.fim, r.status, q.nome AS quadra, u.nome AS responsavel, p.valor_total, p.status AS pagamento FROM reservas r JOIN quadras q ON q.id = r.quadra_id JOIN usuarios u ON u.id = r.usuario_id JOIN pagamentos p ON p.reserva_id = r.id WHERE DATE(r.inicio) = :hoje ORDER BY r.inicio LIMIT 8");
$stmt->execute(['hoje' => $today]);
$reservasHoje = $stmt->fetchAll();

$pageTitle = 'Visão geral';
require __DIR__ . '/includes/header.php';
?>
<section class="welcome-banner">
    <div><span class="banner-kicker"><?= e(date_long_br($todayDate)) ?></span><h2>O jogo começa aqui.</h2><p>Confira a operação da sua arena para hoje.</p></div>
    <a class="button button-light" href="<?= e(url('reservas/form.php')) ?>">＋ Nova reserva</a>
</section>
<section class="stats-grid">
    <article class="stat-card"><div class="stat-icon green">▤</div><span class="stat-label">Quadras disponíveis</span><strong><?= $stats['quadras'] ?></strong><small>Prontas para receber o próximo jogo</small></article>
    <article class="stat-card"><div class="stat-icon lime">▦</div><span class="stat-label">Reservas de hoje</span><strong><?= $stats['reservas_hoje'] ?></strong><small>Agendamentos não cancelados</small></article>
    <article class="stat-card"><div class="stat-icon amber">◷</div><span class="stat-label">Pagamentos pendentes</span><strong><?= e(money($stats['pendente'])) ?></strong><small>Valores em aberto</small></article>
    <article class="stat-card"><div class="stat-icon blue">↗</div><span class="stat-label">Recebido hoje</span><strong><?= e(money($stats['recebido'])) ?></strong><small>Pagamentos confirmados</small></article>
</section>
<section class="panel">
    <div class="section-heading"><div><span class="eyebrow">OPERAÇÃO DA ARENA</span><h2>Agenda de hoje</h2></div><a class="text-link" href="<?= e(url('reservas/index.php?visao=dia&data=' . $today)) ?>">Ver agenda completa <span>→</span></a></div>
    <?php if (!$reservasHoje): ?><div class="empty-state"><span>◷</span><strong>Nenhum jogo agendado para hoje</strong><p>Quando novas reservas forem feitas, elas aparecerão aqui.</p></div>
    <?php else: ?>
        <div class="table-wrap"><table><thead><tr><th>Horário</th><th>Quadra</th><th>Responsável</th><th>Valor</th><th>Pagamento</th><th>Status</th></tr></thead><tbody>
        <?php foreach ($reservasHoje as $reserva): ?>
            <tr><td class="time-cell"><?= e(date_br($reserva['inicio'], 'H:i')) ?>–<?= e(date_br($reserva['fim'], 'H:i')) ?></td><td><?= e($reserva['quadra']) ?></td><td><?= e($reserva['responsavel']) ?></td><td><?= e(money($reserva['valor_total'])) ?></td><td><span class="badge <?= $reserva['pagamento'] === 'pago' ? 'badge-success' : 'badge-warning' ?>"><?= e(ucfirst($reserva['pagamento'])) ?></span></td><td><span class="badge badge-neutral"><?= e(ucfirst($reserva['status'])) ?></span></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
