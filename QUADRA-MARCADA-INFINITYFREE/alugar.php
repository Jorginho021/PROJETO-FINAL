<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$pdo = db();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $courtId = filter_var($_POST['quadra_id'] ?? null, FILTER_VALIDATE_INT);
    $name = post_string('nome');
    $phone = post_string('telefone');
    $phoneDigits = preg_replace('/\D+/', '', $phone);
    $startInput = post_string('inicio');
    $endInput = post_string('fim');
    $start = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $startInput);
    $startIssues = DateTimeImmutable::getLastErrors();
    $end = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $endInput);
    $endIssues = DateTimeImmutable::getLastErrors();
    $validStart = $start && $start->format('Y-m-d\TH:i') === $startInput &&
        (!$startIssues || (!$startIssues['warning_count'] && !$startIssues['error_count']));
    $validEnd = $end && $end->format('Y-m-d\TH:i') === $endInput &&
        (!$endIssues || (!$endIssues['warning_count'] && !$endIssues['error_count']));

    if (!$courtId || strlen($name) < 3 || strlen($name) > 120 || strlen($phone) > 25 ||
        strlen((string) $phoneDigits) < 8 || strlen((string) $phoneDigits) > 15 ||
        !$validStart || !$validEnd) {
        $error = 'Preencha seus dados, escolha uma quadra e informe datas e horários válidos.';
    } elseif ($end <= $start) {
        $error = 'O horário final deve ser posterior ao horário inicial.';
    } elseif ($start <= new DateTimeImmutable()) {
        $error = 'A reserva precisa começar em uma data e horário futuros.';
    } else {
        $pdo->beginTransaction();
        try {
            $courtStatement = $pdo->prepare(
                'SELECT id, nome, preco_hora FROM quadras WHERE id = ? AND disponivel = 1 FOR UPDATE'
            );
            $courtStatement->execute([$courtId]);
            $court = $courtStatement->fetch();
            if (!$court) {
                $error = 'A quadra selecionada não existe ou está indisponível.';
            } else {
                $conflict = $pdo->prepare(
                    "SELECT id FROM reservas
                     WHERE quadra_id = ? AND status <> 'cancelada'
                       AND inicio < ? AND fim > ?
                     LIMIT 1"
                );
                $conflict->execute([
                    $courtId,
                    $end->format('Y-m-d H:i:s'),
                    $start->format('Y-m-d H:i:s'),
                ]);
                if ($conflict->fetch()) {
                    $error = 'Este horário acabou de ser reservado. Escolha outro horário.';
                } else {
                    $hours = ($end->getTimestamp() - $start->getTimestamp()) / 3600;
                    $amount = round((float) $court['preco_hora'] * $hours, 2);
                    $insert = $pdo->prepare(
                        "INSERT INTO reservas
                            (quadra_id, usuario_id, cliente_nome, cliente_telefone, inicio, fim, valor_total, status)
                         VALUES (?, NULL, ?, ?, ?, ?, ?, 'confirmada')"
                    );
                    $insert->execute([
                        $courtId,
                        $name,
                        $phone,
                        $start->format('Y-m-d H:i:s'),
                        $end->format('Y-m-d H:i:s'),
                        $amount,
                    ]);
                    $reservationId = (int) $pdo->lastInsertId();
                    $payment = $pdo->prepare(
                        "INSERT INTO pagamentos (reserva_id, valor, status) VALUES (?, ?, 'pendente')"
                    );
                    $payment->execute([$reservationId, $amount]);
                    $pdo->commit();
                    flash(
                        'success',
                        'Reserva confirmada para ' . $court['nome'] . '. Total: ' . format_money($amount) .
                        '. O pagamento ficou pendente; combine-o diretamente com a quadra.'
                    );
                    redirect('alugar.php');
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
}

$courts = $pdo->query(
    'SELECT id, nome, endereco, preco_hora FROM quadras WHERE disponivel = 1 ORDER BY nome'
)->fetchAll();
$notice = take_flash();
$minimumDateTime = (new DateTimeImmutable())->format('Y-m-d\TH:i');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Alugar uma quadra | Quadra Marcada</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/pages/rental.css')) ?>">
</head>
<body class="rental-page">
<main class="rental-shell">
    <a class="rental-back" href="<?= e(url('index.php')) ?>">← Voltar ao início</a>
    <section class="rental-card">
        <p class="eyebrow">RESERVA ONLINE</p>
        <h1>Encontre sua quadra</h1>
        <p class="rental-intro">Escolha um espaço e horário. O valor é calculado pelo preço por hora.</p>
        <?php if ($notice): ?><div class="alert alert-<?= e($notice['type']) ?>" role="status"><?= e($notice['message']) ?></div><?php endif; ?>
        <?php if ($error !== ''): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <?php if (!$courts): ?><div class="alert alert-error">Não há quadras disponíveis para reserva no momento.</div><?php endif; ?>
        <form method="post" class="rental-form">
            <?= csrf_field() ?>
            <div class="field">
                <label for="quadra_id">Quadra</label>
                <select id="quadra_id" name="quadra_id" required <?= !$courts ? 'disabled' : '' ?>>
                    <option value=""><?= $courts ? 'Selecione uma quadra' : 'Nenhuma quadra disponível' ?></option>
                    <?php foreach ($courts as $court): ?>
                        <option value="<?= (int) $court['id'] ?>" <?= (int) post_string('quadra_id') === (int) $court['id'] ? 'selected' : '' ?>>
                            <?= e($court['nome']) ?> · <?= e($court['endereco']) ?> · <?= e(format_money($court['preco_hora'])) ?>/h
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="nome">Seu nome</label>
                <input id="nome" name="nome" required minlength="3" maxlength="120" autocomplete="name" value="<?= e(post_string('nome')) ?>">
            </div>
            <div class="field">
                <label for="telefone">Telefone para contato</label>
                <input id="telefone" name="telefone" type="tel" required minlength="8" maxlength="25" autocomplete="tel" value="<?= e(post_string('telefone')) ?>">
            </div>
            <div class="rental-times">
                <div class="field">
                    <label for="inicio">Início</label>
                    <input id="inicio" name="inicio" type="datetime-local" min="<?= e($minimumDateTime) ?>" required value="<?= e(post_string('inicio')) ?>">
                </div>
                <div class="field">
                    <label for="fim">Término</label>
                    <input id="fim" name="fim" type="datetime-local" min="<?= e($minimumDateTime) ?>" required value="<?= e(post_string('fim')) ?>">
                </div>
            </div>
            <button class="button" type="submit" <?= !$courts ? 'disabled' : '' ?>>Confirmar reserva</button>
        </form>
        <p class="rental-note">A reserva fica confirmada e o pagamento pendente até ser combinado diretamente com a quadra.</p>
    </section>
</main>
</body>
</html>
