<?php
require_once "includes/db.php";
require_once "includes/functions.php";
require_once "includes/auth.php";
$pdo = getDB();
$id = (int) ($_GET["id"] ?? 0);
$st = $pdo->prepare(
    "SELECT t.*,c.posicao,c.pontos,c.vitorias,c.gols_pro,c.saldo_gols FROM times t LEFT JOIN classificacao c ON c.time_id=t.id WHERE t.id=? AND t.ativo=1",
);
$st->execute([$id]);
$time = $st->fetch();
if (!$time) {
    http_response_code(404);
    $pageTitulo = "Equipe não encontrada";
    require "includes/header.php";
    echo '<div class="container py-5"><div class="empty-state"><h1>Equipe não encontrada</h1><a href="equipes.php" class="btn btn-primary">Ver equipes</a></div></div>';
    require "includes/footer.php";
    exit();
}
$pageTitulo = $time["nome"];
$st = $pdo->prepare(
    "SELECT j.*,COALESCE((SELECT SUM(gols) FROM artilheiros a JOIN jogos p ON p.id=a.jogo_id WHERE p.status='finalizado' AND a.tipo<>'contra' AND a.jogador_id=j.id),0) gols,COALESCE((SELECT SUM(quantidade) FROM assistencias a JOIN jogos p ON p.id=a.jogo_id WHERE p.status='finalizado' AND a.jogador_id=j.id),0) assistencias FROM jogadores j WHERE j.time_id=? AND j.ativo=1 ORDER BY FIELD(j.posicao,'Goleiro','Zagueiro','Lateral','Volante','Meia','Atacante'),j.numero,j.nome",
);
$st->execute([$id]);
$jogadores = $st->fetchAll();
$st = $pdo->prepare(
    "SELECT j.*,tc.nome casa,tc.sigla casa_sigla,tf.nome fora,tf.sigla fora_sigla FROM jogos j JOIN times tc ON tc.id=j.time_casa_id JOIN times tf ON tf.id=j.time_fora_id WHERE j.time_casa_id=? OR j.time_fora_id=? ORDER BY j.data_hora DESC LIMIT 5",
);
$st->execute([$id, $id]);
$jogos = $st->fetchAll();
require "includes/header.php";
?>
<section class="club-hero" style="--team:<?= h(
    $time["cor_primaria"],
) ?>"><div class="container club-hero-inner"><div class="club-shield"><?= escudoTime(
    $time["escudo"],
    $time["sigla"],
) ?></div><div><span class="eyebrow">EQUIPE OFICIAL</span><h1><?= h(
    $time["nome"],
) ?></h1><p><?=
h($time["cidade"] ?: "") . ($time["fundacao"] ? " · Fundado em " . h((string) $time["fundacao"]) : "")
?></p></div><div class="club-position"><strong><?= (int) $time[
    "posicao"
] ?>º</strong><span>na tabela</span></div></div></section>
<section class="section-spacing"><div class="container"><?php include "includes/favorito-time.php"; ?><div class="club-kpis"><div><strong><?= (int) $time[
    "pontos"
] ?></strong><span>Pontos</span></div><div><strong><?= (int) $time[
    "vitorias"
] ?></strong><span>Vitórias</span></div><div><strong><?= (int) $time[
    "gols_pro"
] ?></strong><span>Gols pró</span></div><div><strong><?= (int) $time[
    "saldo_gols"
] ?></strong><span>Saldo</span></div></div>
<div class="d-flex justify-content-between align-items-end mt-5 mb-3"><div><span class="eyebrow">PLANTEL</span><h2 class="section-title mb-0">Elenco</h2></div><span class="text-muted"><?= count(
    $jogadores,
) ?> atletas</span></div>
<div class="players-grid"><?php foreach (
    $jogadores
    as $j
): ?><a href="jogador.php?id=<?= $j[
    "id"
] ?>" class="player-card"><div class="player-photo"><?= fotoJogador(
    $j["foto"],
    $j["nome"],
) ?><span class="player-number"><?= $j["numero"] ?:
    "—" ?></span></div><div class="player-info"><small><?= h(
    $j["posicao"],
) ?></small><h3><?= h($j["apelido"] ?: $j["nome"]) ?></h3><p><?= $j[
    "gols"
] ?> gols · <?= $j[
     "assistencias"
 ] ?> assist.</p></div></a><?php endforeach; ?></div>
<div class="mt-5"><span class="eyebrow">AGENDA</span><h2 class="section-title">Jogos da equipe</h2><div class="card overflow-hidden"><div class="table-responsive"><table class="table align-middle mb-0"><tbody><?php foreach (
    $jogos
    as $j
): ?><tr><td class="ps-4 text-muted"><?= dataFormatada(
    $j["data_hora"],
) ?></td><td class="text-end fw-700"><?= h(
    $j["casa"],
) ?></td><td class="text-center fw-900"><?= $j["status"] === "finalizado"
    ? $j["gols_casa"] . " × " . $j["gols_fora"]
    : "vs" ?></td><td class="fw-700"><?= h(
    $j["fora"],
) ?></td><td class="pe-4 text-end"><?= h(
    $j["local"] ?: "",
) ?></td><td><a class="btn btn-sm btn-outline-primary" href="jogo.php?id=<?= (int) $j['id'] ?>">Ver partida</a></td></tr><?php endforeach; ?></tbody></table></div></div></div>
</div></section><?php require "includes/footer.php"; ?>
