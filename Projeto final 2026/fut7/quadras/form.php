<?php
declare(strict_types=1);
require __DIR__ . '/../config/bootstrap.php';
require_auth();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$quadra = ['nome' => '', 'endereco' => '', 'descricao' => '', 'preco_hora' => '', 'disponivel' => 1];
if ($id) {
    $stmt = db()->prepare('SELECT * FROM quadras WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $found = $stmt->fetch();
    if (!$found) {
        http_response_code(404);
        exit('Quadra não encontrada.');
    }
    $quadra = $found;
}
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $quadra['nome'] = trim((string) ($_POST['nome'] ?? ''));
    $quadra['endereco'] = trim((string) ($_POST['endereco'] ?? ''));
    $quadra['descricao'] = trim((string) ($_POST['descricao'] ?? ''));
    $quadra['preco_hora'] = str_replace(',', '.', trim((string) ($_POST['preco_hora'] ?? '')));
    $quadra['disponivel'] = isset($_POST['disponivel']) ? 1 : 0;
    if ($quadra['nome'] === '' || mb_strlen($quadra['nome']) > 100) {
        $errors[] = 'Informe o nome da quadra (até 100 caracteres).';
    }
    if ($quadra['endereco'] === '' || mb_strlen($quadra['endereco']) > 255) {
        $errors[] = 'Informe o endereço (até 255 caracteres).';
    }
    if (mb_strlen($quadra['descricao']) > 10000) {
        $errors[] = 'A descrição deve ter até 10.000 caracteres.';
    }
    if (!is_numeric($quadra['preco_hora']) || (float) $quadra['preco_hora'] <= 0 || (float) $quadra['preco_hora'] > 99999999) {
        $errors[] = 'Informe um preço por hora válido e maior que zero.';
    }
    if (!$errors) {
        try {
            $values = ['nome' => $quadra['nome'], 'endereco' => $quadra['endereco'], 'descricao' => $quadra['descricao'] ?: null, 'preco' => number_format((float) $quadra['preco_hora'], 2, '.', ''), 'disponivel' => $quadra['disponivel']];
            if ($id) {
                $values['id'] = $id;
                db()->prepare('UPDATE quadras SET nome = :nome, endereco = :endereco, descricao = :descricao, preco_hora = :preco, disponivel = :disponivel WHERE id = :id')->execute($values);
            } else {
                db()->prepare('INSERT INTO quadras (nome, endereco, descricao, preco_hora, disponivel) VALUES (:nome, :endereco, :descricao, :preco, :disponivel)')->execute($values);
            }
            flash('success', $id ? 'Quadra atualizada com sucesso.' : 'Quadra cadastrada com sucesso.');
            redirect('quadras/index.php');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors[] = 'Já existe uma quadra com esse nome.';
            } else {
                throw $exception;
            }
        }
    }
}
$pageTitle = $id ? 'Editar quadra' : 'Nova quadra';
require __DIR__ . '/../includes/header.php';
?>
<div class="section-heading"><div><span class="eyebrow">ESTRUTURA ESPORTIVA</span><h2><?= $id ? 'Atualize os dados da quadra' : 'Cadastre uma quadra' ?></h2></div><a class="button button-outline" href="<?= e(url('quadras/index.php')) ?>">← Voltar</a></div>
<section class="panel form-panel"><?php foreach ($errors as $error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" class="form-grid"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Nome da quadra<input name="nome" required maxlength="100" value="<?= e($quadra['nome']) ?>" placeholder="Ex.: Arena Principal"></label><label>Preço por hora <span class="optional">(R$)</span><input type="number" name="preco_hora" required min="0.01" max="99999999" step="0.01" value="<?= e($quadra['preco_hora']) ?>" placeholder="180,00"></label><label class="full-span">Endereço<input name="endereco" required maxlength="255" value="<?= e($quadra['endereco']) ?>" placeholder="Rua, número, bairro, cidade"></label><label class="full-span">Descrição <span class="optional">(opcional)</span><textarea name="descricao" rows="4" maxlength="10000" placeholder="Detalhes como tipo de gramado, iluminação ou vestiários"><?= e($quadra['descricao']) ?></textarea></label><label class="checkbox-label full-span"><input type="checkbox" name="disponivel" value="1" <?= $quadra['disponivel'] ? 'checked' : '' ?>> Disponível para receber novas reservas</label><div class="form-actions full-span"><button class="button button-primary" type="submit"><?= $id ? 'Salvar alterações' : 'Cadastrar quadra' ?></button><a class="button button-outline" href="<?= e(url('quadras/index.php')) ?>">Cancelar</a></div></form></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
