<aside class="sidebar">
    <a class="brand" href="<?= e(url('painel.php')) ?>"><span class="brand-mark">⚽</span><span>Quadra<span class="brand-accent">Marcada</span></span></a>
    <nav class="side-nav" aria-label="Menu principal">
        <a href="<?= e(url('painel.php')) ?>">▦ <span>Visão geral</span></a>
        <a href="<?= e(url('reservas/index.php')) ?>">◷ <span>Reservas e agenda</span></a>
        <a href="<?= e(url('quadras/index.php')) ?>">⚽ <span>Quadras</span></a>
        <?php if (($_SESSION['user']['role'] ?? '') === 'admin'): ?><a href="<?= e(url('usuarios/index.php')) ?>">♙ <span>Usuários</span></a><?php endif; ?>
        <a href="<?= e(url('pagamentos/index.php')) ?>">＄ <span>Pagamentos</span></a>
        <a href="<?= e(url('relatorios/index.php')) ?>">▤ <span>Relatórios</span></a>
    </nav>
    <div class="sidebar-bottom">
        <span class="online-dot"></span>
        <div><strong>Sistema ativo</strong><small>Controle de quadras FUT7</small></div>
    </div>
</aside>
