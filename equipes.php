<?php
$pageTitulo = "Equipes";
$pageClasse = "teams-page";
require_once "includes/db.php";
require_once "includes/functions.php";
require_once "includes/auth.php";
$pdo = getDB();
$times = $pdo
    ->query(
        "SELECT t.*,c.posicao,c.pontos,c.jogos,(SELECT COUNT(*) FROM jogadores j WHERE j.time_id=t.id AND j.ativo=1) elenco FROM times t LEFT JOIN classificacao c ON c.time_id=t.id WHERE t.ativo=1 ORDER BY c.posicao,t.nome",
    )
    ->fetchAll();
require_once "includes/header.php";
?>
<section class="page-hero page-hero-pro"><div class="container"><span class="page-kicker">Temporada 2026</span><h1>Equipes</h1><p>Conheça os clubes, seus elencos e desempenho no campeonato.</p></div></section>
<section class="section-spacing page-shell-pro teams-page-shell"><div class="container"><div class="teams-grid">
<?php foreach (
    $times
    as $t
): ?><a class="team-profile-card" href="time.php?id=<?= $t[
    "id"
] ?>" style="--team:<?= h($t["cor_primaria"]) ?>">
  <div class="team-shield-xl"><?= escudoTime($t["escudo"], $t["sigla"]) ?></div>
  <div><span class="team-rank"><?= (int) $t[
      "posicao"
  ] ?>º lugar</span><h2><?= h($t["nome"]) ?></h2><p><?= h(
    $t["cidade"] ?: "Princes Cup",
) ?> · <?= (int) $t["elenco"] ?> jogadores</p></div>
  <div class="team-points"><strong><?= (int) $t[
      "pontos"
  ] ?></strong><span>pontos</span></div>
</a><?php endforeach; ?>
</div></div></section>
<?php require_once "includes/footer.php"; ?>
