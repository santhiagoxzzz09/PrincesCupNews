<?php
$pageTitulo = "Estatísticas";
$pageClasse = "statistics-page";
require_once "includes/db.php";
require_once "includes/functions.php";
require_once "includes/auth.php";
require_once "includes/icones-esporte.php";
requirePortalAccess("estatisticas.php");

$pdo = getDB();

$artilheiros = $pdo
    ->query(
        "
    SELECT j.id AS jogador_id, t.id AS time_id, j.nome, j.apelido, t.nome AS time_nome, t.sigla,
           SUM(a.gols) AS total_gols, SUM(CASE WHEN a.tipo='penalti' THEN a.gols ELSE 0 END) AS gols_penalti
    FROM artilheiros a JOIN jogos partida ON partida.id=a.jogo_id AND partida.status='finalizado' AND a.tipo<>'contra' JOIN jogadores j ON j.id=a.jogador_id JOIN times t ON t.id=a.time_id
    GROUP BY j.id,t.id,j.nome,j.apelido,t.nome,t.sigla ORDER BY total_gols DESC, j.nome ASC LIMIT 10
",
    )
    ->fetchAll();

$assistencias = $pdo
    ->query(
        "
    SELECT j.id AS jogador_id, t.id AS time_id, j.nome, j.apelido, t.nome AS time_nome, t.sigla, SUM(a.quantidade) AS total_assist
    FROM assistencias a JOIN jogos partida ON partida.id=a.jogo_id AND partida.status='finalizado' JOIN jogadores j ON j.id=a.jogador_id JOIN times t ON t.id=a.time_id
    GROUP BY j.id,t.id,j.nome,j.apelido,t.nome,t.sigla ORDER BY total_assist DESC, j.nome ASC LIMIT 10
",
    )
    ->fetchAll();

$cart_amarelos = $pdo
    ->query(
        "
    SELECT j.id AS jogador_id, t.id AS time_id, j.nome, j.apelido, t.nome AS time_nome, COUNT(*) AS total
    FROM cartoes c JOIN jogos partida ON partida.id=c.jogo_id AND partida.status='finalizado' JOIN jogadores j ON j.id=c.jogador_id JOIN times t ON t.id=c.time_id
    WHERE c.tipo IN ('amarelo','amarelo_vermelho')
    GROUP BY j.id,t.id,j.nome,j.apelido,t.nome ORDER BY total DESC LIMIT 10
",
    )
    ->fetchAll();

$cart_vermelhos = $pdo
    ->query(
        "
    SELECT j.id AS jogador_id, t.id AS time_id, j.nome, j.apelido, t.nome AS time_nome, COUNT(*) AS total
    FROM cartoes c JOIN jogos partida ON partida.id=c.jogo_id AND partida.status='finalizado' JOIN jogadores j ON j.id=c.jogador_id JOIN times t ON t.id=c.time_id
    WHERE c.tipo IN ('vermelho','amarelo_vermelho')
    GROUP BY j.id,t.id,j.nome,j.apelido,t.nome ORDER BY total DESC LIMIT 10
",
    )
    ->fetchAll();

$ataques = $pdo
    ->query(
        "
    SELECT t.id AS time_id, t.nome, t.sigla, t.escudo, c.gols_pro, c.jogos,
           ROUND(c.gols_pro / GREATEST(c.jogos,1), 2) AS media
    FROM classificacao c JOIN times t ON t.id=c.time_id
    WHERE c.jogos > 0 ORDER BY c.gols_pro DESC, media DESC
",
    )
    ->fetchAll();

$defesas = $pdo
    ->query(
        "
    SELECT t.id AS time_id, t.nome, t.sigla, t.escudo, c.gols_contra, c.jogos,
           ROUND(c.gols_contra / GREATEST(c.jogos,1), 2) AS media
    FROM classificacao c JOIN times t ON t.id=c.time_id
    WHERE c.jogos > 0 ORDER BY c.gols_contra ASC, media ASC
",
    )
    ->fetchAll();

$totais = $pdo
    ->query(
        "
    SELECT
        COALESCE((SELECT SUM(gols_casa+gols_fora) FROM jogos WHERE status='finalizado'),0) AS total_gols,
        COALESCE((SELECT SUM(a.quantidade) FROM assistencias a JOIN jogos j ON j.id=a.jogo_id WHERE j.status='finalizado'),0) AS total_assist,
        (SELECT COUNT(*) FROM cartoes c JOIN jogos j ON j.id=c.jogo_id WHERE j.status='finalizado' AND c.tipo IN ('amarelo','amarelo_vermelho')) AS tot_amarelos,
        (SELECT COUNT(*) FROM cartoes c JOIN jogos j ON j.id=c.jogo_id WHERE j.status='finalizado' AND c.tipo IN ('vermelho','amarelo_vermelho')) AS tot_vermelhos,
        (SELECT COUNT(*) FROM jogos WHERE status='finalizado') AS jogos_realizados
",
    )
    ->fetch();

