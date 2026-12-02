<?php
$pageTitle = $pageTitle ?? 'Painel';
$currentUser = current_user();
$notice = take_flash();
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#101812">
    <title><?= e($pageTitle) ?> | FUT7 Arena</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <script defer src="<?= e(url('assets/js/app.js')) ?>"></script>
</head>
<body>
<div class="app-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <main class="main-content">
        <header class="topbar">
            <button class="menu-toggle" type="button" aria-label="Abrir menu" aria-expanded="false">☰</button>
            <div class="topbar-title">
                <span class="eyebrow">GESTÃO ESPORTIVA</span>
                <h1><?= e($pageTitle) ?></h1>
            </div>
            <div class="profile-chip">
                <span class="avatar"><?= e(mb_strtoupper(mb_substr($currentUser['nome'] ?? 'U', 0, 1))) ?></span>
                <span><strong><?= e($currentUser['nome'] ?? '') ?></strong><small><?= e(ucfirst($currentUser['perfil'] ?? '')) ?></small></span>
            </div>
        </header>
        <div class="content">
            <?php if ($notice): ?>
                <div class="alert alert-<?= e($notice['type']) ?>" role="status"><?= e($notice['message']) ?></div>
            <?php endif; ?>
