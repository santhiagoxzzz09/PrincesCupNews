<?php
/**
 * PRINCES CUP NEWS — includes/footer.php
 */
?>
</main>
<footer class="site-footer">
    <div class="footer-top">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <div class="footer-logo mb-3">
                        <div class="logo-icon-sm footer-logo-mark"><img src="<?= url(
                            "img/escudos/logo.jpg",
                        ) ?>" alt=""></div>
                        <div class="logo-text-sm">
                            <span class="logo-princes">PRINCES</span>
                            <span class="logo-cup">CUP <em>NEWS</em></span>
                        </div>
                    </div>
                    <p class="text-muted small">Portal oficial do campeonato Princes Cup. Acompanhe notícias, resultados, classificação e estatísticas da competição.</p>
                </div>
                <div class="col-lg-2 col-md-6 col-6">
                    <h2 class="footer-title h6">Navegação</h2>
                    <ul class="footer-links">
                        <li><a href="<?= url("index.php") ?>">Início</a></li>
                        <li><a href="<?= url(
                            "noticias.php",
                        ) ?>">Notícias</a></li>
                        <li><a href="<?= url("equipes.php") ?>">Times</a></li>
                        <li><a href="<?= url("sobre.php") ?>">Sobre</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-md-6 col-6">
                    <h2 class="footer-title h6">Campeonato</h2>
                    <ul class="footer-links">
                        <li><a href="<?= url("jogos.php") ?>">Jogos e resultados</a></li>
                        <li><a href="<?= url(
                            "classificacao.php",
                        ) ?>">Classificação</a></li>
                        <li><a href="<?= url(
                            "estatisticas.php",
                        ) ?>">Estatísticas</a></li>
                    </ul>
                </div>
                <div class="col-lg-4 col-md-6">
                    <h2 class="footer-title h6">Sobre o torneio</h2>
                    <div class="footer-info">
                        <div class="info-item"><i class="bi bi-calendar-event"></i><span>Temporada <strong><?= h(
                            APP_SEASON,
                        ) ?></strong></span></div>
                        <div class="info-item"><i class="bi bi-people-fill"></i><span><strong><?= (int) $totalTimesPortal ?> <?= $totalTimesPortal === 1
                            ? "time"
                            : "times" ?></strong> participantes</span></div>
                        <div class="info-item"><i class="bi bi-geo-alt-fill"></i><span><?= h(
                            APP_CITY,
                        ) ?></span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                <p class="mb-0 small text-muted">&copy; <?= date(
                    "Y",
                ) ?> <strong>Princes Cup News</strong>. Todos os direitos reservados.</p>
                <p class="mb-0 small text-muted">Projeto Integrador — Técnico em Informática · CEDUP Abílio Paulo</p>
                <a href="<?= url(
                    "login.php?tipo=admin",
                ) ?>" class="footer-link-sm"><i class="bi bi-shield-lock"></i> Admin</a>
            </div>
        </div>
    </div>
</footer>
<script src="<?= url("vendor/bootstrap/bootstrap.bundle.min.js") ?>"></script>
<script src="<?= url(
    "js/main.js?v=" . filemtime(__DIR__ . "/../js/main.js"),
) ?>"></script>
</body>
</html>
