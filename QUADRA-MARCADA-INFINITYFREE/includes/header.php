<?php
$pageTitle = $pageTitle ?? 'Painel';
$pageStyle = $pageStyle ?? 'dashboard';
$notice = take_flash();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Gestão profissional de quadras FUT7 e reservas.">
    <title><?= e($pageTitle) ?> | Quadra Marcada</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/pages/' . $pageStyle . '.css')) ?>">
    <script src="<?= e(url('assets/js/app.js')) ?>" defer></script>
</head>
<body class="app-page page-<?= e($pageStyle) ?>">
<div class="app-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <main class="main-content">
        <header class="topbar">
            <div>
                <p class="eyebrow">GESTÃO ESPORTIVA</p>
                <h1><?= e($pageTitle) ?></h1>
            </div>
            <div class="user-menu">
                <span><?= e($_SESSION['user']['name'] ?? '') ?></span>
                <form method="post" action="<?= e(url('logout.php')) ?>">
                    <?= csrf_field() ?>
                    <button class="button button-quiet" type="submit">Sair</button>
                </form>
            </div>
        </header>
        <?php if ($notice): ?>
            <div class="alert alert-<?= e($notice['type']) ?>" role="status"><?= e($notice['message']) ?></div>
        <?php endif; ?>
