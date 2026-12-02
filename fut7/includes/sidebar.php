<?php
$scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$navItems = [
    ['index.php', '◈', 'Visão geral'],
    ['reservas/index.php', '▦', 'Agenda'],
    ['quadras/index.php', '▤', 'Quadras'],
    ['usuarios/index.php', '♙', 'Usuários'],
    ['pagamentos/index.php', 'R$', 'Pagamentos'],
    ['relatorios/index.php', '▥', 'Relatórios'],
];
?>
<aside class="sidebar">
    <a class="brand" href="<?= e(url('index.php')) ?>">
        <span class="brand-mark">F7</span>
        <span><strong>FUT7</strong><small>ARENA MANAGER</small></span>
    </a>
    <div class="nav-caption">MENU PRINCIPAL</div>
    <nav aria-label="Navegação principal">
        <?php foreach ($navItems as [$path, $icon, $label]): ?>
            <?php $active = $path === 'index.php' ? $scriptPath === url($path) : str_contains($scriptPath, '/' . dirname($path) . '/'); ?>
            <a class="nav-link<?= $active ? ' active' : '' ?>" href="<?= e(url($path)) ?>"<?= $active ? ' aria-current="page"' : '' ?>>
                <span class="nav-icon"><?= e($icon) ?></span><span><?= e($label) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-bottom">
        <div class="sidebar-tip"><span class="tip-dot"></span><span><strong>Arena em operação</strong><small>Seu espaço, em jogo.</small></span></div>
        <form method="post" action="<?= e(url('logout.php')) ?>" class="logout-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="nav-link logout-link" type="submit"><span class="nav-icon">↪</span><span>Sair da conta</span></button></form>
    </div>
</aside>
<div class="sidebar-backdrop"></div>
