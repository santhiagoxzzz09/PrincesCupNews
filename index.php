<?php
$pageTitulo = "Início";
require_once "includes/db.php";
require_once "includes/functions.php";
require_once "includes/auth.php";

$pdo = getDB();
$acessoPortal = isPortalAuthenticated();

$noticias = $proximosJogos = $ultResultados = $classificacao = $artilheiros = [];
if ($acessoPortal) {
    $noticias = $pdo
    ->query(
        "
    SELECT n.*, a.nome AS autor FROM noticias n
    JOIN administradores a ON a.id = n.admin_id
    WHERE n.publicada = 1 ORDER BY n.destaque DESC, n.publicado_em DESC LIMIT 6
",
    )
    ->fetchAll();

    $proximosJogos = $pdo
    ->query(
        "
    SELECT j.*, tc.nome AS time_casa, tc.sigla AS sigla_casa, tc.escudo AS esc_casa,
           tf.nome AS time_fora, tf.sigla AS sigla_fora, tf.escudo AS esc_fora
    FROM jogos j JOIN times tc ON tc.id=j.time_casa_id JOIN times tf ON tf.id=j.time_fora_id
    WHERE j.status='em_andamento' OR (j.status='agendado' AND j.data_hora >= NOW())
    ORDER BY (j.status='em_andamento') DESC, j.data_hora ASC LIMIT 4
",
    )
    ->fetchAll();

    $ultResultados = $pdo
    ->query(
        "
    SELECT j.*, tc.nome AS time_casa, tc.sigla AS sigla_casa, tc.escudo AS esc_casa,
           tf.nome AS time_fora, tf.sigla AS sigla_fora, tf.escudo AS esc_fora
    FROM jogos j JOIN times tc ON tc.id=j.time_casa_id JOIN times tf ON tf.id=j.time_fora_id
    WHERE j.status = 'finalizado' ORDER BY j.data_hora DESC LIMIT 4
",
    )
    ->fetchAll();

    $classificacao = $pdo
    ->query(
        "
    SELECT c.*, t.nome, t.sigla, t.escudo FROM classificacao c
    JOIN times t ON t.id=c.time_id
    ORDER BY c.pontos DESC, c.saldo_gols DESC, c.gols_pro DESC, c.time_id ASC LIMIT 5
",
    )
    ->fetchAll();

    $artilheiros = $pdo
    ->query(
        "
    SELECT j.id AS jogador_id, t.id AS time_id, j.nome, j.apelido, t.nome AS time_nome, t.sigla, SUM(a.gols) AS total_gols
    FROM artilheiros a JOIN jogos partida ON partida.id=a.jogo_id AND partida.status='finalizado' AND a.tipo<>'contra' JOIN jogadores j ON j.id=a.jogador_id JOIN times t ON t.id=a.time_id
    GROUP BY a.jogador_id,j.nome,j.apelido,t.nome,t.sigla ORDER BY total_gols DESC LIMIT 5
",
    )
    ->fetchAll();
} else {
    $noticiasPreview = $pdo
        ->query(
            "SELECT titulo,subtitulo,slug,imagem,categoria,destaque,publicado_em,visualizacoes FROM noticias WHERE publicada=1 ORDER BY destaque DESC,publicado_em DESC LIMIT 3",
        )
        ->fetchAll();

    $jogosPreview = $pdo
        ->query(
            "SELECT j.id,j.status,j.data_hora,j.local,tc.nome AS time_casa,tc.sigla AS sigla_casa,tc.escudo AS esc_casa,tf.nome AS time_fora,tf.sigla AS sigla_fora,tf.escudo AS esc_fora FROM jogos j JOIN times tc ON tc.id=j.time_casa_id JOIN times tf ON tf.id=j.time_fora_id WHERE j.status='em_andamento' OR (j.status='agendado' AND j.data_hora>=NOW()) ORDER BY (j.status='em_andamento') DESC,j.data_hora ASC LIMIT 3",
        )
        ->fetchAll();

    $classificacaoPreview = $pdo
        ->query(
            "SELECT c.time_id,c.pontos,t.nome,t.sigla,t.escudo FROM classificacao c JOIN times t ON t.id=c.time_id ORDER BY c.pontos DESC,c.saldo_gols DESC,c.gols_pro DESC,c.time_id ASC LIMIT 3",
        )
        ->fetchAll();
}

