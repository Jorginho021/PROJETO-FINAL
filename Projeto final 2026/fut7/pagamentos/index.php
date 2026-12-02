<?php
declare(strict_types=1);
require __DIR__ . '/../config/bootstrap.php';
require_auth();

$filter = (string) ($_GET['status'] ?? 'todos');
if (!in_array($filter, ['todos', 'pendente', 'pago'], true)) {
    $filter = 'todos';
}
$where = $filter === 'todos' ? '' : ' WHERE p.status = :status';
$stmt = db()->prepare("SELECT p.id, p.valor_total, p.status, p.pago_em, p.criado_em, r.id AS reserva_id, r.inicio, r.fim, r.status AS reserva_status, q.nome AS quadra, u.nome AS responsavel FROM pagamentos p JOIN reservas r ON r.id = p.reserva_id JOIN quadras q ON q.id = r.quadra_id JOIN usuarios u ON u.id = r.usuario_id{$where} ORDER BY (p.status = 'pendente') DESC, r.inicio DESC");
if ($filter !== 'todos') {
    $stmt->execute(['status' => $filter]);
} else {
    $stmt->execute();
}
$pagamentos = $stmt->fetchAll();
$totals = db()->query("SELECT COALESCE(SUM(CASE WHEN status = 'pendente' THEN valor_total ELSE 0 END), 0) AS pendente, COALESCE(SUM(CASE WHEN status = 'pago' THEN valor_total ELSE 0 END), 0) AS pago FROM pagamentos")->fetch();
$pageTitle = 'Pagamentos';
require __DIR__ . '/../includes/header.php';
?>
<div class="section-heading"><div><span class="eyebrow">CONTROLE FINANCEIRO</span><h2>Pagamentos</h2><p class="muted">Acompanhe valores recebidos e pendentes por reserva.</p></div></div>
<section class="stats-grid stats-grid-two"><article class="stat-card"><div class="stat-icon amber">◷</div><span class="stat-label">Total pendente</span><strong><?= e(money($totals['pendente'])) ?></strong><small>Pagamentos em aberto</small></article><article class="stat-card"><div class="stat-icon green">✓</div><span class="stat-label">Total recebido</span><strong><?= e(money($totals['pago'])) ?></strong><small>Pagamentos confirmados</small></article></section>
<section class="panel"><div class="section-heading compact"><div><h2>Lançamentos</h2></div><form method="get" class="filter-form"><label for="status">Situação</label><select name="status" id="status" onchange="this.form.submit()"><option value="todos"<?= $filter === 'todos' ? ' selected' : '' ?>>Todos</option><option value="pendente"<?= $filter === 'pendente' ? ' selected' : '' ?>>Pendentes</option><option value="pago"<?= $filter === 'pago' ? ' selected' : '' ?>>Pagos</option></select></form></div>
<?php if (!$pagamentos): ?><div class="empty-state"><span>R$</span><strong>Nenhum pagamento encontrado</strong><p>Os pagamentos são criados automaticamente ao cadastrar uma reserva.</p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Reserva</th><th>Responsável</th><th>Quadra</th><th>Data do jogo</th><th>Valor total</th><th>Situação</th><th>Pago em</th><th>Ações</th></tr></thead><tbody>
<?php foreach ($pagamentos as $pagamento): ?><tr class="<?= $pagamento['reserva_status'] === 'cancelada' ? 'row-muted' : '' ?>"><td>#<?= (int) $pagamento['reserva_id'] ?><?= $pagamento['reserva_status'] === 'cancelada' ? ' <span class="muted">(cancelada)</span>' : '' ?></td><td><?= e($pagamento['responsavel']) ?></td><td><?= e($pagamento['quadra']) ?></td><td><?= e(date_br($pagamento['inicio'])) ?></td><td class="time-cell"><?= e(money($pagamento['valor_total'])) ?></td><td><span class="badge <?= $pagamento['status'] === 'pago' ? 'badge-success' : 'badge-warning' ?>"><?= e(ucfirst($pagamento['status'])) ?></span></td><td><?= e(date_br($pagamento['pago_em'])) ?></td><td><?php if ($pagamento['status'] === 'pendente'): ?><form method="post" action="<?= e(url('pagamentos/atualizar.php')) ?>" data-confirm="Confirmar o recebimento de <?= e(money($pagamento['valor_total'])) ?>?"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int) $pagamento['id'] ?>"><input type="hidden" name="status" value="pago"><input type="hidden" name="return_status" value="<?= e($filter) ?>"><button class="button button-small button-primary" type="submit">Marcar como pago</button></form><?php else: ?><form method="post" action="<?= e(url('pagamentos/atualizar.php')) ?>" data-confirm="Reabrir este pagamento como pendente?"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int) $pagamento['id'] ?>"><input type="hidden" name="status" value="pendente"><input type="hidden" name="return_status" value="<?= e($filter) ?>"><button class="button button-small button-outline" type="submit">Reabrir</button></form><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
