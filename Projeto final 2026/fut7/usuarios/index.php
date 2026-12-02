<?php
declare(strict_types=1);
require __DIR__ . '/../config/bootstrap.php';
require_admin();

$searchInput = trim((string) ($_GET['id'] ?? ''));
$searchId = $searchInput === '' ? null : filter_var($searchInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$error = $searchInput !== '' && $searchId === false ? 'Informe um ID numérico válido.' : '';
$sql = 'SELECT u.id, u.nome, u.email, u.telefone, u.perfil, u.criado_em, COALESCE(rc.reservas, 0) AS reservas FROM usuarios u LEFT JOIN (SELECT usuario_id, COUNT(*) AS reservas FROM reservas GROUP BY usuario_id) rc ON rc.usuario_id = u.id';
if ($error) {
    $sql .= ' WHERE 1 = 0';
} elseif ($searchId !== null) {
    $sql .= ' WHERE u.id = :id';
}
$sql .= ' ORDER BY u.nome';
$stmt = db()->prepare($sql);
if ($searchId !== null && $searchId !== false) {
    $stmt->execute(['id' => $searchId]);
} else {
    $stmt->execute();
}
$usuarios = $stmt->fetchAll();
$pageTitle = 'Usuários';
require __DIR__ . '/../includes/header.php';
?>
<div class="section-heading"><div><span class="eyebrow">EQUIPE DA ARENA</span><h2>Usuários cadastrados</h2><p class="muted">Gerencie os acessos e os responsáveis pelas reservas.</p></div><div class="heading-actions"><form method="get" class="user-search"><input type="number" min="1" name="id" aria-label="Buscar usuário por ID" placeholder="Buscar ID" value="<?= e($searchInput) ?>"><button class="button button-small button-outline" type="submit">Buscar</button><?php if ($searchInput !== ''): ?><a class="button button-small button-outline" href="<?= e(url('usuarios/index.php')) ?>">Limpar</a><?php endif; ?></form><a class="button button-primary" href="<?= e(url('usuarios/form.php')) ?>">＋ Novo usuário</a></div></div>
<section class="panel">
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<?php if (!$usuarios): ?><div class="empty-state"><span>♙</span><strong><?= $error ? 'Busca não realizada' : ($searchId !== null ? 'Nenhum usuário com esse ID' : 'Nenhum usuário cadastrado') ?></strong><p><?= $error ? 'Informe um ID numérico válido.' : ($searchId !== null ? 'Confira o ID e tente novamente.' : 'Adicione pessoas à equipe para atribuir responsáveis às reservas.') ?></p></div>
<?php else: ?><div class="table-wrap"><table><thead><tr><th>Nome</th><th>E-mail</th><th>Telefone</th><th>Perfil</th><th>Reservas</th><th>Ações</th></tr></thead><tbody>
<?php foreach ($usuarios as $usuario): ?><tr><td class="person-cell"><span class="avatar avatar-small"><?= e(mb_strtoupper(mb_substr($usuario['nome'], 0, 1))) ?></span><?= e($usuario['nome']) ?></td><td><?= e($usuario['email']) ?></td><td><?= e($usuario['telefone'] ?: '—') ?></td><td><span class="badge <?= $usuario['perfil'] === 'admin' ? 'badge-success' : 'badge-neutral' ?>"><?= e(ucfirst($usuario['perfil'])) ?></span></td><td><?= (int) $usuario['reservas'] ?></td><td class="actions"><a class="button button-small button-outline" href="<?= e(url('usuarios/form.php?id=' . (int) $usuario['id'])) ?>">Editar</a><form method="post" action="<?= e(url('usuarios/excluir.php')) ?>" data-confirm="Excluir este usuário? A ação não pode ser desfeita."><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int) $usuario['id'] ?>"><button class="button button-small button-danger" type="submit">Excluir</button></form></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