require_once "includes/header.php";
?>
<section class="page-hero page-hero-pro">
    <div class="container">
        <div class="breadcrumb-pc"><a href="index.php">Início</a><span class="sep">/</span><span>Estatísticas</span></div>
        <h1 class="sports-page-title">Estatísticas</h1>
        <p>Veja quem fez mais gols, quem deu passes para gol e os cartões recebidos pelos jogadores.</p>
    </div>
</section>
<div class="container section-spacing page-shell-pro statistics-page-shell">
    
    <nav class="stats-section-links" aria-label="Seções das estatísticas">
        <a href="#artilheiros"><span class="stats-section-link-icon" aria-hidden="true"><i class="bi bi-dribbble"></i></span><span class="stats-section-link-copy"><strong>Gols por jogador</strong><small>Ranking de artilheiros</small></span><i class="bi bi-arrow-right stats-section-link-arrow" aria-hidden="true"></i></a>
        <a href="#assistencias"><span class="stats-section-link-icon" aria-hidden="true"><i class="bi bi-people"></i></span><span class="stats-section-link-copy"><strong>Assistências</strong><small>Quem mais deu passes</small></span><i class="bi bi-arrow-right stats-section-link-arrow" aria-hidden="true"></i></a>
        <a href="#cartoes"><span class="stats-section-link-icon cards" aria-hidden="true"><i class="bi bi-card-list"></i></span><span class="stats-section-link-copy"><strong>Cartões</strong><small>Amarelos e vermelhos</small></span><i class="bi bi-arrow-right stats-section-link-arrow" aria-hidden="true"></i></a>
    </nav>
    <div class="row g-4">
        <!-- ARTILHEIROS -->
        <div class="col-lg-6" id="artilheiros">
            <div class="section-header statistics-artwork-header"><h2 class="section-title"><span class="statistics-artwork-icon"><img class="statistics-artwork-goal" src="<?= h(url(
                'img/estatisticas/gols.png?v=' .
                    filemtime(__DIR__ . '/img/estatisticas/gols.png'),
            )) ?>" alt=""></span><span>Gols</span></h2></div>
            <div class="card"><div class="card-body">
                <?php if ($artilheiros): ?>
                    <?php foreach ($artilheiros as $idx => $art):
                        $rank = ["gold", "silver", "bronze"][$idx] ?? ""; ?>
                    <div class="artilheiro-item">
                        <div class="art-rank <?= $rank ?>"><?= $idx + 1 ?></div>
                        <div class="art-info" style="flex:1;">
                            <div class="art-nome"><a class="statistics-entity-link" href="<?= url('jogador.php?id=' . (int) $art['jogador_id']) ?>"><?= h(
                                $art["apelido"] ?: $art["nome"],
                            ) ?></a></div>
                            <div class="art-time"><a class="statistics-team-link" href="<?= url('time.php?id=' . (int) $art['time_id']) ?>"><?= h(
                                $art["time_nome"],
                            ) ?></a></div>
                        </div>
                        <div>
                            <div class="art-gols"><?= $art[
                                "total_gols"
                            ] ?></div>
                            <div class="art-label">gols</div>
                            <?php if (
                                $art["gols_penalti"] > 0
                            ): ?><div class="art-label" style="color:var(--cinza);">(<?= $art[
    "gols_penalti"
] ?> pen.)</div><?php endif; ?>
                        </div>
                    </div>
                    <?php
                    endforeach; ?>
                <?php else: ?><p class="text-muted text-center py-3">Nenhum gol registrado.</p><?php endif; ?>
            </div></div>
        </div>

        <!-- ASSISTÊNCIAS -->
        <div class="col-lg-6" id="assistencias">
            <div class="section-header statistics-artwork-header"><h2 class="section-title"><span class="statistics-artwork-icon"><img class="statistics-artwork-assists" src="<?= h(url(
                'img/estatisticas/assistencias.png?v=' .
                    filemtime(__DIR__ . '/img/estatisticas/assistencias.png'),
            )) ?>" alt=""></span><span>Assistências</span></h2></div>
            <div class="card"><div class="card-body">
                <?php if ($assistencias): ?>
                    <?php foreach ($assistencias as $idx => $ast):
                        $rank = ["gold", "silver", "bronze"][$idx] ?? ""; ?>
                    <div class="artilheiro-item">
                        <div class="art-rank <?= $rank ?>"><?= $idx + 1 ?></div>
                        <div class="art-info" style="flex:1;">
                            <div class="art-nome"><a class="statistics-entity-link" href="<?= url('jogador.php?id=' . (int) $ast['jogador_id']) ?>"><?= h(
                                $ast["apelido"] ?: $ast["nome"],
                            ) ?></a></div>
                            <div class="art-time"><a class="statistics-team-link" href="<?= url('time.php?id=' . (int) $ast['time_id']) ?>"><?= h(
                                $ast["time_nome"],
                            ) ?></a></div>
                        </div>
                        <div><div class="art-gols assist-value"><?= $ast[
                            "total_assist"
                        ] ?></div><div class="art-label">assistências</div></div>
                    </div>
                    <?php
                    endforeach; ?>
                <?php else: ?><p class="text-muted text-center py-3">Nenhuma assistência registrada.</p><?php endif; ?>
            </div></div>
        </div>

        <!-- CARTÕES AMARELOS -->
        <div class="col-lg-6" id="cartoes">
            <div class="section-header"><h2 class="section-title statistics-card-heading"><span class="statistics-inline-card yellow" aria-hidden="true"></span><span>Cartões Amarelos</span></h2></div>
            <div class="card"><div class="card-body">
                <?php if ($cart_amarelos): ?>
                    <?php foreach ($cart_amarelos as $idx => $c): ?>
                    <div class="artilheiro-item">
                        <div class="art-rank"><?= $idx + 1 ?></div>
                        <div class="art-info" style="flex:1;">
                            <div class="art-nome"><a class="statistics-entity-link" href="<?= url('jogador.php?id=' . (int) $c['jogador_id']) ?>"><?= h(
                                $c["apelido"] ?: $c["nome"],
                            ) ?></a></div>
                            <div class="art-time"><a class="statistics-team-link" href="<?= url('time.php?id=' . (int) $c['time_id']) ?>"><?= h(
                                $c["time_nome"],
                            ) ?></a></div>
                        </div>
                        <div><div class="art-gols yellow-value"><?= $c[
                            "total"
                        ] ?></div><div class="art-label">cartões</div></div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?><p class="text-muted text-center py-3">Nenhum cartão amarelo registrado.</p><?php endif; ?>
            </div></div>
        </div>

        <!-- CARTÕES VERMELHOS -->
        <div class="col-lg-6">
            <div class="section-header"><h2 class="section-title statistics-card-heading"><span class="statistics-inline-card red" aria-hidden="true"></span><span>Cartões Vermelhos</span></h2></div>
            <div class="card"><div class="card-body">
                <?php if ($cart_vermelhos): ?>
                    <?php foreach ($cart_vermelhos as $idx => $c): ?>
                    <div class="artilheiro-item">
                        <div class="art-rank red-rank"><?= $idx + 1 ?></div>
                        <div class="art-info" style="flex:1;">
                            <div class="art-nome"><a class="statistics-entity-link" href="<?= url('jogador.php?id=' . (int) $c['jogador_id']) ?>"><?= h(
                                $c["apelido"] ?: $c["nome"],
                            ) ?></a></div>
                            <div class="art-time"><a class="statistics-team-link" href="<?= url('time.php?id=' . (int) $c['time_id']) ?>"><?= h(
                                $c["time_nome"],
                            ) ?></a></div>
                        </div>
                        <div><div class="art-gols red-value"><?= $c[
                            "total"
                        ] ?></div><div class="art-label">cartões</div></div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?><p class="text-muted text-center py-3">Nenhum cartão vermelho registrado.</p><?php endif; ?>
            </div></div>
        </div>

        <!-- MELHOR ATAQUE -->
        <div class="col-lg-6">
            <div class="section-header statistics-performance-header"><h2 class="section-title">Times que mais fizeram gols</h2></div>
            <div class="card"><div class="card-body">
                <div class="team-performance-head"><span>Equipe</span><span title="Gols marcados">Gols</span><span>Média por jogo</span></div>
                <?php if ($ataques): ?>
                    <?php foreach ($ataques as $t): ?>
                    <div class="team-performance-row">
                        <a class="team-performance-name statistics-team-link" href="<?= url('time.php?id=' . (int) $t['time_id']) ?>"><?= escudoTime(
                            $t["escudo"] ?? null,
                            $t["sigla"],
                        ) ?><span><?= h($t["sigla"]) ?></span></a>
                        <div class="team-performance-total"><strong><?= $t[
                            "gols_pro"
                        ] ?></strong></div>
                        <div class="team-performance-average"><strong><?= $t[
                            "media"
                        ] ?></strong></div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?><p class="text-muted text-center py-3">Sem dados.</p><?php endif; ?>
            </div></div>
        </div>

        <!-- MELHOR DEFESA -->
        <div class="col-lg-6">
            <div class="section-header statistics-performance-header"><h2 class="section-title">Times que menos sofreram gols</h2></div>
            <div class="card"><div class="card-body">
                <div class="team-performance-head"><span>Equipe</span><span title="Gols sofridos">Gols</span><span>Média por jogo</span></div>
                <?php if ($defesas): ?>
                    <?php foreach ($defesas as $t): ?>
                    <div class="team-performance-row">
                        <a class="team-performance-name statistics-team-link" href="<?= url('time.php?id=' . (int) $t['time_id']) ?>"><?= escudoTime(
                            $t["escudo"] ?? null,
                            $t["sigla"],
                        ) ?><span><?= h($t["sigla"]) ?></span></a>
                        <div class="team-performance-total"><strong><?= $t[
                            "gols_contra"
                        ] ?></strong></div>
                        <div class="team-performance-average"><strong><?= $t[
                            "media"
                        ] ?></strong></div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?><p class="text-muted text-center py-3">Sem dados.</p><?php endif; ?>
            </div></div>
        </div>
    </div>

</div>
<?php require_once "includes/footer.php"; ?>
