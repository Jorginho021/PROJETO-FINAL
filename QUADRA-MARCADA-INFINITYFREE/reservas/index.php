<?php
declare(strict_types=1);
require __DIR__ . '/../includes/functions.php';
require_login();

$pdo = db();
$error = '';
$editId = filter_input(INPUT_GET, 'editar', FILTER_VALIDATE_INT) ?: 0;
$editing = null;
if ($editId > 0) {
    $statement = $pdo->prepare("SELECT * FROM reservas WHERE id = ? AND status = 'confirmada'");
    $statement->execute([$editId]);
    $editing = $statement->fetch();
    if (!$editing) {
        flash('error', 'A reserva não existe ou já foi cancelada.');
        redirect('reservas/index.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post_string('action');
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
    if ($action === 'cancel') {
        $pdo->beginTransaction();
        try {
            $statement = $pdo->prepare("UPDATE reservas SET status = 'cancelada' WHERE id = ? AND status = 'confirmada'");
            $statement->execute([$id]);
            if ($statement->rowCount() > 0) {
                $payment = $pdo->prepare("UPDATE pagamentos SET status = 'cancelado' WHERE reserva_id = ? AND status = 'pendente'");
                $payment->execute([$id]);
                $pdo->commit();
                flash('success', 'Reserva cancelada. O horário está disponível novamente.');
                redirect('reservas/index.php');
            }
            $pdo->rollBack();
            $error = 'A reserva não existe ou já foi cancelada.';
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    } elseif ($action === 'delete') {
        $statement = $pdo->prepare('DELETE FROM reservas WHERE id = ?');
        $statement->execute([$id]);
        if ($statement->rowCount() > 0) {
            flash('success', 'Reserva e registro de pagamento excluídos.');
            redirect('reservas/index.php');
        }
        $error = 'A reserva não foi encontrada.';
    } elseif ($action === 'save') {
        $courtId = filter_var($_POST['quadra_id'] ?? null, FILTER_VALIDATE_INT);
        $userId = filter_var($_POST['usuario_id'] ?? null, FILTER_VALIDATE_INT);
        $startInput = post_string('inicio');
        $endInput = post_string('fim');
        $start = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $startInput);
        $startIssues = DateTimeImmutable::getLastErrors();
        $end = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $endInput);
        $endIssues = DateTimeImmutable::getLastErrors();
        $validStart = $start && $start->format('Y-m-d\TH:i') === $startInput &&
            (!$startIssues || ($startIssues['warning_count'] === 0 && $startIssues['error_count'] === 0));
        $validEnd = $end && $end->format('Y-m-d\TH:i') === $endInput &&
            (!$endIssues || ($endIssues['warning_count'] === 0 && $endIssues['error_count'] === 0));
        $reservationEditable = true;
        if ($id > 0) {
            $existingReservation = $pdo->prepare("SELECT id FROM reservas WHERE id = ? AND status = 'confirmada'");
            $existingReservation->execute([$id]);
            $reservationEditable = (bool) $existingReservation->fetch();
        }
        $responsibleExists = false;
        if ($userId) {
            $existingUser = $pdo->prepare("SELECT id FROM usuarios WHERE id = ? AND status = 'ativo'");
            $existingUser->execute([$userId]);
            $responsibleExists = (bool) $existingUser->fetch();
        }

        if (!$courtId || !$userId || !$validStart || !$validEnd) {
            $error = 'Selecione uma quadra e um responsável e informe datas e horários válidos.';
        } elseif (!$reservationEditable) {
            $error = 'A reserva não existe ou já foi cancelada.';
        } elseif (!$responsibleExists) {
            $error = 'O responsável selecionado não existe.';
        } elseif ($end <= $start) {
            $error = 'O horário final deve ser posterior ao horário inicial.';
        } elseif ($start <= new DateTimeImmutable()) {
            $error = 'A reserva precisa começar em uma data e horário futuros.';
        } else {
            $pdo->beginTransaction();
            try {
                $courtStatement = $pdo->prepare('SELECT preco_hora, disponivel FROM quadras WHERE id = ? FOR UPDATE');
                $courtStatement->execute([$courtId]);
                $court = $courtStatement->fetch();
                if (!$court || !(int) $court['disponivel']) {
                    $error = 'A quadra selecionada não existe ou está indisponível.';
                } elseif ($id > 0) {
                    $reservationLock = $pdo->prepare("SELECT id FROM reservas WHERE id = ? AND status = 'confirmada' FOR UPDATE");
                    $reservationLock->execute([$id]);
                    if (!$reservationLock->fetch()) {
                        $error = 'A reserva não existe ou já foi cancelada.';
                    }
                }
                if ($court && (int) $court['disponivel'] && $error === '') {
                    $conflict = $pdo->prepare(
                        "SELECT id FROM reservas
                         WHERE quadra_id = ? AND status <> 'cancelada'
                           AND inicio < ? AND fim > ? AND id <> ?
                         LIMIT 1"
                    );
                    $conflict->execute([$courtId, $end->format('Y-m-d H:i:s'), $start->format('Y-m-d H:i:s'), $id]);
                    if ($conflict->fetch()) {
                        $error = 'Já existe uma reserva ativa com horário conflitante nesta quadra.';
                    } else {
                        $hours = ($end->getTimestamp() - $start->getTimestamp()) / 3600;
                        $amount = round((float) $court['preco_hora'] * $hours, 2);
                        if ($id > 0) {
                            $update = $pdo->prepare(
                                "UPDATE reservas SET quadra_id = ?, usuario_id = ?, inicio = ?, fim = ?, valor_total = ?
                                 WHERE id = ? AND status = 'confirmada'"
                            );
                            $update->execute([
                                $courtId, $userId, $start->format('Y-m-d H:i:s'),
                                $end->format('Y-m-d H:i:s'), $amount, $id,
                            ]);
                            $payment = $pdo->prepare('UPDATE pagamentos SET valor = ? WHERE reserva_id = ?');
                            $payment->execute([$amount, $id]);
                        } else {
                            $insert = $pdo->prepare(
                                "INSERT INTO reservas (quadra_id, usuario_id, inicio, fim, valor_total, status)
                                 VALUES (?, ?, ?, ?, ?, 'confirmada')"
                            );
                            $insert->execute([
                                $courtId, $userId, $start->format('Y-m-d H:i:s'),
                                $end->format('Y-m-d H:i:s'), $amount,
                            ]);
                            $reservationId = (int) $pdo->lastInsertId();
                            $payment = $pdo->prepare("INSERT INTO pagamentos (reserva_id, valor, status) VALUES (?, ?, 'pendente')");
                            $payment->execute([$reservationId, $amount]);
                        }
                        if ($error === '') {
                            $pdo->commit();
                            flash('success', $id > 0 ? 'Reserva atualizada e valor recalculado.' : 'Reserva cadastrada. O pagamento está pendente.');
                            redirect('reservas/index.php');
                        }
                    }
                }
                $pdo->rollBack();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
        }
    } else {
        http_response_code(400);
        exit('Ação inválida.');
    }
}

$courts = $pdo->query('SELECT id, nome, preco_hora FROM quadras WHERE disponivel = 1 ORDER BY nome')->fetchAll();
$users = $pdo->query("SELECT id, nome FROM usuarios WHERE status = 'ativo' ORDER BY nome")->fetchAll();
$queryDate = $_GET['data'] ?? date('Y-m-d');
$selectedDate = post_string('data') ?: (is_string($queryDate) ? $queryDate : date('Y-m-d'));
$parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $selectedDate);
$dateIssues = DateTimeImmutable::getLastErrors();
if (!$parsedDate || $parsedDate->format('Y-m-d') !== $selectedDate ||
    ($dateIssues && ($dateIssues['warning_count'] || $dateIssues['error_count']))) {
    $parsedDate = new DateTimeImmutable('today');
    $selectedDate = $parsedDate->format('Y-m-d');
}
$queryPeriod = $_GET['periodo'] ?? 'dia';
$period = $queryPeriod === 'semana' ? 'semana' : 'dia';
$rangeStart = $period === 'semana' ? $parsedDate->modify('monday this week') : $parsedDate;
$rangeEnd = $period === 'semana' ? $rangeStart->modify('+7 days') : $rangeStart->modify('+1 day');
$statement = $pdo->prepare(
    "SELECT r.id, r.inicio, r.fim, r.valor_total, r.status, q.nome AS quadra,
            COALESCE(r.cliente_nome, u.nome) AS responsavel,
            COALESCE(r.cliente_telefone, u.telefone) AS telefone
     FROM reservas r JOIN quadras q ON q.id = r.quadra_id
     LEFT JOIN usuarios u ON u.id = r.usuario_id
     WHERE r.inicio < ? AND r.fim > ?
     ORDER BY r.inicio"
);
$statement->execute([$rangeEnd->format('Y-m-d 00:00:00'), $rangeStart->format('Y-m-d 00:00:00')]);
$reservations = $statement->fetchAll();
$pageTitle = 'Reservas e agenda';
$pageStyle = 'reservations';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($error !== ''): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<div class="form-layout">
    <section class="panel">
        <div class="panel-heading"><div><h2><?= $editing ? 'Editar reserva' : 'Nova reserva' ?></h2><p>O valor é calculado automaticamente pelo preço da quadra.</p></div></div>
        <?php if (!$courts): ?><div class="alert alert-error">Nenhuma quadra disponível para reserva. <a href="<?= e(url('quadras/index.php')) ?>">Cadastre ou disponibilize uma quadra</a>.</div><?php endif; ?>
        <?php if (!$users): ?><div class="alert alert-error">Cadastre um usuário antes de criar reservas.</div><?php endif; ?>
        <form method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
            <div class="field" style="margin-bottom:13px"><label for="quadra_id">Quadra</label><select id="quadra_id" name="quadra_id" required <?= !$courts ? 'disabled' : '' ?>><option value=""><?= $courts ? 'Selecione' : 'Nenhuma quadra disponível' ?></option><?php foreach ($courts as $court): ?><option value="<?= (int) $court['id'] ?>" <?= (int) ($_POST['quadra_id'] ?? $editing['quadra_id'] ?? 0) === (int) $court['id'] ? 'selected' : '' ?>><?= e($court['nome']) ?> · <?= e(format_money($court['preco_hora'])) ?>/h</option><?php endforeach; ?></select></div>
            <div class="field" style="margin-bottom:13px"><label for="usuario_id">Responsável</label><select id="usuario_id" name="usuario_id" required <?= !$users ? 'disabled' : '' ?>><option value=""><?= $users ? 'Selecione' : 'Nenhum usuário cadastrado' ?></option><?php foreach ($users as $user): ?><option value="<?= (int) $user['id'] ?>" <?= (int) ($_POST['usuario_id'] ?? $editing['usuario_id'] ?? $_SESSION['user']['id']) === (int) $user['id'] ? 'selected' : '' ?>><?= e($user['nome']) ?></option><?php endforeach; ?></select></div>
            <div class="field" style="margin-bottom:13px"><label for="inicio">Início</label><input id="inicio" name="inicio" type="datetime-local" required value="<?= e($_POST['inicio'] ?? (isset($editing['inicio']) ? date('Y-m-d\TH:i', strtotime($editing['inicio'])) : '')) ?>"></div>
            <div class="field"><label for="fim">Fim</label><input id="fim" name="fim" type="datetime-local" required value="<?= e($_POST['fim'] ?? (isset($editing['fim']) ? date('Y-m-d\TH:i', strtotime($editing['fim'])) : '')) ?>"></div>
            <div class="form-actions"><button class="button" type="submit" <?= !$courts || !$users ? 'disabled' : '' ?>><?= $editing ? 'Salvar alterações' : 'Cadastrar reserva' ?></button><?php if ($editing): ?><a class="button button-quiet" href="<?= e(url('reservas/index.php')) ?>">Cancelar</a><?php endif; ?></div>
        </form>
    </section>
    <section class="panel">
        <div class="panel-heading"><div><h2>Agenda</h2><p>Visualize reservas confirmadas e canceladas.</p></div></div>
        <form class="filter-form" method="get">
            <label>Data de referência<input type="date" name="data" value="<?= e($selectedDate) ?>"></label>
            <label>Período<select name="periodo"><option value="dia" <?= $period === 'dia' ? 'selected' : '' ?>>Dia</option><option value="semana" <?= $period === 'semana' ? 'selected' : '' ?>>Semana</option></select></label>
            <button class="button button-quiet" type="submit">Filtrar agenda</button>
        </form>
        <div class="table-wrap"><table><thead><tr><th>Responsável</th><th>Quadra</th><th>Horário</th><th>Valor</th><th>Status</th><th>Ações</th></tr></thead><tbody>
        <?php if (!$reservations): ?><tr><td class="empty" colspan="6">Nenhuma reserva neste período.</td></tr><?php endif; ?>
        <?php foreach ($reservations as $reservation): ?><tr><td><?= e($reservation['responsavel']) ?><?php if ($reservation['telefone']): ?><br><span class="muted"><?= e($reservation['telefone']) ?></span><?php endif; ?></td><td><?= e($reservation['quadra']) ?></td><td><?= e(format_datetime($reservation['inicio'])) ?><br><?= e((new DateTimeImmutable($reservation['fim']))->format('H:i')) ?></td><td><?= e(format_money($reservation['valor_total'])) ?></td><td><span class="badge <?= $reservation['status'] === 'cancelada' ? 'badge-cancelled' : '' ?>"><?= e(ucfirst($reservation['status'])) ?></span></td><td><div class="row-actions"><?php if ($reservation['status'] === 'confirmada'): ?><a class="button button-small button-quiet" href="<?= e(url('reservas/index.php?editar=' . $reservation['id'])) ?>">Editar</a><form method="post" data-confirm="Cancelar esta reserva? O horário ficará disponível."><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= (int) $reservation['id'] ?>"><button class="button button-small button-danger" type="submit">Cancelar</button></form><?php endif; ?><form method="post" data-confirm="Excluir permanentemente a reserva e seu pagamento?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $reservation['id'] ?>"><button class="button button-small button-danger" type="submit">Excluir</button></form></div></td></tr><?php endforeach; ?>
        </tbody></table></div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
