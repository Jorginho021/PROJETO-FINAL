<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Encontre e reserve uma quadra ou acesse a gestão do seu espaço.">
    <title>Quadra Marcada | Encontre sua quadra</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/pages/landing.css')) ?>">
</head>
<body class="landing-page">
<header class="landing-header">
    <a class="brand" href="<?= e(url('index.php')) ?>"><span class="brand-mark">⚽</span><span>Quadra<span class="brand-accent">Marcada</span></span></a>
    <a class="button button-quiet" href="<?= e(url('login.php')) ?>">Entrar</a>
</header>
<main class="landing-main">
    <section class="landing-hero">
        <p class="landing-eyebrow">ESPORTE MAIS PERTO</p>
        <h1>O próximo jogo começa aqui.</h1>
        <p>Encontre um espaço para jogar ou cuide da sua quadra em um só lugar.</p>
    </section>
    <section class="landing-choices" aria-label="Escolha como deseja continuar">
        <a class="landing-card landing-card-rent" href="<?= e(url('alugar.php')) ?>">
            <span class="landing-icon" aria-hidden="true">⚽</span>
            <h2>Quero alugar</h2>
            <p>Confira quadras disponíveis e reserve seu horário sem criar uma conta.</p>
            <span class="landing-action">Encontrar uma quadra <span aria-hidden="true">→</span></span>
        </a>
        <a class="landing-card landing-card-owner" href="<?= e(url('cadastro.php')) ?>">
            <span class="landing-icon" aria-hidden="true">🏟️</span>
            <h2>Tenho uma quadra</h2>
            <p>Cadastre uma conta para gerenciar quadras, reservas e pagamentos.</p>
            <span class="landing-action">Cadastrar meu espaço <span aria-hidden="true">→</span></span>
        </a>
        <a class="landing-card landing-card-admin" href="<?= e(url('login.php')) ?>">
            <span class="landing-icon" aria-hidden="true">🔐</span>
            <h2>Sou administrador</h2>
            <p>Acesse o painel administrativo para acompanhar a operação.</p>
            <span class="landing-action">Acessar painel <span aria-hidden="true">→</span></span>
        </a>
    </section>
</main>
<footer class="landing-footer">Quadra Marcada · Encontre seu próximo jogo</footer>
</body>
</html>
