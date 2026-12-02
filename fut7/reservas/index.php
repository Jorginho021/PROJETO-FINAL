<?php
declare(strict_types=1);
require __DIR__ . '/../config/bootstrap.php';
require_auth();

$view = ($_GET['visao'] ?? 'dia') === 'semana' ? 'semana' : 'dia';
$dateInput = (string) ($_GET['data'] ?? (new DateTimeImmutable('today'))->format('Y-m-d'));
$date = DateTimeImmutable::createFromFormat('!Y-m-d', $dateInput);
if (!$date || $date->format('Y-m-d') !== $dateInput) {
    $date = new DateTimeImmutable('today');
    flash('error', 'Data inválida. A agenda foi aberta para hoje.');
}
$rangeStart = $view === 'semana' ? $date->modify('monday this week') : $date;
$rangeEnd = $view === 'semana' ? $rangeStart->modify('+7 days') : $rangeStart->modify('+1 day');
$stmt = db()->prepare("SELECT r.id, r.inicio, r.fim, r.status, r.observacoes, q.nome AS quadra, u.nome AS responsavel, p.valor_total, p.status AS pagamento FROM reservas r JOIN quadras q ON q.id = r.quadra_id JOIN usuarios u ON u.id = r.usuario_id JOIN pagamentos p ON p.reserva_id = r.id WHERE r.inicio < :fim AND r.fim > :inicio ORDER BY r.inicio, q.nome");
$stmt->execute(['inicio' => $rangeStart->format('Y-m-d 00:00:00'), 'fim' => $rangeEnd->format('Y-m-d 00:00:00')]);
$reservas = $stmt->fetchAll();
$offset = $view === 'semana' ? '7 days' : '1 day';
$previous = $date->modify('-' . $offset)->format('Y-m-d');
$next = $date->modify('+' . $offset)->format('Y-m-d');
$pageTitle = 'Agenda de reservas';
require __DIR__ . '/../includes/header.php';
?>
<div class="section-heading"><div><span class="eyebrow">PROGRAMAÇÃO</span><h2><?= $view === 'semana' ? 'Visão semanal' : 'Visão diária' ?></h2><p class="muted"><?= e($rangeStart->format('d/m/Y')) ?><?= $view === 'semana' ? ' — ' . e($rangeEnd->modify('-1 day')->format('d/m/Y')) : '' ?></p></div><a class="button button-primary" href="<?= e(url('reservas/form.php')) ?>">＋ Nova reserva</a></div>
<section class="panel agenda-panel">
    <div class="agenda-toolbar"><div class="date-navigation"><a class="icon-button" href="<?= e(url('reservas/index.php?visao=' . $view . '&data=' . $previous)) ?>" aria-label="Período anterior">←</a><a class="button button-outline button-small" href="<?= e(url('reservas/index.php?visao=' . $view . '&data=' . (new DateTimeImmutable('today'))->format('Y-m-d'))) ?>">Hoje</a><a class="icon-button" href="<?= e(url('reservas/index.php?visao=' . $view . '&data=' . $next)) ?>" aria-label="Próximo período">→</a><form method="get" class="date-picker"><input type="hidden" name="visao" value="<?= e($view) ?>"><input type="date" name="data" value="<?= e($date->format('Y-m-d')) ?>"><button class="button button-small button-outline" type="submit">Ir</button></form></div><div class="view-switch"><a class="button button-small <?= $view === 'dia' ? 'button-primary' : 'button-outline' ?>" href="<?= e(url('reservas/index.php?visao=dia&data=' . $date->format('Y-m-d'))) ?>">Dia</a><a class="button button-small <?= $view === 'semana' ? 'button-primary' : 'button-outline' ?>" href="<?= e(url('reservas/index.php?visao=semana&data=' . $date->format('Y-m-d'))) ?>">Semana</a></div></div>
    <?php if (!$reservas): ?><div class="empty-state"><span>◷</span><strong>Agenda livre neste período</strong><p>Que tal cadastrar um novo jogo?</p><a class="button button-primary" href="<?= e(url('reservas/form.php')) ?>">Criar reserva</a></div>
    <?php else: ?><div class="table-wrap"><table><thead><tr><th>Início</th><th>Fim</th><th>Quadra</th><th>Responsável</th><th>Valor</th><th>Pagamento</th><th>Status</th><th>Ações</th></tr></thead><tbody>
    <?php foreach ($reservas as $reserva): ?><tr class="<?= $reserva['status'] === 'cancelada' ? 'row-muted' : '' ?>"><td class="time-cell"><?= e(date_br($reserva['inicio'])) ?></td><td><?= e(date_br($reserva['fim'], 'H:i')) ?></td><td><?= e($reserva['quadra']) ?></td><td><?= e($reserva['responsavel']) ?></td><td><?= e(money($reserva['valor_total'])) ?></td><td><span class="badge <?= $reserva['pagamento'] === 'pago' ? 'badge-success' : 'badge-warning' ?>"><?= e(ucfirst($reserva['pagamento'])) ?></span></td><td><span class="badge <?= $reserva['status'] === 'cancelada' ? 'badge-danger' : 'badge-neutral' ?>"><?= e(ucfirst($reserva['status'])) ?></span></td><td class="actions"><?php if ($reserva['status'] === 'confirmada'): ?><a class="button button-small button-outline" href="<?= e(url('reservas/form.php?id=' . (int) $reserva['id'])) ?>">Editar</a><form method="post" action="<?= e(url('reservas/cancelar.php')) ?>" data-confirm="Cancelar esta reserva? O horário ficará disponível novamente."><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int) $reserva['id'] ?>"><button class="button button-small button-danger" type="submit">Cancelar</button></form><?php else: ?><span class="muted">—</span><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
