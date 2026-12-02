<?php
declare(strict_types=1);
require __DIR__ . '/../config/bootstrap.php';
require_auth();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$reserva = ['quadra_id' => '', 'usuario_id' => current_user()['id'], 'inicio' => '', 'fim' => '', 'observacoes' => '', 'status' => 'confirmada'];
if ($id) {
    $stmt = db()->prepare('SELECT * FROM reservas WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $found = $stmt->fetch();
    if (!$found) {
        http_response_code(404);
        exit('Reserva não encontrada.');
    }
    if ($found['status'] === 'cancelada') {
        flash('error', 'Uma reserva cancelada não pode ser editada. Crie uma nova reserva se necessário.');
        redirect('reservas/index.php');
    }
    $reserva = $found;
    $reserva['inicio'] = str_replace(' ', 'T', substr($found['inicio'], 0, 16));
    $reserva['fim'] = str_replace(' ', 'T', substr($found['fim'], 0, 16));
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $reserva['quadra_id'] = filter_var($_POST['quadra_id'] ?? '', FILTER_VALIDATE_INT) ?: '';
    $reserva['usuario_id'] = filter_var($_POST['usuario_id'] ?? '', FILTER_VALIDATE_INT) ?: '';
    $reserva['inicio'] = trim((string) ($_POST['inicio'] ?? ''));
    $reserva['fim'] = trim((string) ($_POST['fim'] ?? ''));
    $reserva['observacoes'] = trim((string) ($_POST['observacoes'] ?? ''));
    $start = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $reserva['inicio']);
    $end = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $reserva['fim']);
    if (!$reserva['quadra_id']) {
        $errors[] = 'Selecione uma quadra.';
    }
    if (!$reserva['usuario_id']) {
        $errors[] = 'Selecione o responsável pela reserva.';
    }
    if (!$start || $start->format('Y-m-d\TH:i') !== $reserva['inicio']) {
        $errors[] = 'Informe uma data e horário inicial válidos.';
    }
    if (!$end || $end->format('Y-m-d\TH:i') !== $reserva['fim']) {
        $errors[] = 'Informe uma data e horário final válidos.';
    }
    if ($start && $end && $end <= $start) {
        $errors[] = 'O horário final deve ser posterior ao horário inicial.';
    }
    if ($start && !$id && $start <= new DateTimeImmutable()) {
        $errors[] = 'A data de início da reserva deve estar no futuro.';
    }
    if (mb_strlen($reserva['observacoes']) > 500) {
        $errors[] = 'As observações devem ter até 500 caracteres.';
    }

    if (!$errors) {
        $connection = db();
        try {
            $connection->beginTransaction();
            $stmt = $connection->prepare('SELECT preco_hora, disponivel FROM quadras WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $reserva['quadra_id']]);
            $court = $stmt->fetch();
            if (!$court) {
                $errors[] = 'A quadra selecionada não existe.';
            } elseif (!(int) $court['disponivel'] && (!$id || (int) $reserva['quadra_id'] !== (int) $found['quadra_id'])) {
                $errors[] = 'Esta quadra está indisponível para novas reservas.';
            }
            $stmt = $connection->prepare('SELECT id FROM usuarios WHERE id = :id');
            $stmt->execute(['id' => $reserva['usuario_id']]);
            if (!$stmt->fetchColumn()) {
                $errors[] = 'O responsável selecionado não existe.';
            }
            if (!$errors) {
                $overlapSql = "SELECT id FROM reservas WHERE quadra_id = :quadra_id AND status <> 'cancelada' AND inicio < :fim AND fim > :inicio";
                $params = ['quadra_id' => $reserva['quadra_id'], 'fim' => $end->format('Y-m-d H:i:s'), 'inicio' => $start->format('Y-m-d H:i:s')];
                if ($id) {
                    $overlapSql .= ' AND id <> :exclude_id';
                    $params['exclude_id'] = $id;
                }
                $overlapSql .= ' LIMIT 1';
                $stmt = $connection->prepare($overlapSql);
                $stmt->execute($params);
                if ($stmt->fetch()) {
                    $errors[] = 'Este horário conflita com outra reserva da mesma quadra.';
                }
            }
            if (!$errors) {
                $durationHours = ($end->getTimestamp() - $start->getTimestamp()) / 3600;
                $amount = round($durationHours * (float) $court['preco_hora'], 2);
                if ($id) {
                    $stmt = $connection->prepare('UPDATE reservas SET quadra_id = :quadra_id, usuario_id = :usuario_id, inicio = :inicio, fim = :fim, observacoes = :observacoes WHERE id = :id');
                    $stmt->execute(['quadra_id' => $reserva['quadra_id'], 'usuario_id' => $reserva['usuario_id'], 'inicio' => $start->format('Y-m-d H:i:s'), 'fim' => $end->format('Y-m-d H:i:s'), 'observacoes' => $reserva['observacoes'] ?: null, 'id' => $id]);
                    $connection->prepare('UPDATE pagamentos SET valor_total = :valor WHERE reserva_id = :reserva_id')->execute(['valor' => number_format($amount, 2, '.', ''), 'reserva_id' => $id]);
                } else {
                    $stmt = $connection->prepare("INSERT INTO reservas (quadra_id, usuario_id, inicio, fim, observacoes) VALUES (:quadra_id, :usuario_id, :inicio, :fim, :observacoes)");
                    $stmt->execute(['quadra_id' => $reserva['quadra_id'], 'usuario_id' => $reserva['usuario_id'], 'inicio' => $start->format('Y-m-d H:i:s'), 'fim' => $end->format('Y-m-d H:i:s'), 'observacoes' => $reserva['observacoes'] ?: null]);
                    $reservationId = (int) $connection->lastInsertId();
                    $connection->prepare("INSERT INTO pagamentos (reserva_id, valor_total) VALUES (:reserva_id, :valor)")->execute(['reserva_id' => $reservationId, 'valor' => number_format($amount, 2, '.', '')]);
                }
                $connection->commit();
                flash('success', $id ? 'Reserva atualizada e valor recalculado.' : 'Reserva cadastrada. O pagamento foi registrado como pendente.');
                redirect('reservas/index.php');
            }
            $connection->rollBack();
        } catch (Throwable $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $exception;
        }
    }
}

