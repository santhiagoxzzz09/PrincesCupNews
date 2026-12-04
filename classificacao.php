<?php
$pageTitulo = "Classificação";
$pageDescricao = "Tabela de classificação da Princes Cup: pontos, vitórias, saldo de gols e aproveitamento de cada equipe.";
require_once "includes/db.php";
require_once "includes/functions.php";
require_once "includes/auth.php";
requirePortalAccess("classificacao.php");

$pdo = getDB();
$classificacao = $pdo
    ->query(
        "SELECT c.*, t.nome, t.sigla, t.escudo, t.cor_primaria FROM classificacao c JOIN times t ON t.id=c.time_id ORDER BY c.pontos DESC, c.saldo_gols DESC, c.gols_pro DESC, c.time_id ASC",
    )
    ->fetchAll();

$ultimosResultados = [];
$partidasFinalizadas = $pdo->query(
    "SELECT time_casa_id, time_fora_id, gols_casa, gols_fora FROM jogos WHERE status='finalizado' ORDER BY data_hora DESC, id DESC",
)->fetchAll();
foreach ($partidasFinalizadas as $partida) {
    $casa = (int) $partida["time_casa_id"];
    $fora = (int) $partida["time_fora_id"];
    $golsCasa = (int) $partida["gols_casa"];
    $golsFora = (int) $partida["gols_fora"];
    foreach (
        [
            $casa => $golsCasa > $golsFora ? "V" : ($golsCasa === $golsFora ? "E" : "D"),
            $fora => $golsFora > $golsCasa ? "V" : ($golsCasa === $golsFora ? "E" : "D"),
        ]
        as $timeId => $resultado
    ) {
        if (count($ultimosResultados[$timeId] ?? []) < 3) {
            $ultimosResultados[$timeId][] = $resultado;
        }
    }
}
foreach ($ultimosResultados as &$resultados) {
    $resultados = array_reverse($resultados);
}
unset($resultados);

$cartoesTime = [];
$cartoes = $pdo->query(
    "SELECT time_id,
        SUM(CASE WHEN tipo='amarelo' THEN 1 WHEN tipo='amarelo_vermelho' THEN 2 ELSE 0 END) AS amarelos,
        SUM(CASE WHEN tipo IN ('vermelho','amarelo_vermelho') THEN 1 ELSE 0 END) AS vermelhos
     FROM cartoes GROUP BY time_id",
)->fetchAll();
foreach ($cartoes as $cartao) {
    $cartoesTime[(int) $cartao["time_id"]] = [
        "amarelos" => (int) $cartao["amarelos"],
        "vermelhos" => (int) $cartao["vermelhos"],
    ];
}

$proximoAdversario = [];
$proximosJogos = $pdo->query(
    "SELECT j.time_casa_id, j.time_fora_id, j.data_hora,
        tc.escudo AS escudo_casa, tc.sigla AS sigla_casa,
        tf.escudo AS escudo_fora, tf.sigla AS sigla_fora,
        tc.nome AS nome_casa, tf.nome AS nome_fora
     FROM jogos j
     JOIN times tc ON tc.id=j.time_casa_id
     JOIN times tf ON tf.id=j.time_fora_id
     WHERE j.status='agendado'
     ORDER BY (j.data_hora >= NOW()) DESC,
        CASE WHEN j.data_hora >= NOW() THEN j.data_hora END ASC,
        j.data_hora DESC, j.id ASC",
)->fetchAll();
foreach ($proximosJogos as $jogo) {
    $casa = (int) $jogo["time_casa_id"];
    $fora = (int) $jogo["time_fora_id"];
    if (!isset($proximoAdversario[$casa])) {
        $proximoAdversario[$casa] = [
            "id" => $fora,
            "nome" => $jogo["nome_fora"],
            "escudo" => $jogo["escudo_fora"],
            "sigla" => $jogo["sigla_fora"],
        ];
    }
    if (!isset($proximoAdversario[$fora])) {
        $proximoAdversario[$fora] = [
            "id" => $casa,
            "nome" => $jogo["nome_casa"],
            "escudo" => $jogo["escudo_casa"],
            "sigla" => $jogo["sigla_casa"],
        ];
    }
}

