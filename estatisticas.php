<?php
$pageTitulo = "Estatísticas";
$pageClasse = "statistics-page";
require_once "includes/db.php";
require_once "includes/functions.php";
require_once "includes/auth.php";

$pdo = getDB();

$artilheiros = $pdo
    ->query(
        "
    SELECT j.nome, j.apelido, t.nome AS time_nome, t.sigla,
           SUM(a.gols) AS total_gols, SUM(CASE WHEN a.tipo='penalti' THEN a.gols ELSE 0 END) AS gols_penalti
    FROM artilheiros a JOIN jogos partida ON partida.id=a.jogo_id AND partida.status='finalizado' AND a.tipo<>'contra' JOIN jogadores j ON j.id=a.jogador_id JOIN times t ON t.id=a.time_id
    GROUP BY a.jogador_id,j.nome,j.apelido,t.nome,t.sigla ORDER BY total_gols DESC, j.nome ASC LIMIT 10
",
    )
    ->fetchAll();

$assistencias = $pdo
    ->query(
        "
    SELECT j.nome, j.apelido, t.nome AS time_nome, t.sigla, SUM(a.quantidade) AS total_assist
    FROM assistencias a JOIN jogos partida ON partida.id=a.jogo_id AND partida.status='finalizado' JOIN jogadores j ON j.id=a.jogador_id JOIN times t ON t.id=a.time_id
    GROUP BY a.jogador_id,j.nome,j.apelido,t.nome,t.sigla ORDER BY total_assist DESC, j.nome ASC LIMIT 10
",
    )
    ->fetchAll();

$cart_amarelos = $pdo
    ->query(
        "
    SELECT j.nome, j.apelido, t.nome AS time_nome, COUNT(*) AS total
    FROM cartoes c JOIN jogos partida ON partida.id=c.jogo_id AND partida.status='finalizado' JOIN jogadores j ON j.id=c.jogador_id JOIN times t ON t.id=c.time_id
    WHERE c.tipo IN ('amarelo','amarelo_vermelho')
    GROUP BY c.jogador_id,j.nome,j.apelido,t.nome,t.sigla ORDER BY total DESC LIMIT 10
",
    )
    ->fetchAll();

$cart_vermelhos = $pdo
    ->query(
        "
    SELECT j.nome, j.apelido, t.nome AS time_nome, COUNT(*) AS total
    FROM cartoes c JOIN jogos partida ON partida.id=c.jogo_id AND partida.status='finalizado' JOIN jogadores j ON j.id=c.jogador_id JOIN times t ON t.id=c.time_id
    WHERE c.tipo IN ('vermelho','amarelo_vermelho')
    GROUP BY c.jogador_id,j.nome,j.apelido,t.nome,t.sigla ORDER BY total DESC LIMIT 10
",
    )
    ->fetchAll();

$ataques = $pdo
    ->query(
        "
    SELECT t.nome, t.sigla, t.escudo, c.gols_pro, c.jogos,
           ROUND(c.gols_pro / GREATEST(c.jogos,1), 2) AS media
    FROM classificacao c JOIN times t ON t.id=c.time_id
    WHERE c.jogos > 0 ORDER BY c.gols_pro DESC, media DESC
",
    )
    ->fetchAll();