$courtsSql = 'SELECT id, nome, preco_hora, disponivel FROM quadras';
if ($id) {
    $courtsSql .= ' WHERE disponivel = 1 OR id = ' . (int) $reserva['quadra_id'];
} else {
    $courtsSql .= ' WHERE disponivel = 1';
}
$courts = db()->query($courtsSql . ' ORDER BY nome')->fetchAll();
$usuarios = db()->query('SELECT id, nome FROM usuarios ORDER BY nome')->fetchAll();
$pageTitle = $id ? 'Editar reserva' : 'Nova reserva';
require __DIR__ . '/../includes/header.php';
?>
<div class="section-heading"><div><span class="eyebrow">AGENDA DA ARENA</span><h2><?= $id ? 'Atualize o agendamento' : 'Agende um novo jogo' ?></h2></div><a class="button button-outline" href="<?= e(url('reservas/index.php')) ?>">← Voltar à agenda</a></div>
<section class="panel form-panel"><?php foreach ($errors as $error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endforeach; ?>
<?php if (!$courts): ?><div class="alert alert-warning">Cadastre ao menos uma quadra disponível antes de criar reservas.</div><?php endif; ?>
<form method="post" class="form-grid"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Quadra<select name="quadra_id" required><option value="">Selecione a quadra</option><?php foreach ($courts as $court): ?><option value="<?= (int) $court['id'] ?>" data-rate="<?= e($court['preco_hora']) ?>"<?= (string) $reserva['quadra_id'] === (string) $court['id'] ? ' selected' : '' ?>><?= e($court['nome']) ?> · <?= e(money($court['preco_hora'])) ?>/h<?= !$court['disponivel'] ? ' (indisponível)' : '' ?></option><?php endforeach; ?></select></label><label>Responsável<select name="usuario_id" required><option value="">Selecione o responsável</option><?php foreach ($usuarios as $usuario): ?><option value="<?= (int) $usuario['id'] ?>"<?= (string) $reserva['usuario_id'] === (string) $usuario['id'] ? ' selected' : '' ?>><?= e($usuario['nome']) ?></option><?php endforeach; ?></select></label><label>Data e horário inicial<input type="datetime-local" name="inicio" required value="<?= e($reserva['inicio']) ?>"></label><label>Data e horário final<input type="datetime-local" name="fim" required value="<?= e($reserva['fim']) ?>"></label><label class="full-span">Observações <span class="optional">(opcional)</span><textarea name="observacoes" rows="3" maxlength="500"><?= e($reserva['observacoes']) ?></textarea></label><div class="form-note full-span">O valor total é calculado automaticamente pelo preço da quadra e pela duração do jogo. Reservas com horário conflitante não serão aceitas.</div><div class="form-actions full-span"><button class="button button-primary" type="submit"<?= !$courts ? ' disabled' : '' ?>><?= $id ? 'Salvar reserva' : 'Confirmar reserva' ?></button><a class="button button-outline" href="<?= e(url('reservas/index.php')) ?>">Cancelar</a></div></form></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