$movimentacao = [];
$ultimaRodadaConcluida = $pdo->query(
    "SELECT MAX(rodada) FROM jogos WHERE status='finalizado'",
)->fetchColumn();
if ($ultimaRodadaConcluida !== false && $ultimaRodadaConcluida !== null) {
    $stmt = $pdo->prepare(
        "SELECT time_id, SUM(pontos) AS pontos, SUM(gols_pro) AS gols_pro, SUM(gols_contra) AS gols_contra
         FROM (
            SELECT time_casa_id AS time_id,
                CASE WHEN gols_casa>gols_fora THEN 3 WHEN gols_casa=gols_fora THEN 1 ELSE 0 END AS pontos,
                gols_casa AS gols_pro, gols_fora AS gols_contra
            FROM jogos WHERE status='finalizado' AND rodada<?
            UNION ALL
            SELECT time_fora_id AS time_id,
                CASE WHEN gols_fora>gols_casa THEN 3 WHEN gols_fora=gols_casa THEN 1 ELSE 0 END AS pontos,
                gols_fora AS gols_pro, gols_casa AS gols_contra
            FROM jogos WHERE status='finalizado' AND rodada<?
         ) resultados
         GROUP BY time_id",
    );
    $stmt->execute([(int) $ultimaRodadaConcluida, (int) $ultimaRodadaConcluida]);
    $classificacaoAnterior = [];
    foreach ($classificacao as $equipe) {
        $classificacaoAnterior[] = [
            "time_id" => (int) $equipe["time_id"],
            "pontos" => 0,
            "gols_pro" => 0,
            "gols_contra" => 0,
        ];
    }
    $posicoesPorTime = [];
    foreach ($classificacaoAnterior as $indice => $equipe) {
        $posicoesPorTime[$equipe["time_id"]] = $indice;
    }
    foreach ($stmt->fetchAll() as $anterior) {
        $timeId = (int) $anterior["time_id"];
        if (isset($posicoesPorTime[$timeId])) {
            $indice = $posicoesPorTime[$timeId];
            $classificacaoAnterior[$indice]["pontos"] = (int) $anterior["pontos"];
            $classificacaoAnterior[$indice]["gols_pro"] = (int) $anterior["gols_pro"];
            $classificacaoAnterior[$indice]["gols_contra"] = (int) $anterior["gols_contra"];
        }
    }
    usort($classificacaoAnterior, static function (array $a, array $b): int {
        return ($b["pontos"] <=> $a["pontos"])
            ?: (($b["gols_pro"] - $b["gols_contra"]) <=> ($a["gols_pro"] - $a["gols_contra"]))
            ?: ($b["gols_pro"] <=> $a["gols_pro"])
            ?: ($a["time_id"] <=> $b["time_id"]);
    });
    foreach ($classificacaoAnterior as $indice => $equipe) {
        $movimentacao[$equipe["time_id"]] = $indice + 1;
    }
}

require_once "includes/header.php";
?>
<section class="page-hero page-hero-pro">
    <div class="container">
        <div class="breadcrumb-pc"><a href="index.php">Início</a><span class="sep">/</span><span>Classificação</span></div>
        <span class="page-kicker">Temporada 2026</span>
        <h1>Classificação</h1>
        <p>Desempenho atualizado das equipes. Clique no nome de um time para conhecer suas características, elenco e jogos.</p>
    </div>
</section>

