<?php
declare(strict_types=1);
require __DIR__ . '/../config/bootstrap.php';
require_auth();

$today = (new DateTimeImmutable('today'))->format('Y-m-d');
$fromInput = (string) ($_GET['de'] ?? (new DateTimeImmutable('first day of this month'))->format('Y-m-d'));
$toInput = (string) ($_GET['ate'] ?? $today);
$from = DateTimeImmutable::createFromFormat('!Y-m-d', $fromInput);
$to = DateTimeImmutable::createFromFormat('!Y-m-d', $toInput);
$errors = [];
if (!$from || $from->format('Y-m-d') !== $fromInput) {
    $errors[] = 'A data inicial é inválida.';
}
if (!$to || $to->format('Y-m-d') !== $toInput) {
    $errors[] = 'A data final é inválida.';
}
if (!$errors && $to < $from) {
    $errors[] = 'A data final deve ser igual ou posterior à inicial.';
}
if (!$errors && $from->diff($to)->days > 366) {
    $errors[] = 'Selecione um período de até 366 dias.';
}
if (!$errors) {
    $startAt = $from->format('Y-m-d 00:00:00');
    $endAt = $to->modify('+1 day')->format('Y-m-d 00:00:00');
    $stmt = db()->prepare("SELECT COUNT(*) AS total, SUM(r.status <> 'cancelada') AS validas, SUM(r.status = 'cancelada') AS canceladas, COALESCE(SUM(CASE WHEN p.status = 'pago' THEN p.valor_total ELSE 0 END), 0) AS recebido, COALESCE(SUM(CASE WHEN p.status = 'pendente' AND r.status <> 'cancelada' THEN p.valor_total ELSE 0 END), 0) AS pendente FROM reservas r JOIN pagamentos p ON p.reserva_id = r.id WHERE r.inicio >= :inicio AND r.inicio < :fim");
    $stmt->execute(['inicio' => $startAt, 'fim' => $endAt]);
    $summary = $stmt->fetch();
    $stmt = db()->prepare("SELECT DATE(r.inicio) AS dia, COUNT(*) AS reservas, COALESCE(SUM(CASE WHEN p.status = 'pago' THEN p.valor_total ELSE 0 END), 0) AS recebido FROM reservas r JOIN pagamentos p ON p.reserva_id = r.id WHERE r.inicio >= :inicio AND r.inicio < :fim AND r.status <> 'cancelada' GROUP BY DATE(r.inicio) ORDER BY dia DESC");
    $stmt->execute(['inicio' => $startAt, 'fim' => $endAt]);
    $daily = $stmt->fetchAll();
    $stmt = db()->prepare('SELECT r.id, r.inicio, r.fim, r.status, q.nome AS quadra, u.nome AS responsavel, p.valor_total, p.status AS pagamento FROM reservas r JOIN quadras q ON q.id = r.quadra_id JOIN usuarios u ON u.id = r.usuario_id JOIN pagamentos p ON p.reserva_id = r.id WHERE r.inicio >= :inicio AND r.inicio < :fim ORDER BY r.inicio DESC');
    $stmt->execute(['inicio' => $startAt, 'fim' => $endAt]);
    $details = $stmt->fetchAll();

    if (isset($_GET['export'])) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="fut7-relatorio-' . $fromInput . '-a-' . $toInput . '.csv"');
        $output = fopen('php://output', 'wb');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['Reserva', 'Início', 'Fim', 'Quadra', 'Responsável', 'Status reserva', 'Valor', 'Pagamento'], ';');
        foreach ($details as $row) {
            $values = [(string) $row['id'], $row['inicio'], $row['fim'], $row['quadra'], $row['responsavel'], $row['status'], number_format((float) $row['valor_total'], 2, ',', '.'), $row['pagamento']];
            foreach ($values as &$value) {
                if (preg_match('/^[=+\-@\t\r]/', $value)) {
                    $value = "'" . $value;
                }
            }
            unset($value);
            fputcsv($output, $values, ';');
        }
        fclose($output);
        exit;
    }
}
$pageTitle = 'Relatórios';
require __DIR__ . '/../includes/header.php';
?>
<div class="section-heading"><div><span class="eyebrow">DESEMPENHO DA ARENA</span><h2>Relatórios</h2><p class="muted">Reservas e recebimentos por período.</p></div></div>
<section class="panel"><form method="get" class="report-filter"><label>De<input type="date" name="de" required value="<?= e($fromInput) ?>"></label><label>Até<input type="date" name="ate" required value="<?= e($toInput) ?>"></label><button class="button button-primary" type="submit">Aplicar período</button><?php if (!$errors): ?><a class="button button-outline" href="<?= e(url('relatorios/index.php?de=' . rawurlencode($fromInput) . '&ate=' . rawurlencode($toInput) . '&export=1')) ?>">↓ Exportar CSV</a><?php endif; ?></form><?php foreach ($errors as $error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endforeach; ?></section>
<?php if (!$errors): ?>
<section class="stats-grid stats-grid-four"><article class="stat-card"><span class="stat-label">Reservas válidas</span><strong><?= (int) $summary['validas'] ?></strong><small>Agendamentos não cancelados</small></article><article class="stat-card"><span class="stat-label">Cancelamentos</span><strong><?= (int) $summary['canceladas'] ?></strong><small>No período selecionado</small></article><article class="stat-card"><span class="stat-label">Total recebido</span><strong><?= e(money($summary['recebido'])) ?></strong><small>Pagamentos confirmados</small></article><article class="stat-card"><span class="stat-label">Em aberto</span><strong><?= e(money($summary['pendente'])) ?></strong><small>Reservas não canceladas</small></article></section>
<section class="panel"><div class="section-heading compact"><div><h2>Resumo diário</h2></div><span class="muted"><?= e($from->format('d/m/Y')) ?> a <?= e($to->format('d/m/Y')) ?></span></div><?php if (!$daily): ?><div class="empty-state"><strong>Sem movimento no período</strong><p>Não há reservas para as datas selecionadas.</p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Data</th><th>Reservas</th><th>Recebido</th></tr></thead><tbody><?php foreach ($daily as $day): ?><tr><td><?= e(date_br($day['dia'], 'd/m/Y')) ?></td><td><?= (int) $day['reservas'] ?></td><td><?= e(money($day['recebido'])) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<section class="panel"><div class="section-heading compact"><div><h2>Reservas no período</h2></div></div><?php if (!$details): ?><div class="empty-state"><strong>Nenhuma reserva encontrada</strong></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Data e horário</th><th>Quadra</th><th>Responsável</th><th>Valor</th><th>Pagamento</th><th>Status</th></tr></thead><tbody><?php foreach ($details as $row): ?><tr><td><?= e(date_br($row['inicio'])) ?></td><td><?= e($row['quadra']) ?></td><td><?= e($row['responsavel']) ?></td><td><?= e(money($row['valor_total'])) ?></td><td><?= e(ucfirst($row['pagamento'])) ?></td><td><?= e(ucfirst($row['status'])) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