$defesas = $pdo
    ->query(
        "
    SELECT t.nome, t.sigla, t.escudo, c.gols_contra, c.jogos,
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
        <h1>Estatísticas</h1>
        <p>Artilheiros, assistências, cartões e desempenho dos times</p>
    </div>
</section>
<div class="container section-spacing page-shell-pro statistics-page-shell">
    <!-- TOTAIS -->
    <div class="row g-3 mb-5 stats-kpi-grid">
        <div class="col-6 col-md-3"><div class="card stats-kpi-card text-center p-3 h-100"><div class="stats-kpi-icon"><i class="bi bi-activity"></i></div><div class="stats-kpi-value" data-counter data-target="<?= $totais[
            "total_gols"
        ] ?>"><?= $totais[
    "total_gols"
] ?></div><div class="text-muted small">Gols Marcados</div><?php if (
    $totais["jogos_realizados"]
): ?><div class="text-muted stats-kpi-note">Média: <?= number_format(
    $totais["total_gols"] / max(1, $totais["jogos_realizados"]),
    1,
) ?>/jogo</div><?php endif; ?></div></div>
        <div class="col-6 col-md-3"><div class="card stats-kpi-card text-center p-3 h-100"><div class="stats-kpi-icon"><i class="bi bi-diagram-3"></i></div><div class="stats-kpi-value" data-counter data-target="<?= $totais[
            "total_assist"
        ] ?>"><?= $totais[
    "total_assist"
] ?></div><div class="text-muted small">Assistências</div></div></div>
        <div class="col-6 col-md-3"><div class="card stats-kpi-card text-center p-3 h-100"><div class="stats-kpi-icon card-yellow"><i class="bi bi-square-fill"></i></div><div class="stats-kpi-value" data-counter data-target="<?= $totais[
            "tot_amarelos"
        ] ?>"><?= $totais[
    "tot_amarelos"
] ?></div><div class="text-muted small">Cartões Amarelos</div></div></div>
        <div class="col-6 col-md-3"><div class="card stats-kpi-card text-center p-3 h-100"><div class="stats-kpi-icon card-red"><i class="bi bi-square-fill"></i></div><div class="stats-kpi-value" data-counter data-target="<?= $totais[
            "tot_vermelhos"
        ] ?>"><?= $totais[
    "tot_vermelhos"
] ?></div><div class="text-muted small">Cartões Vermelhos</div></div></div>
    </div>

    <div class="row g-4">
        <!-- ARTILHEIROS -->
        <div class="col-lg-6" id="artilheiros">
            <div class="section-header"><h2 class="section-title">Artilheiros</h2></div>
            <div class="card"><div class="card-body">
                <?php if ($artilheiros): ?>
                    <?php foreach ($artilheiros as $idx => $art):
                        $rank = ["gold", "silver", "bronze"][$idx] ?? ""; ?>
                    <div class="artilheiro-item">
                        <div class="art-rank <?= $rank ?>"><?= $idx + 1 ?></div>
                        <div class="art-info" style="flex:1;">
                            <div class="art-nome"><?= h(
                                $art["apelido"] ?: $art["nome"],
                            ) ?></div>
                            <div class="art-time"><?= h(
                                $art["time_nome"],
                            ) ?></div>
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
        <div class="col-lg-6">
            <div class="section-header"><h2 class="section-title">Assistências</h2></div>
            <div class="card"><div class="card-body">
                <?php if ($assistencias): ?>
                    <?php foreach ($assistencias as $idx => $ast):
                        $rank = ["gold", "silver", "bronze"][$idx] ?? ""; ?>
                    <div class="artilheiro-item">
                        <div class="art-rank <?= $rank ?>"><?= $idx + 1 ?></div>
                        <div class="art-info" style="flex:1;">
                            <div class="art-nome"><?= h(
                                $ast["apelido"] ?: $ast["nome"],
                            ) ?></div>
                            <div class="art-time"><?= h(
                                $ast["time_nome"],
                            ) ?></div>
                        </div>
                        <div><div class="art-gols assist-value"><?= $ast[
                            "total_assist"
                        ] ?></div><div class="art-label">assist.</div></div>
                    </div>
                    <?php
                    endforeach; ?>
                <?php else: ?><p class="text-muted text-center py-3">Nenhuma assistência registrada.</p><?php endif; ?>
            </div></div>
        </div>

        <!-- CARTÕES AMARELOS -->
        <div class="col-lg-6" id="cartoes">
            <div class="section-header"><h2 class="section-title"><i class="bi bi-square-fill stats-yellow-text"></i>Cartões Amarelos</h2></div>
            <div class="card"><div class="card-body">
                <?php if ($cart_amarelos): ?>
                    <?php foreach ($cart_amarelos as $idx => $c): ?>
                    <div class="artilheiro-item">
                        <div class="art-rank"><?= $idx + 1 ?></div>
                        <div class="art-info" style="flex:1;">
                            <div class="art-nome"><?= h(
                                $c["apelido"] ?: $c["nome"],
                            ) ?></div>
                            <div class="art-time"><?= h(
                                $c["time_nome"],
                            ) ?></div>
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
            <div class="section-header"><h2 class="section-title"><i class="bi bi-square-fill stats-red-text"></i>Cartões Vermelhos</h2></div>
            <div class="card"><div class="card-body">
                <?php if ($cart_vermelhos): ?>
                    <?php foreach ($cart_vermelhos as $idx => $c): ?>
                    <div class="artilheiro-item">
                        <div class="art-rank red-rank"><?= $idx + 1 ?></div>
                        <div class="art-info" style="flex:1;">
                            <div class="art-nome"><?= h(
                                $c["apelido"] ?: $c["nome"],
                            ) ?></div>
                            <div class="art-time"><?= h(
                                $c["time_nome"],
                            ) ?></div>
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
            <div class="section-header"><h2 class="section-title"><i class="bi bi-lightning-charge-fill"></i>Melhor Ataque</h2></div>
            <div class="card"><div class="card-body">
                <div class="team-performance-head"><span>Equipe</span><span title="Gols marcados">Gols</span><span>Por jogo</span></div>
                <?php if ($ataques): ?>
                    <?php foreach ($ataques as $t): ?>
                    <div class="team-performance-row">
                        <div class="team-performance-name"><?= escudoTime(
                            $t["escudo"] ?? null,
                            $t["sigla"],
                        ) ?><span><?= h($t["sigla"]) ?></span></div>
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
            <div class="section-header"><h2 class="section-title"><i class="bi bi-shield-fill-check"></i>Melhor Defesa</h2></div>
            <div class="card"><div class="card-body">
                <div class="team-performance-head"><span>Equipe</span><span title="Gols sofridos">Gols</span><span>Por jogo</span></div>
                <?php if ($defesas): ?>
                    <?php foreach ($defesas as $t): ?>
                    <div class="team-performance-row">
                        <div class="team-performance-name"><?= escudoTime(
                            $t["escudo"] ?? null,
                            $t["sigla"],
                        ) ?><span><?= h($t["sigla"]) ?></span></div>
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
