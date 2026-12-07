<?php
declare(strict_types=1);
require __DIR__ . '/../includes/functions.php';
require_login();

$pdo = db();
$error = '';
$editId = filter_input(INPUT_GET, 'editar', FILTER_VALIDATE_INT) ?: 0;
$editing = null;
if ($editId > 0) {
    $statement = $pdo->prepare('SELECT * FROM quadras WHERE id = ?');
    $statement->execute([$editId]);
    $editing = $statement->fetch();
    if (!$editing) {
        flash('error', 'A quadra solicitada não foi encontrada.');
        redirect('quadras/index.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post_string('action');
    if ($action === 'delete') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            $error = 'Quadra inválida.';
        } else {
            try {
                $statement = $pdo->prepare('DELETE FROM quadras WHERE id = ?');
                $statement->execute([$id]);
                flash('success', 'Quadra excluída com sucesso.');
                redirect('quadras/index.php');
            } catch (PDOException $exception) {
                if ($exception->getCode() !== '23000') {
                    throw $exception;
                }
                $error = 'Esta quadra possui reservas vinculadas e não pode ser excluída.';
            }
        }
    } elseif ($action === 'save') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $name = post_string('nome');
        $address = post_string('endereco');
        $description = post_string('descricao');
        $price = filter_var($_POST['preco_hora'] ?? null, FILTER_VALIDATE_FLOAT);
        $available = isset($_POST['disponivel']) ? 1 : 0;
        if (strlen($name) < 3 || strlen($name) > 80 || strlen($address) < 5 || strlen($address) > 255 ||
            strlen($description) < 5 || strlen($description) > 5000 ||
            $price === false || $price <= 0 || $price > 99999999) {
            $error = 'Preencha nome, endereço, descrição e preço válido para a quadra.';
        } else {
            $statement = $pdo->prepare('SELECT id FROM quadras WHERE nome = ? AND id <> ?');
            $statement->execute([$name, $id]);
            if ($statement->fetch()) {
                $error = 'Já existe uma quadra com esse nome.';
            } else {
                if ($id > 0) {
                    $statement = $pdo->prepare('UPDATE quadras SET nome = ?, endereco = ?, descricao = ?, preco_hora = ?, disponivel = ? WHERE id = ?');
                    $statement->execute([$name, $address, $description, $price, $available, $id]);
                } else {
                    $statement = $pdo->prepare('INSERT INTO quadras (nome, endereco, descricao, preco_hora, disponivel) VALUES (?, ?, ?, ?, ?)');
                    $statement->execute([$name, $address, $description, $price, $available]);
                }
                flash('success', $id > 0 ? 'Quadra atualizada com sucesso.' : 'Quadra cadastrada com sucesso.');
                redirect('quadras/index.php');
            }
        }
    } else {
        http_response_code(400);
        exit('Ação inválida.');
    }
}

$courts = $pdo->query('SELECT * FROM quadras ORDER BY nome')->fetchAll();
$pageTitle = 'Quadras';
$pageStyle = 'courts';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($error !== ''): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<div class="form-layout">
    <section class="panel">
        <div class="panel-heading"><div><h2><?= $editing ? 'Editar quadra' : 'Cadastrar quadra' ?></h2><p>Informações da estrutura e preço de locação.</p></div></div>
        <form method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
            <div class="field" style="margin-bottom:13px"><label for="nome">Nome da quadra</label><input id="nome" name="nome" required minlength="3" maxlength="80" value="<?= e($_POST['nome'] ?? $editing['nome'] ?? '') ?>"></div>
            <div class="field" style="margin-bottom:13px"><label for="endereco">Endereço</label><input id="endereco" name="endereco" required minlength="5" maxlength="255" value="<?= e($_POST['endereco'] ?? $editing['endereco'] ?? '') ?>"></div>
            <div class="field" style="margin-bottom:13px"><label for="descricao">Descrição</label><textarea id="descricao" name="descricao" required minlength="5" maxlength="5000"><?= e($_POST['descricao'] ?? $editing['descricao'] ?? '') ?></textarea></div>
            <div class="field" style="margin-bottom:13px"><label for="preco_hora">Preço por hora (R$)</label><input id="preco_hora" name="preco_hora" type="number" min="0.01" max="99999999" step="0.01" required value="<?= e($_POST['preco_hora'] ?? $editing['preco_hora'] ?? '') ?>"></div>
            <div class="field"><label class="check-field"><input name="disponivel" type="checkbox" value="1" <?= isset($_POST['disponivel']) || (!isset($_POST['action']) && (int) ($editing['disponivel'] ?? 1) === 1) ? 'checked' : '' ?>> Disponível para reservas</label></div>
            <div class="form-actions"><button class="button" type="submit"><?= $editing ? 'Salvar alterações' : 'Cadastrar quadra' ?></button><?php if ($editing): ?><a class="button button-quiet" href="<?= e(url('quadras/index.php')) ?>">Cancelar</a><?php endif; ?></div>
        </form>
    </section>
    <section class="panel">
        <div class="panel-heading"><div><h2>Quadras cadastradas</h2><p><?= count($courts) ?> quadra(s).</p></div></div>
        <div class="table-wrap"><table><thead><tr><th>Quadra</th><th>Endereço</th><th>Preço/hora</th><th>Disponibilidade</th><th>Ações</th></tr></thead><tbody>
        <?php if (!$courts): ?><tr><td class="empty" colspan="5">Cadastre a primeira quadra para começar.</td></tr><?php endif; ?>
        <?php foreach ($courts as $court): ?><tr><td><strong><?= e($court['nome']) ?></strong><br><span class="muted"><?= e($court['descricao']) ?></span></td><td><?= e($court['endereco']) ?></td><td><?= e(format_money($court['preco_hora'])) ?></td><td><span class="badge <?= $court['disponivel'] ? '' : 'badge-cancelled' ?>"><?= $court['disponivel'] ? 'Disponível' : 'Indisponível' ?></span></td><td><div class="row-actions"><a class="button button-small button-quiet" href="<?= e(url('quadras/index.php?editar=' . $court['id'])) ?>">Editar</a><form method="post" data-confirm="Excluir esta quadra?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $court['id'] ?>"><button class="button button-small button-danger" type="submit">Excluir</button></form></div></td></tr><?php endforeach; ?>
        </tbody></table></div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
