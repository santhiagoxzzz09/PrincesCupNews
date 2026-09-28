<?php
require_once "includes/db.php";
require_once "includes/functions.php";
require_once "includes/auth.php";
$pdo = getDB();
$id = (int) ($_GET["id"] ?? 0);
$st = $pdo->prepare(
    "SELECT j.*,t.nome time_nome,t.sigla,t.escudo,t.cor_primaria,COALESCE((SELECT SUM(gols) FROM artilheiros a JOIN jogos p ON p.id=a.jogo_id WHERE p.status='finalizado' AND a.tipo<>'contra' AND a.jogador_id=j.id),0) gols,COALESCE((SELECT SUM(quantidade) FROM assistencias a JOIN jogos p ON p.id=a.jogo_id WHERE p.status='finalizado' AND a.jogador_id=j.id),0) assistencias,(SELECT COUNT(*) FROM cartoes c JOIN jogos p ON p.id=c.jogo_id WHERE p.status='finalizado' AND c.jogador_id=j.id AND c.tipo IN('amarelo','amarelo_vermelho')) amarelos,(SELECT COUNT(*) FROM cartoes c JOIN jogos p ON p.id=c.jogo_id WHERE p.status='finalizado' AND c.jogador_id=j.id AND c.tipo IN('vermelho','amarelo_vermelho')) vermelhos FROM jogadores j JOIN times t ON t.id=j.time_id WHERE j.id=? AND j.ativo=1",
);
$st->execute([$id]);
$j = $st->fetch();
if (!$j) {
    header("Location: equipes.php");
    exit();
}
$pageTitulo = $j["apelido"] ?: $j["nome"];
require "includes/header.php";
?>
<section class="player-profile-hero" style="--team:<?= h(
    $j["cor_primaria"],
) ?>"><div class="container player-profile-inner"><div class="profile-photo"><?= fotoJogador(
    $j["foto"],
    $j["nome"],
) ?></div><div><a href="time.php?id=<?= $j[
    "time_id"
] ?>" class="eyebrow text-white"><?= h($j["time_nome"]) ?></a><h1><?= h(
    $j["apelido"] ?: $j["nome"],
) ?></h1><p>#<?= $j["numero"] ?: "—" ?> · <?= h(
     $j["posicao"],
 ) ?></p></div></div></section>
<section class="section-spacing"><div class="container"><div class="profile-stats"><div><strong><?= $j[
    "gols"
] ?></strong><span>Gols</span></div><div><strong><?= $j[
    "assistencias"
] ?></strong><span>Assistências</span></div><div><strong><?= $j[
    "amarelos"
] ?></strong><span>Amarelos</span></div><div><strong><?= $j[
    "vermelhos"
] ?></strong><span>Vermelhos</span></div></div><div class="card mt-4"><div class="card-body p-4"><h2 class="h5 fw-800">Informações do atleta</h2><div class="row g-3 mt-1"><div class="col-md-4"><small class="text-muted d-block">Nome completo</small><strong><?= h(
    $j["nome"],
) ?></strong></div><div class="col-md-4"><small class="text-muted d-block">Naturalidade</small><strong><?= h(
    $j["naturalidade"] ?: "Não informada",
) ?></strong></div><div class="col-md-4"><small class="text-muted d-block">Nascimento</small><strong><?= $j[
    "nascimento"
]
    ? dataFormatada($j["nascimento"])
    : "Não informado" ?></strong></div></div></div></div></div></section>
<?php require "includes/footer.php"; ?>
