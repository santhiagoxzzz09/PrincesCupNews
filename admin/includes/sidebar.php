<?php $paginaAtual = basename($_SERVER["PHP_SELF"]); ?>
<aside class="admin-sidebar" data-csrf="<?= h(csrfToken()) ?>">
    <div class="admin-sidebar-logo">
        <div class="admin-brand-mark"><img src="<?= url(
            "img/escudos/logo.jpg",
        ) ?>" alt=""></div>
        <div>
            <span class="admin-brand-title">PRINCES CUP</span>
            <span class="admin-brand-sub">Painel administrativo</span>
        </div>
    </div>
    <nav class="admin-nav">
        <?php if (podeAdministrar("index.php")): ?><a href="<?= url(
    "admin/index.php",
) ?>" class="admin-nav-link <?= $paginaAtual === "index.php"
    ? "active"
    : "" ?>"><i class="bi bi-grid-1x2"></i> Painel admin</a><?php endif; ?>
        <div class="admin-nav-label">Conteúdo</div>
        <?php if (podeAdministrar("noticias.php")): ?><a href="<?= url(
    "admin/noticias.php",
) ?>" class="admin-nav-link <?= $paginaAtual === "noticias.php"
    ? "active"
    : "" ?>"><i class="bi bi-file-earmark-text"></i> Notícias</a><?php endif; ?>
        <?php if (podeAdministrar("usuarios.php")): ?><a href="<?= url(
    "admin/usuarios.php",
) ?>" class="admin-nav-link <?= $paginaAtual === "usuarios.php"
    ? "active"
    : "" ?>"><i class="bi bi-people"></i> Usuários</a><?php endif; ?>
        <div class="admin-nav-label">Campeonato</div>
        <?php if (podeAdministrar("times.php")): ?><a href="<?= url(
    "admin/times.php",
) ?>" class="admin-nav-link <?= $paginaAtual === "times.php"
    ? "active"
    : "" ?>"><i class="bi bi-shield"></i> Times</a><?php endif; ?>
        <?php if (podeAdministrar("jogadores.php")): ?><a href="<?= url(
    "admin/jogadores.php",
) ?>" class="admin-nav-link <?= $paginaAtual === "jogadores.php"
    ? "active"
    : "" ?>"><i class="bi bi-person"></i> Jogadores</a><?php endif; ?>
        <?php if (podeAdministrar("jogos.php")): ?><a href="<?= url(
    "admin/jogos.php",
) ?>" class="admin-nav-link <?= in_array($paginaAtual, ["jogos.php", "sumula.php"], true)
    ? "active"
    : "" ?>"><i class="bi bi-calendar3"></i> Jogos</a><?php endif; ?>
        <?php if (podeAdministrar("classificacao.php")): ?><a href="<?= url(
    "admin/classificacao.php",
) ?>" class="admin-nav-link <?= $paginaAtual === "classificacao.php"
    ? "active"
    : "" ?>"><i class="bi bi-list-ol"></i> Classificação</a><?php endif; ?>
        <?php if (podeAdministrar("estatisticas.php")): ?><a href="<?= url(
    "admin/estatisticas.php",
) ?>" class="admin-nav-link <?= $paginaAtual === "estatisticas.php"
    ? "active"
    : "" ?>"><i class="bi pc-ico-cartao"></i> Cartões</a><?php endif; ?>
        <div class="admin-nav-label">Sistema</div>
        <a href="<?= url(
            "index.php",
        ) ?>" class="admin-nav-link" target="_blank"><i class="bi bi-box-arrow-up-right"></i> Abrir portal</a>
        <a href="<?= urlSair() ?>" class="admin-nav-link admin-logout" data-confirm="Deseja realmente sair?"><i class="bi bi-box-arrow-right"></i> Sair</a>
    </nav>
</aside>