<div class="container section-spacing page-shell-pro">
    <p class="plain-help"><strong>Classificação do campeonato.</strong> Vitória vale 3 pontos, empate vale 1 e derrota vale 0. Clique no time para ver o elenco e os jogos.</p>
    <div class="standings-table-pro d-none d-md-block">
        <div class="table-responsive">
            <table class="table mb-0">
                <th scope="col"ead><tr>
                    <th scope="col" class="position-col" title="Posição">#</th><th scope="col" title="Variação desde a rodada anterior">Δ</th><th scope="col">Classificação</th>
                    <th scope="col" class="text-center points-col" title="Pontos">PTS</th>
                    <th scope="col" class="text-center" title="Jogos">J</th><th scope="col" class="text-center" title="Vitórias">V</th><th scope="col" class="text-center" title="Empates">E</th><th scope="col" class="text-center" title="Derrotas">D</th>
                    <th scope="col" class="text-center" title="Gols pró">GP</th><th scope="col" class="text-center" title="Gols contra">GC</th>
                    <th scope="col" class="text-center" title="Saldo de gols">SG</th><th scope="col" class="text-center" title="Cartões amarelos">CA</th><th scope="col" class="text-center" title="Cartões vermelhos">CV</th>
                    <th scope="col" class="text-center" title="Aproveitamento">%</th><th scope="col" class="text-center" title="Últimos 3 resultados">Recentes</th><th scope="col" class="text-center" title="Próximo adversário">Próx.</th>
                </tr></thead>
                <tbody>
                <?php foreach ($classificacao as $pos => $c):
                    $num = $pos + 1;
                    $timeId = (int) $c["time_id"];
                    $mudanca = isset($movimentacao[$timeId])
                        ? $movimentacao[$timeId] - $num
                        : null;
                    $recentes = $ultimosResultados[$timeId] ?? [];
                    $adversario = $proximoAdversario[$timeId] ?? null;
                    $cartoesDaEquipe = $cartoesTime[$timeId] ?? ["amarelos" => 0, "vermelhos" => 0]; ?>
                    <tr class="<?= $num <= 3
                        ? "podium-row podium-" . $num
                        : "" ?>">
                        <td class="position-col"><span class="position-number-pro"><?= $num ?></span></td>
                        <td class="text-center"><?php if ($mudanca === null): ?><span class="rank-change rank-no-change" aria-label="Sem variação">—</span><?php elseif ($mudanca > 0): ?><span class="rank-change rank-up" title="Subiu <?= $mudanca ?> posição(ões)">+<?= $mudanca ?></span><?php elseif ($mudanca < 0): ?><span class="rank-change rank-down" title="Caiu <?= abs($mudanca) ?> posição(ões)"><?= $mudanca ?></span><?php else: ?><span class="rank-change rank-no-change" title="Manteve a posição">0</span><?php endif; ?></td>
                        <td><a class="team-cell-pro standings-team-link" href="<?= url('time.php?id=' . $timeId) ?>" aria-label="Ver informações de <?= h($c['nome']) ?>"><?= escudoTime(
                            $c["escudo"],
                            $c["sigla"],
                        ) ?><strong><?= h($c["nome"]) ?></strong></a></td>
                        <td class="text-center points-col"><strong><?= (int) $c["pontos"] ?></strong></td>
                        <td class="text-center"><?= (int) $c["jogos"] ?></td><td class="text-center"><?= (int) $c["vitorias"] ?></td><td class="text-center"><?= (int) $c["empates"] ?></td><td class="text-center"><?= (int) $c["derrotas"] ?></td>
                        <td class="text-center"><?= (int) $c["gols_pro"] ?></td><td class="text-center"><?= (int) $c["gols_contra"] ?></td>
                        <td class="text-center <?= $c["saldo_gols"] >= 0
                            ? "saldo-pos"
                            : "saldo-neg" ?>"><?= ($c["saldo_gols"] > 0
    ? "+"
    : "") . $c["saldo_gols"] ?></td>
                        <td class="text-center"><?= $cartoesDaEquipe["amarelos"] ?></td><td class="text-center"><?= $cartoesDaEquipe["vermelhos"] ?></td>
                        <td class="text-center"><span class="percentage-pro"><?= number_format($c["aproveitamento"], 0) ?>%</span></td>
                        <td><div class="form-line-pro"><?php foreach ($recentes as $resultado): ?><span class="form-dot-pro form-<?= strtolower($resultado) ?>" title="<?= ["V" => "Vitória", "E" => "Empate", "D" => "Derrota"][$resultado] ?>" aria-label="<?= ["V" => "Vitória", "E" => "Empate", "D" => "Derrota"][$resultado] ?>"><?= $resultado ?></span><?php endforeach; ?><?php if (!$recentes): ?><span class="text-muted small">—</span><?php endif; ?></div></td>
                        <td class="text-center"><?php if ($adversario): ?><a class="next-opponent" href="<?= url("time.php?id=" . $adversario["id"]) ?>" title="Próximo adversário: <?= h($adversario["nome"]) ?>" aria-label="Próximo adversário: <?= h($adversario["nome"]) ?>"><?= escudoTime($adversario["escudo"], $adversario["sigla"]) ?></a><?php else: ?><span class="text-muted" aria-label="Sem próximo jogo">—</span><?php endif; ?></td>
                    </tr>
                <?php
                endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="standings-mobile d-md-none" aria-label="Classificação dos times">
    <?php foreach ($classificacao as $pos => $c):
        $timeId = (int) $c["time_id"];
        $mudanca = isset($movimentacao[$timeId]) ? $movimentacao[$timeId] - ($pos + 1) : null;
        $adversario = $proximoAdversario[$timeId] ?? null;
        $cartoesDaEquipe = $cartoesTime[$timeId] ?? ["amarelos" => 0, "vermelhos" => 0]; ?><article class="standing-mobile-card">
        <div class="standing-mobile-heading"><a href="<?= url('time.php?id=' . $timeId) ?>"><span class="mobile-rank"><?= $pos+1 ?>º</span><?= escudoTime($c['escudo'], $c['sigla']) ?><strong><?= h($c['nome']) ?></strong></a><span class="mobile-points"><strong><?= (int) $c['pontos'] ?></strong> pontos</span></div>
        <div class="mobile-rank-movement"><?php if ($mudanca === null): ?>Sem variação registrada<?php elseif ($mudanca > 0): ?>Subiu <?= $mudanca ?> posição(ões)<?php elseif ($mudanca < 0): ?>Caiu <?= abs($mudanca) ?> posição(ões)<?php else: ?>Manteve a posição<?php endif; ?></div>
        <dl class="standing-mobile-facts"><div><dt>J</dt><dd><?= (int) $c['jogos'] ?></dd></div><div><dt>V</dt><dd><?= (int) $c['vitorias'] ?></dd></div><div><dt>E</dt><dd><?= (int) $c['empates'] ?></dd></div><div><dt>D</dt><dd><?= (int) $c['derrotas'] ?></dd></div><div><dt>Gols pró</dt><dd><?= (int) $c['gols_pro'] ?></dd></div><div><dt>Gols contra</dt><dd><?= (int) $c['gols_contra'] ?></dd></div><div><dt>Saldo</dt><dd><?= ($c['saldo_gols']>0?'+':'') . (int) $c['saldo_gols'] ?></dd></div><div><dt>Aproveitamento</dt><dd><?= number_format($c['aproveitamento'],0) ?>%</dd></div><div><dt>Amarelos</dt><dd><?= $cartoesDaEquipe['amarelos'] ?></dd></div><div><dt>Vermelhos</dt><dd><?= $cartoesDaEquipe['vermelhos'] ?></dd></div></dl>
        <div class="mobile-recent"><span>Últimos 3 jogos</span><div class="form-line-pro"><?php foreach ($ultimosResultados[$timeId] ?? [] as $resultado): ?><span class="form-dot-pro form-<?= strtolower($resultado) ?>" aria-label="<?= ['V'=>'Vitória','E'=>'Empate','D'=>'Derrota'][$resultado] ?>"><?= $resultado ?></span><?php endforeach; ?><?php if (empty($ultimosResultados[$timeId])): ?><span>Ainda não jogou</span><?php endif; ?></div></div>
        <div class="mobile-next-game"><span>Próximo adversário</span><?php if ($adversario): ?><a href="<?= url('time.php?id=' . $adversario['id']) ?>"><?= escudoTime($adversario['escudo'], $adversario['sigla']) ?><strong><?= h($adversario['nome']) ?></strong></a><?php else: ?><span>Não definido</span><?php endif; ?></div>
        <a class="mobile-team-details" href="<?= url('time.php?id=' . (int) $c['time_id']) ?>">Ver jogadores e jogos do time <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </article><?php endforeach; ?>
    </div>
    <div class="standings-form-legend" aria-label="Legenda da classificação"><span><i class="form-dot-pro form-v" aria-hidden="true">V</i> Vitória</span><span><i class="form-dot-pro form-e" aria-hidden="true">E</i> Empate</span><span><i class="form-dot-pro form-d" aria-hidden="true">D</i> Derrota</span><span>CA: cartões amarelos · CV: cartões vermelhos · Δ: variação desde a rodada anterior</span></div>
    <p class="competition-rule">Desempate: pontos, saldo de gols, gols marcados e ordem de cadastro em empate completo.</p>
    <details class="plain-explanation"><summary>Entenda as informações da tabela</summary><p><strong>GP e GC:</strong> gols pró e gols contra. <strong>SG:</strong> gols pró menos gols contra. <strong>CA e CV:</strong> cartões amarelos e vermelhos registrados para cada equipe.</p><p><strong>Aproveitamento:</strong> porcentagem dos pontos conquistados em relação ao máximo possível.</p><p><strong>Recentes:</strong> os três jogos mais recentes; V significa vitória, E empate e D derrota. <strong>Δ:</strong> mudança de posição em relação à classificação antes da rodada mais recente concluída.</p></details>
</div>
<?php require_once "includes/footer.php"; ?>