require_once "includes/header.php";
?>

<section class="hero-banner home-hero">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-7 hero-content">
                <div class="hero-badge">TEMPORADA <?= h(APP_SEASON) ?></div>
                <h1 class="hero-title">Seu guia da<br><span>Princes Cup.</span></h1>
                <p class="hero-desc"><?= $acessoPortal
                    ? "Veja quando os times jogam, confira os resultados e acompanhe a classificação do campeonato."
                    : "Acompanhe a Princes Cup. Crie sua conta gratuitamente para consultar jogos, resultados, notícias e classificação." ?></p>
                <?php if ($acessoPortal): ?>
                <div class="hero-actions">
                    <a href="jogos.php" class="btn btn-primary btn-lg">Ver jogos e resultados</a>
                    <a href="classificacao.php" class="btn btn-outline-light btn-lg">Ver classificação</a>
                </div>
                <?php endif; ?>
            </div>
            <div class="col-lg-5">
                <section class="featured-fixture" aria-label="Destaque da agenda">
                    <?php if ($acessoPortal): ?>
                    <?php $destaqueJogo = $proximosJogos[0] ?? null; ?>
                    <?php if ($destaqueJogo): ?>
                        <div class="featured-fixture-heading"><span><?= $destaqueJogo[
                            "status"
                        ] === "em_andamento"
                            ? "EM ANDAMENTO"
                            : "PRÓXIMO CONFRONTO" ?></span><span>Rodada <?= (int) $destaqueJogo[
    "rodada"
] ?></span></div>
                        <div class="featured-fixture-teams">
                            <div><?= escudoTime(
                                $destaqueJogo["esc_casa"],
                                $destaqueJogo["sigla_casa"],
                            ) ?><strong><?= h(
    $destaqueJogo["time_casa"],
) ?></strong></div>
                            <span class="featured-fixture-vs"><?= $destaqueJogo[
                                "status"
                            ] === "em_andamento"
                                ? (int) $destaqueJogo["gols_casa"] .
                                    " × " .
                                    (int) $destaqueJogo["gols_fora"]
                                : "×" ?></span>
                            <div><?= escudoTime(
                                $destaqueJogo["esc_fora"],
                                $destaqueJogo["sigla_fora"],
                            ) ?><strong><?= h(
    $destaqueJogo["time_fora"],
) ?></strong></div>
                        </div>
                        <div class="featured-fixture-detail"><?= dataFormatada(
                            $destaqueJogo["data_hora"],
                            true,
                        ) ?> · <?= h(
     $destaqueJogo["local"] ?: "Local a confirmar",
 ) ?></div>
                        <a href="jogo.php?id=<?= (int) $destaqueJogo["id"] ?>">Ver detalhes da partida <i class="bi bi-arrow-right"></i></a>
                    <?php else: ?>
                        <span class="eyebrow is-info">TEMPORADA <?= h(
                            APP_SEASON,
                        ) ?></span>
                        <h2>A próxima rodada está chegando.</h2>
                        <p>Consulte os resultados e acompanhe a atualização do calendário.</p>
                        <a href="jogos.php">Consultar calendário <i class="bi bi-arrow-right"></i></a>
                    <?php endif; ?>
                    <?php else: ?>
                        <span class="eyebrow">ACESSO PARA USUÁRIOS</span>
                        <h2>O campeonato mais perto de você.</h2>
                        <p>Calendário, resultados, notícias e estatísticas em um só lugar.</p>
                        <span class="featured-fixture-detail">Entre ou crie sua conta para desbloquear o portal.</span>
                    <?php endif; ?>
                </section>
            </div>
        </div>
    </div>
