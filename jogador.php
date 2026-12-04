<?php
/**
 * PRINCES CUP NEWS — jogador.php
 * Perfil do atleta: números, posição no ranking, jogos com participação e companheiros de time.
 */
require_once "includes/db.php";
require_once "includes/functions.php";
require_once "includes/auth.php";
requirePortalAccess("jogador.php?id=" . (int) ($_GET["id"] ?? 0));
$pdo = getDB();
$id = (int) ($_GET["id"] ?? 0);
$st = $pdo->prepare("SELECT j.*,t.nome time_nome,t.sigla,t.escudo,t.cor_primaria,t.cor_secundaria,
    COALESCE((SELECT SUM(gols) FROM artilheiros a JOIN jogos p ON p.id=a.jogo_id WHERE p.status='finalizado' AND a.tipo<>'contra' AND a.jogador_id=j.id),0) gols,
    COALESCE((SELECT SUM(quantidade) FROM assistencias a JOIN jogos p ON p.id=a.jogo_id WHERE p.status='finalizado' AND a.jogador_id=j.id),0) assistencias,
    (SELECT COUNT(*) FROM cartoes c JOIN jogos p ON p.id=c.jogo_id WHERE p.status='finalizado' AND c.jogador_id=j.id AND c.tipo IN('amarelo','amarelo_vermelho')) amarelos,
    (SELECT COUNT(*) FROM cartoes c JOIN jogos p ON p.id=c.jogo_id WHERE p.status='finalizado' AND c.jogador_id=j.id AND c.tipo IN('vermelho','amarelo_vermelho')) vermelhos
    FROM jogadores j JOIN times t ON t.id=j.time_id WHERE j.id=?");
$st->execute([$id]);
$j = $st->fetch();
if (!$j) {
    header("Location: equipes.php");
    exit();
}
$nomeExibido = $j["apelido"] ?: $j["nome"];
$pageTitulo = $nomeExibido;
$pageDescricao = "Ficha, gols, assistências e cartões de " . $nomeExibido . " na Princes Cup.";
$pageClasse = "player-page";

// Posição no ranking de artilharia e de assistências (só se tiver pelo menos 1)
$rankGols = null; $rankAssist = null;
if ($j['gols'] > 0) {
    $st = $pdo->prepare("SELECT COUNT(*)+1 FROM (SELECT a.jogador_id, SUM(a.gols) total FROM artilheiros a JOIN jogos p ON p.id=a.jogo_id WHERE p.status='finalizado' AND a.tipo<>'contra' GROUP BY a.jogador_id) r WHERE r.total > ?");
    $st->execute([$j['gols']]); $rankGols = (int) $st->fetchColumn();
}
if ($j['assistencias'] > 0) {
    $st = $pdo->prepare("SELECT COUNT(*)+1 FROM (SELECT a.jogador_id, SUM(a.quantidade) total FROM assistencias a JOIN jogos p ON p.id=a.jogo_id WHERE p.status='finalizado' GROUP BY a.jogador_id) r WHERE r.total > ?");
    $st->execute([$j['assistencias']]); $rankAssist = (int) $st->fetchColumn();
}

// Jogos em que o atleta participou de algum lance
$porJogo = [];
foreach ([
    "SELECT jogo_id, SUM(gols) n, 'gols' k FROM artilheiros WHERE jogador_id=? AND tipo<>'contra' GROUP BY jogo_id",
    "SELECT jogo_id, SUM(gols) n, 'contra' k FROM artilheiros WHERE jogador_id=? AND tipo='contra' GROUP BY jogo_id",
    "SELECT jogo_id, SUM(quantidade) n, 'assist' k FROM assistencias WHERE jogador_id=? GROUP BY jogo_id",
    "SELECT jogo_id, COUNT(*) n, CASE WHEN tipo='amarelo' THEN 'amarelo' ELSE 'vermelho' END k FROM cartoes WHERE jogador_id=? AND jogo_id IS NOT NULL GROUP BY jogo_id, k",
] as $sql) {
    $st = $pdo->prepare($sql); $st->execute([$id]);
    foreach ($st->fetchAll() as $r) $porJogo[(int) $r['jogo_id']][$r['k']] = ($porJogo[(int) $r['jogo_id']][$r['k']] ?? 0) + (int) $r['n'];
}
$jogos = [];
if ($porJogo) {
    $marcadores = implode(',', array_fill(0, count($porJogo), '?'));
    $st = $pdo->prepare("SELECT g.*, tc.nome casa, tc.sigla sc, tc.escudo ec, tf.nome fora, tf.sigla sf, tf.escudo ef FROM jogos g JOIN times tc ON tc.id=g.time_casa_id JOIN times tf ON tf.id=g.time_fora_id WHERE g.id IN ($marcadores) AND g.status IN ('finalizado','em_andamento') ORDER BY g.data_hora DESC");
    $st->execute(array_keys($porJogo));
    $jogos = $st->fetchAll();
}

$st = $pdo->prepare("SELECT id,nome,apelido,numero,posicao,foto FROM jogadores WHERE time_id=? AND ativo=1 AND id<>? ORDER BY FIELD(posicao,'Goleiro','Zagueiro','Lateral','Volante','Meia','Atacante'), numero LIMIT 8");
$st->execute([$j['time_id'], $id]);
$companheiros = $st->fetchAll();

$idade = null;
if ($j['nascimento']) {
    try { $idade = (new DateTime($j['nascimento']))->diff(new DateTime('today'))->y; } catch (Exception $e) { $idade = null; }
}
$cor = preg_match('/^#[0-9a-f]{6}$/i', (string) $j['cor_primaria']) ? $j['cor_primaria'] : '#d6b548';
$cor2 = preg_match('/^#[0-9a-f]{6}$/i', (string) $j['cor_secundaria']) ? $j['cor_secundaria'] : '#ffffff';
$participacoes = (int) $j['gols'] + (int) $j['assistencias'];
require "includes/header.php";
?>
<section class="pl-hero" style="--team: <?= h($cor) ?>; --team2: <?= h($cor2) ?>;">
    <span class="pl-hero-num" aria-hidden="true"><?= $j['numero'] !== null ? (int) $j['numero'] : '' ?></span>
    <div class="container">
        <nav class="breadcrumb-pc ct-crumbs" aria-label="Você está em"><a href="index.php">Início</a><span class="sep">/</span><a href="time.php?id=<?= (int) $j['time_id'] ?>"><?= h($j['time_nome']) ?></a><span class="sep">/</span><span><?= h($nomeExibido) ?></span></nav>
        <div class="pl-hero-main">
            <div class="pl-photo"><?= fotoJogador($j["foto"], $j["nome"]) ?><?php if ($j['numero'] !== null): ?><span class="pl-shirt"><?= (int) $j['numero'] ?></span><?php endif; ?></div>
            <div class="pl-id">
                <a class="pl-team" href="time.php?id=<?= (int) $j['time_id'] ?>"><?= escudoTime($j['escudo'], $j['sigla']) ?><?= h($j["time_nome"]) ?></a>
                <h1><?= h($nomeExibido) ?></h1>
                <p>
                    <span class="pl-pos"><?= h($j["posicao"]) ?></span>
                    <?php if ($idade): ?><span><?= $idade ?> anos</span><?php endif; ?>
                    <?php if ($j['naturalidade']): ?><span><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= h($j['naturalidade']) ?></span><?php endif; ?>
                    <?php if (!$j["ativo"]): ?><span class="pl-inativo">Fora do elenco atual</span><?php endif; ?>
                </p>
            </div>
        </div>
    </div>
</section>

<section class="pl-body">
    <div class="container">
        <div class="pl-stats">
            <div class="pl-stat is-main"><i class="bi pc-ico-bola" aria-hidden="true"></i><strong><?= (int) $j['gols'] ?></strong><span>Gols</span><?php if ($rankGols): ?><em><?= $rankGols ?>º na artilharia</em><?php endif; ?></div>
            <div class="pl-stat"><i class="bi bi-arrow-return-right" aria-hidden="true"></i><strong><?= (int) $j['assistencias'] ?></strong><span>Assistências</span><?php if ($rankAssist): ?><em><?= $rankAssist ?>º em passes</em><?php endif; ?></div>
            <div class="pl-stat"><i class="bi bi-lightning-charge" aria-hidden="true"></i><strong><?= $participacoes ?></strong><span>Participações em gol</span></div>
            <div class="pl-stat pl-cards"><span class="pl-card-pair"><b class="y"><?= (int) $j['amarelos'] ?></b><b class="r"><?= (int) $j['vermelhos'] ?></b></span><span>Cartões amarelo · vermelho</span></div>
        </div>

        <div class="pl-columns">
            <section class="ct-panel" aria-labelledby="pl-jogos">
                <header><h2 id="pl-jogos"><i class="bi bi-calendar-check" aria-hidden="true"></i> Jogos com participação</h2><span><?= count($jogos) ?></span></header>
                <?php if (!$jogos): ?>
                    <p class="ct-empty">Ainda sem gols, assistências ou cartões registrados nesta temporada.</p>
                <?php else: ?>
                <ul class="pl-games">
                    <?php foreach ($jogos as $g): $e = $porJogo[(int) $g['id']]; ?>
                    <li><a href="jogo.php?id=<?= (int) $g['id'] ?>">
                        <span class="ct-g-date"><strong><?= date('d/m', strtotime($g['data_hora'])) ?></strong><small>Rod. <?= (int) $g['rodada'] ?></small></span>
                        <span class="pl-g-match">
                            <span><?= escudoTime($g['ec'], $g['sc']) ?><b><?= h($g['sc'] ?: $g['casa']) ?></b></span>
                            <strong><?= (int) $g['gols_casa'] ?> × <?= (int) $g['gols_fora'] ?></strong>
                            <span><b><?= h($g['sf'] ?: $g['fora']) ?></b><?= escudoTime($g['ef'], $g['sf']) ?></span>
                        </span>
                        <span class="pl-g-events">
                            <?php if (!empty($e['gols'])): ?><span class="ev-gol" title="Gols"><i class="bi pc-ico-bola" aria-hidden="true"></i><?= $e['gols'] > 1 ? ' ' . $e['gols'] : '' ?></span><?php endif; ?>
                            <?php if (!empty($e['assist'])): ?><span class="ev-assist" title="Assistências"><i class="bi bi-arrow-return-right" aria-hidden="true"></i><?= $e['assist'] > 1 ? ' ' . $e['assist'] : '' ?></span><?php endif; ?>
                            <?php if (!empty($e['contra'])): ?><span class="ev-contra" title="Gol contra">GC</span><?php endif; ?>
                            <?php if (!empty($e['amarelo'])): ?><span class="ev-card y" title="Cartão amarelo"></span><?php endif; ?>
                            <?php if (!empty($e['vermelho'])): ?><span class="ev-card r" title="Cartão vermelho"></span><?php endif; ?>
                        </span>
                    </a></li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </section>

            <div class="ct-side">
                <section class="ct-panel" aria-labelledby="pl-ficha">
                    <header><h2 id="pl-ficha"><i class="bi bi-person-vcard" aria-hidden="true"></i> Ficha</h2></header>
                    <dl class="pl-facts">
                        <div><dt>Nome completo</dt><dd><?= h($j['nome']) ?></dd></div>
                        <div><dt>Camisa</dt><dd><?= $j['numero'] !== null ? (int) $j['numero'] : 'Não informada' ?></dd></div>
                        <div><dt>Posição</dt><dd><?= h($j['posicao']) ?></dd></div>
                        <div><dt>Nascimento</dt><dd><?= $j['nascimento'] ? dataFormatada($j['nascimento']) . ($idade ? " · $idade anos" : '') : 'Não informado' ?></dd></div>
                        <div><dt>Naturalidade</dt><dd><?= h($j['naturalidade'] ?: 'Não informada') ?></dd></div>
                    </dl>
                </section>
                <?php if ($companheiros): ?>
                <section class="ct-panel" aria-labelledby="pl-time">
                    <header><h2 id="pl-time"><i class="bi bi-people" aria-hidden="true"></i> Companheiros</h2><a href="time.php?id=<?= (int) $j['time_id'] ?>" class="pl-see">Ver elenco</a></header>
                    <ul class="pl-mates">
                        <?php foreach ($companheiros as $c): ?>
                        <li><a href="jogador.php?id=<?= (int) $c['id'] ?>">
                            <span class="ct-photo"><?= fotoJogador($c['foto'], $c['nome']) ?></span>
                            <span><strong><?= h($c['apelido'] ?: $c['nome']) ?></strong><small><?= $c['numero'] !== null ? '#' . (int) $c['numero'] . ' · ' : '' ?><?= h($c['posicao']) ?></small></span>
                        </a></li>
                        <?php endforeach; ?>
                    </ul>
                </section>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php require "includes/footer.php"; ?>
