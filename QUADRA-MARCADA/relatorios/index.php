<?php
declare(strict_types=1);
require __DIR__ . '/../includes/functions.php';
require_login();

$pdo = db();
$monthStart = date('Y-m-01');
$startInput = $_GET['de'] ?? $monthStart;
$endInput = $_GET['ate'] ?? date('Y-m-t');
$startDate = is_string($startInput) ? $startInput : $monthStart;
$endDate = is_string($endInput) ? $endInput : date('Y-m-t');
$start = DateTimeImmutable::createFromFormat('!Y-m-d', $startDate);
$startIssues = DateTimeImmutable::getLastErrors();
$end = DateTimeImmutable::createFromFormat('!Y-m-d', $endDate);
$endIssues = DateTimeImmutable::getLastErrors();
$validStart = $start && $start->format('Y-m-d') === $startDate &&
    (!$startIssues || (!$startIssues['warning_count'] && !$startIssues['error_count']));
$validEnd = $end && $end->format('Y-m-d') === $endDate &&
    (!$endIssues || (!$endIssues['warning_count'] && !$endIssues['error_count']));
$error = '';
if (!$validStart || !$validEnd || $start > $end) {
    $error = 'Informe um intervalo de datas válido.';
    $startDate = $monthStart;
    $endDate = date('Y-m-t');
}
$endExclusive = (new DateTimeImmutable($endDate))->modify('+1 day')->format('Y-m-d');
$statement = $pdo->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'confirmada') AS confirmadas,
        SUM(status = 'cancelada') AS canceladas,
        COALESCE(SUM(CASE WHEN status = 'confirmada' THEN valor_total ELSE 0 END), 0) AS valor_reservado
     FROM reservas WHERE inicio >= ? AND inicio < ?"
);
$statement->execute([$startDate . ' 00:00:00', $endExclusive . ' 00:00:00']);
$summary = $statement->fetch();
$statement = $pdo->prepare(
    "SELECT
        COALESCE(SUM(CASE WHEN p.status = 'pago' THEN p.valor ELSE 0 END), 0) AS recebido,
        COALESCE(SUM(CASE WHEN p.status = 'pendente' THEN p.valor ELSE 0 END), 0) AS pendente
     FROM pagamentos p JOIN reservas r ON r.id = p.reserva_id
     WHERE r.inicio >= ? AND r.inicio < ?"
);
$statement->execute([$startDate . ' 00:00:00', $endExclusive . ' 00:00:00']);
$financial = $statement->fetch();
$statement = $pdo->prepare(
    "SELECT q.nome, COUNT(r.id) AS reservas,
            COALESCE(SUM(CASE WHEN r.status = 'confirmada' THEN r.valor_total ELSE 0 END), 0) AS total
     FROM quadras q
     LEFT JOIN reservas r ON r.quadra_id = q.id AND r.inicio >= ? AND r.inicio < ?
     GROUP BY q.id, q.nome ORDER BY reservas DESC, q.nome"
);
$statement->execute([$startDate . ' 00:00:00', $endExclusive . ' 00:00:00']);
$courtStats = $statement->fetchAll();
$pageTitle = 'Relatórios';
$pageStyle = 'reports';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($error !== ''): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<section class="panel">
    <div class="panel-heading"><div><h2>Período do relatório</h2><p>Indicadores calculados a partir das reservas e pagamentos.</p></div></div>
    <form class="filter-form" method="get">
        <label>De<input type="date" name="de" required value="<?= e($startDate) ?>"></label>
        <label>Até<input type="date" name="ate" required value="<?= e($endDate) ?>"></label>
        <button class="button" type="submit">Gerar relatório</button>
    </form>
</section>
<section class="stats">
    <article class="stat-card"><p>Reservas confirmadas</p><strong><?= (int) $summary['confirmadas'] ?></strong><span class="stat-note">No período selecionado</span></article>
    <article class="stat-card"><p>Cancelamentos</p><strong><?= (int) $summary['canceladas'] ?></strong><span class="stat-note">Histórico preservado</span></article>
    <article class="stat-card"><p>Valor reservado</p><strong><?= e(format_money($summary['valor_reservado'])) ?></strong><span class="stat-note">Reservas confirmadas</span></article>
    <article class="stat-card"><p>Recebido / pendente</p><strong><?= e(format_money($financial['recebido'])) ?></strong><span class="stat-note"><?= e(format_money($financial['pendente'])) ?> pendentes</span></article>
</section>
<section class="panel">
    <div class="panel-heading"><div><h2>Desempenho por quadra</h2><p>Reservas e valores no intervalo selecionado.</p></div></div>
    <div class="table-wrap"><table><thead><tr><th>Quadra</th><th>Reservas (inclui canceladas)</th><th>Valor confirmado</th></tr></thead><tbody>
    <?php if (!$courtStats): ?><tr><td class="empty" colspan="3">Nenhuma quadra cadastrada.</td></tr><?php endif; ?>
    <?php foreach ($courtStats as $court): ?><tr><td><?= e($court['nome']) ?></td><td><?= (int) $court['reservas'] ?></td><td><?= e(format_money($court['total'])) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