</section>
<?php include "includes/inicio-personalizado.php"; ?>


<?php if ($acessoPortal): ?>
<section class="home-section">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-8">
                <div class="editorial-heading">
                    <div><h2>Últimas notícias</h2></div>
                    <a href="noticias.php" class="clean-link">Todas as notícias <i class="bi bi-arrow-right"></i></a>
                </div>

                <?php if ($noticias): ?>
                    <?php $principal = $noticias[0]; ?>
                    <article class="lead-story">
                        <a href="noticia.php?slug=<?= h(
                            $principal["slug"],
                        ) ?>" class="lead-story-image<?= $principal["imagem"] &&
                            file_exists("img/" . $principal["imagem"])
                                ? " lead-story-image-full"
                                : "" ?>">
                            <?php if (
                                $principal["imagem"] &&
                                file_exists("img/" . $principal["imagem"])
                            ): ?>
                                <img src="img/<?= h(
                                    $principal["imagem"],
                                ) ?>" alt="<?= h($principal["titulo"]) ?>">
                            <?php else: ?>
                                <div class="news-image-fallback"><span>PRINCES CUP</span></div>
                            <?php endif; ?>
                            <?php if (
                                $principal["destaque"]
                            ): ?><span class="lead-story-tag">EM DESTAQUE</span><?php endif; ?>
                        </a>
                        <div class="lead-story-body">
                            <div class="lead-story-category"><?= labelCategoria(
                                $principal["categoria"],
                            ) ?></div>
                            <h3><a href="noticia.php?slug=<?= h(
                                $principal["slug"],
                            ) ?>"><?= h($principal["titulo"]) ?></a></h3>
                            <?php if ($principal["subtitulo"]): ?><p><?= h(
    $principal["subtitulo"],
) ?></p><?php endif; ?>
                            <div class="story-meta"><span><?= h(
                                $principal["autor"],
                            ) ?></span><span><?= dataRelativa(
    $principal["publicado_em"],
) ?></span><span><?= number_format(
    $principal["visualizacoes"],
) ?> visualizações</span></div>
                        </div>
                    </article>

                    <div class="news-grid-pro">
                        <?php foreach (array_slice($noticias, 1) as $n): ?>
                            <article class="story-card-pro">
                                <a href="noticia.php?slug=<?= h(
                                    $n["slug"],
                                ) ?>" class="story-card-image">
                                    <?php if (
                                        $n["imagem"] &&
                                        file_exists("img/" . $n["imagem"])
                                    ): ?>
                                        <img src="img/<?= h(
                                            $n["imagem"],
                                        ) ?>" alt="<?= h($n["titulo"]) ?>">
                                    <?php else: ?><div class="news-image-fallback compact"><i class="bi bi-newspaper news-fallback-icone" aria-hidden="true"></i></div><?php endif; ?>
                                </a>
                                <div class="story-card-body">
                                    <div class="story-category"><?= labelCategoria(
                                        $n["categoria"],
                                    ) ?></div>
                                    <h3><a href="noticia.php?slug=<?= h(
                                        $n["slug"],
                                    ) ?>"><?= h($n["titulo"]) ?></a></h3>
                                    <div class="story-meta"><span><?= dataRelativa(
                                        $n["publicado_em"],
                                    ) ?></span><span><?= (int) $n[
    "visualizacoes"
] ?> visualizações</span></div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state-pro">Nenhuma notícia publicada até o momento.</div>
                <?php endif; ?>

                <?php if ($ultResultados): ?>
                <div class="results-block">
                    <div class="editorial-heading compact-heading">
                        <div><h2>Últimos resultados</h2></div>
                        <a href="jogos.php" class="clean-link">Todos os jogos <i class="bi bi-arrow-right"></i></a>
                    </div>
                    <div class="results-list-pro">
                        <?php foreach ($ultResultados as $j): ?>
                        <div class="result-row-pro">
                            <div class="result-date"><strong><?= date(
                                "d/m",
                                strtotime($j["data_hora"]),
                            ) ?></strong><span><?= date(
    "H:i",
    strtotime($j["data_hora"]),
) ?></span></div>
                            <div class="result-team home"><?= escudoTime(
                                $j["esc_casa"],
                                $j["sigla_casa"],
                            ) ?><span><?= h($j["time_casa"]) ?></span></div>
                            <div class="result-score"><strong><?= (int) $j[
                                "gols_casa"
                            ] ?></strong><span>—</span><strong><?= (int) $j[
    "gols_fora"
] ?></strong></div>
                            <div class="result-team away"><?= escudoTime(
                                $j["esc_fora"],
                                $j["sigla_fora"],
                            ) ?><span><?= h($j["time_fora"]) ?></span></div>
                            <a class="result-status" href="jogo.php?id=<?= (int) $j['id'] ?>" aria-label="Ver partida: <?= h($j['time_casa'] . ' contra ' . $j['time_fora']) ?>">Ver jogo <i class="bi bi-arrow-right"></i></a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <aside class="col-lg-4">
                <div class="side-stack">
                    <section class="side-panel">
                        <div class="side-panel-head"><div><h3>Agenda de jogos</h3></div><a href="jogos.php">Ver todos</a></div>
                        <?php if ($proximosJogos): ?>
                            <div class="fixtures-list-pro">
                                <?php foreach ($proximosJogos as $j): ?>
                                <div class="fixture-pro">
                                    <div class="fixture-date"><?php if (
                                        $j["status"] === "em_andamento"
                                    ): ?><strong>Em andamento</strong><?php endif; ?><span><?= date(
    "d/m",
    strtotime($j["data_hora"]),
) ?></span><strong><?= date("H:i", strtotime($j["data_hora"])) ?></strong></div>
                                    <div class="fixture-matchup">
                                        <div class="fixture-team"><span><?= h(
                                            $j["time_casa"],
                                        ) ?></span><?= escudoTime(
    $j["esc_casa"],
    $j["sigla_casa"],
) ?></div>
                                        <div class="fixture-versus">VS</div>
                                        <div class="fixture-team away"><?= escudoTime(
                                            $j["esc_fora"],
                                            $j["sigla_fora"],
                                        ) ?><span><?= h(
    $j["time_fora"],
) ?></span></div>
                                    </div>
                                    <?php if (
                                        $j["local"]
                                    ): ?><div class="fixture-location"><?= h(
    $j["local"],
) ?></div><?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?><div class="empty-side">Nenhum jogo agendado.</div><?php endif; ?>
                    </section>

                    <section class="side-panel standings-panel">
                        <div class="side-panel-head"><div><h3>Classificação</h3></div><a href="classificacao.php">Ver tabela completa</a></div>
                        <?php if ($classificacao): ?>
                            <div class="standings-head"><span>#</span><span>Time</span><span>Pontos</span></div>
                            <?php foreach ($classificacao as $pos => $c): ?>
                            <div class="standing-row">
                                <span class="standing-pos <?= $pos < 2
                                    ? "qualify"
                                    : "" ?>"><?= $pos + 1 ?></span>
                                <div class="standing-team"><?= escudoTime(
                                    $c["escudo"],
                                    $c["sigla"],
                                ) ?><a href="<?= h(url("time.php?id=" . (int) $c["time_id"])) ?>"><?= h($c["nome"]) ?></a></div>
                                <strong><?= (int) $c["pontos"] ?></strong>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?><div class="empty-side">Classificação indisponível.</div><?php endif; ?>
                    </section>

                    <section class="side-panel scorers-panel">
                        <div class="side-panel-head"><div><h3>Quem mais fez gols</h3></div><a href="estatisticas.php">Estatísticas</a></div>
                        <?php if ($artilheiros): ?>
                            <?php foreach ($artilheiros as $idx => $art): ?>
                            <div class="scorer-row">
                                <span class="scorer-rank"><?= $idx + 1 ?></span>
                                <div class="scorer-info"><strong><a href="<?= h(url("jogador.php?id=" . (int) $art["jogador_id"])) ?>"><?= h(
                                    $art["apelido"] ?: $art["nome"],
                                ) ?></a></strong><span><a href="<?= h(url("time.php?id=" . (int) $art["time_id"])) ?>"><?= h(
    $art["time_nome"],
) ?></a></span></div>
                                <div class="scorer-goals"><strong><?= (int) $art[
                                    "total_gols"
                                ] ?></strong><span>gols</span></div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?><div class="empty-side">Nenhum gol registrado.</div><?php endif; ?>
                    </section>
                </div>
            </aside>
        </div>
    </div>
