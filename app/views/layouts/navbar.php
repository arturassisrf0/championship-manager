<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$estaAutenticadoNavbar = ($_SESSION['autenticado'] ?? false) === true && isset($_SESSION['usuario_id']);
$nomeNavbar = $_SESSION['usuario_nome'] ?? ($estaAutenticadoNavbar ? 'Organizador' : 'Visitante');
$letraNavbar = mb_substr($nomeNavbar, 0, 1, 'UTF-8');
$destinoNavbar = $destinoNavbar ?? BASE_URL . '/home';
if ($estaAutenticadoNavbar && empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<header class="topbar">
    <nav class="container d-flex align-items-center justify-content-between gap-3" aria-label="Navegação principal">
        <a class="d-flex align-items-center gap-2 text-white text-decoration-none fw-semibold" href="<?= htmlspecialchars($destinoNavbar, ENT_QUOTES, 'UTF-8') ?>">
            <img src="<?= BASE_URL ?>/assets/img/logo-12campeonatos4.webp" alt="" class="topbar-logo">
            <span>1-2 Campeonatos</span>
        </a>
        <div class="d-flex align-items-center gap-2">
            <?php if ($estaAutenticadoNavbar): ?>
                <?php if (($_SESSION['usuario_perfil'] ?? '') === 'EQUIPE'): ?><a class="btn btn-sm btn-outline-light" href="<?= BASE_URL ?>/meus-campeonatos">Meus campeonatos</a><?php endif; ?>
                <span class="user-btn"><span class="avatar" aria-hidden="true"><?= htmlspecialchars($letraNavbar, ENT_QUOTES, 'UTF-8') ?></span><span class="d-none d-sm-inline"><?= htmlspecialchars($nomeNavbar, ENT_QUOTES, 'UTF-8') ?></span><span class="visually-hidden"><?= ($_SESSION['usuario_perfil'] ?? 'ORGANIZADOR') === 'EQUIPE' ? 'Perfil equipe' : 'Perfil organizador' ?></span></span>
                <form action="<?= BASE_URL ?>/logout" method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>"><button type="submit" class="btn btn-sm btn-outline-light">Sair</button></form>
            <?php elseif (empty($hideEntryButton)): ?>
                <a class="btn btn-sm btn-outline-light" href="<?= BASE_URL ?>/login">Entrar</a>
            <?php endif; ?>
        </div>
    </nav>
</header>
