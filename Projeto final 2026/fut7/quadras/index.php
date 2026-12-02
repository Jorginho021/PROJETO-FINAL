<?php
declare(strict_types=1);
require __DIR__ . '/../config/bootstrap.php';
require_auth();
$quadras = db()->query("SELECT q.*, COALESCE(rc.reservas, 0) AS reservas FROM quadras q LEFT JOIN (SELECT quadra_id, COUNT(*) AS reservas FROM reservas WHERE status <> 'cancelada' GROUP BY quadra_id) rc ON rc.quadra_id = q.id ORDER BY q.nome")->fetchAll();
$pageTitle = 'Quadras';
require __DIR__ . '/../includes/header.php';
?>
<div class="section-heading"><div><span class="eyebrow">ESTRUTURA ESPORTIVA</span><h2>Suas quadras</h2><p class="muted">Preços e disponibilidade do espaço.</p></div><a class="button button-primary" href="<?= e(url('quadras/form.php')) ?>">＋ Nova quadra</a></div>
<section class="court-grid"><?php if (!$quadras): ?><div class="panel empty-state"><span>▤</span><strong>Nenhuma quadra cadastrada</strong><p>Cadastre uma quadra para começar a receber reservas.</p></div><?php else: foreach ($quadras as $quadra): ?>
<article class="court-card"><div class="court-card-top"><div class="court-art">⚽</div><span class="badge <?= $quadra['disponivel'] ? 'badge-success' : 'badge-neutral' ?>"><?= $quadra['disponivel'] ? 'Disponível' : 'Indisponível' ?></span></div><div class="court-card-body"><h3><?= e($quadra['nome']) ?></h3><p class="court-address">⌖ <?= e($quadra['endereco']) ?></p><p class="court-description"><?= e($quadra['descricao'] ?: 'Sem descrição informada.') ?></p><div class="court-meta"><strong><?= e(money($quadra['preco_hora'])) ?><small> / hora</small></strong><span><?= (int) $quadra['reservas'] ?> reservas</span></div><div class="actions court-actions"><a class="button button-small button-outline" href="<?= e(url('quadras/form.php?id=' . (int) $quadra['id'])) ?>">Editar quadra</a><form method="post" action="<?= e(url('quadras/excluir.php')) ?>" data-confirm="Excluir esta quadra? Quadras com reservas vinculadas não podem ser excluídas."><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int) $quadra['id'] ?>"><button class="button button-small button-danger" type="submit">Excluir</button></form></div></div></article>
<?php endforeach; endif; ?></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