</section>
<?php else: ?>
<section class="home-section visitor-preview">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="editorial-heading">
                    <div><h2>Últimas notícias</h2></div>
                    <a href="<?= h(url("noticias.php")) ?>" class="clean-link">Todas as notícias <i class="bi bi-arrow-right"></i></a>
                </div>
                <?php if ($noticiasPreview): ?>
                    <?php $noticiaDestaque = $noticiasPreview[0]; ?>
                    <article class="lead-story visitor-lead-story">
                        <a href="<?= h(url("noticia.php?slug=" . rawurlencode($noticiaDestaque["slug"]))) ?>" class="lead-story-image<?= $noticiaDestaque["imagem"] && file_exists("img/" . $noticiaDestaque["imagem"]) ? " lead-story-image-full" : "" ?>">
                            <?php if ($noticiaDestaque["imagem"] && file_exists("img/" . $noticiaDestaque["imagem"])): ?>
                                <img src="<?= h(url("img/" . $noticiaDestaque["imagem"])) ?>" alt="<?= h($noticiaDestaque["titulo"]) ?>">
                            <?php else: ?>
                                <div class="news-image-fallback"><span>PRINCES CUP</span></div>
                            <?php endif; ?>
                            <?php if ($noticiaDestaque["destaque"]): ?><span class="lead-story-tag">EM DESTAQUE</span><?php endif; ?>
                        </a>
                        <div class="lead-story-body">
                            <div class="lead-story-category"><?= labelCategoria($noticiaDestaque["categoria"]) ?></div>
                            <h3><a href="<?= h(url("noticia.php?slug=" . rawurlencode($noticiaDestaque["slug"]))) ?>"><?= h($noticiaDestaque["titulo"]) ?></a></h3>
                            <?php if ($noticiaDestaque["subtitulo"]): ?><p><?= h($noticiaDestaque["subtitulo"]) ?></p><?php endif; ?>
                            <div class="story-meta"><span><?= h(dataRelativa($noticiaDestaque["publicado_em"])) ?></span><span><?= number_format((int) $noticiaDestaque["visualizacoes"]) ?> visualizações</span></div>
                            <a class="visitor-read-more" href="<?= h(url("noticia.php?slug=" . rawurlencode($noticiaDestaque["slug"]))) ?>"><i class="bi bi-lock" aria-hidden="true"></i> Entre para ler a notícia completa</a>
                        </div>
                    </article>
                    <div class="news-grid-pro visitor-news-grid">
                        <?php foreach (array_slice($noticiasPreview, 1) as $noticiaPreview): ?>
                            <article class="story-card-pro">
                                <a href="<?= h(url("noticia.php?slug=" . rawurlencode($noticiaPreview["slug"]))) ?>" class="story-card-image">
                                    <?php if ($noticiaPreview["imagem"] && file_exists("img/" . $noticiaPreview["imagem"])): ?>
                                        <img src="<?= h(url("img/" . $noticiaPreview["imagem"])) ?>" alt="<?= h($noticiaPreview["titulo"]) ?>">
                                    <?php else: ?><div class="news-image-fallback compact"><i class="bi bi-newspaper news-fallback-icone" aria-hidden="true"></i></div><?php endif; ?>
                                </a>
                                <div class="story-card-body">
                                    <div class="story-category"><?= labelCategoria($noticiaPreview["categoria"]) ?></div>
                                    <h3><a href="<?= h(url("noticia.php?slug=" . rawurlencode($noticiaPreview["slug"]))) ?>"><?= h($noticiaPreview["titulo"]) ?></a></h3>
                                    <div class="story-meta"><span><?= h(dataRelativa($noticiaPreview["publicado_em"])) ?></span></div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state-pro">As novidades da competição serão publicadas aqui.</div>
                <?php endif; ?>
            </div>
            <aside class="col-lg-4">
                <div class="side-stack visitor-home-side">
                    <section class="side-panel visitor-agenda-preview">
                        <div class="side-panel-head"><div><h3>Agenda de jogos</h3></div><a href="<?= h(url("jogos.php")) ?>">Ver todos</a></div>
                        <?php if ($jogosPreview): ?>
                            <?php foreach ($jogosPreview as $jogoPreview): ?>
                                <div class="fixture-pro">
                                    <div class="fixture-date">
                                        <?php if ($jogoPreview["status"] === "em_andamento"): ?><strong>Em andamento</strong><?php endif; ?>
                                        <span><?= h(date("d/m", strtotime($jogoPreview["data_hora"]))) ?></span>
                                        <strong><?= h(date("H:i", strtotime($jogoPreview["data_hora"]))) ?></strong>
                                    </div>
                                    <div class="fixture-matchup">
                                        <div class="fixture-team"><span><?= h($jogoPreview["time_casa"]) ?></span><?= escudoTime($jogoPreview["esc_casa"], $jogoPreview["sigla_casa"]) ?></div>
                                        <div class="fixture-versus">VS</div>
                                        <div class="fixture-team away"><?= escudoTime($jogoPreview["esc_fora"], $jogoPreview["sigla_fora"]) ?><span><?= h($jogoPreview["time_fora"]) ?></span></div>
                                    </div>
                                    <?php if ($jogoPreview["local"]): ?><div class="fixture-location"><?= h($jogoPreview["local"]) ?></div><?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-side">Os próximos confrontos serão divulgados em breve.</div>
                        <?php endif; ?>
                    </section>
                    <section class="side-panel standings-panel">
                        <div class="side-panel-head"><div><h3>Classificação</h3></div><a href="<?= h(url("classificacao.php")) ?>">Ver tabela completa</a></div>
                        <?php if ($classificacaoPreview): ?>
                            <div class="standings-head"><span>#</span><span>Time</span><span>Pontos</span></div>
                            <?php foreach ($classificacaoPreview as $timePreview => $linhaPreview): ?>
                                <div class="standing-row">
                                    <span class="standing-pos <?= $timePreview < 2 ? "qualify" : "" ?>"><?= $timePreview + 1 ?></span>
                                    <div class="standing-team"><?= escudoTime($linhaPreview["escudo"], $linhaPreview["sigla"]) ?><a href="<?= h(url("time.php?id=" . (int) $linhaPreview["time_id"])) ?>"><?= h($linhaPreview["nome"]) ?></a></div>
                                    <strong><?= (int) $linhaPreview["pontos"] ?></strong>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-side">A classificação aparecerá após os primeiros resultados.</div>
                        <?php endif; ?>
                    </section>
                    <div class="visitor-login-note">
                        <i class="bi bi-unlock" aria-hidden="true"></i>
                        <div><strong>Tem mais esperando por você</strong><span>Entre para ver resultados, estatísticas e todas as notícias.</span></div>
                        <a href="<?= h(url("cadastro.php")) ?>" class="btn btn-primary">Criar conta</a>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</section>
<?php endif; ?>

<?php require_once "includes/footer.php"; ?>
