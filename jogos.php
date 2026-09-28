<?php
$pageTitulo = "Jogos";
$pageClasse = "jogos-page";
require_once "includes/db.php";
require_once "includes/functions.php";
require_once "includes/auth.php";

$pdo = getDB();
$rodada =
    isset($_GET["rodada"]) && is_numeric($_GET["rodada"])
        ? (int) $_GET["rodada"]
        : 0;
$totalRodadas = (int) $pdo
    ->query("SELECT COALESCE(MAX(rodada),1) FROM jogos")
    ->fetchColumn();
$whereRod = $rodada ? "WHERE j.rodada = $rodada" : "";

$jogos = $pdo
    ->query(
        "
    SELECT j.*, tc.nome AS time_casa, tc.sigla AS sigla_casa, tc.escudo AS esc_casa,
           tf.nome AS time_fora, tf.sigla AS sigla_fora, tf.escudo AS esc_fora
    FROM jogos j JOIN times tc ON tc.id=j.time_casa_id JOIN times tf ON tf.id=j.time_fora_id
    $whereRod ORDER BY j.rodada ASC, j.data_hora ASC
",
    )
    ->fetchAll();

$porRodada = [];
foreach ($jogos as $j) {
    $porRodada[$j["rodada"]][] = $j;
}
function statusLabel(string $s): string
{
    $map = [
        "finalizado" => ["Finalizado", "finalizado"],
        "agendado" => ["Agendado", "agendado"],
        "em_andamento" => ["Em andamento", "em_andamento"],
        "adiado" => ["Adiado", "adiado"],
        "cancelado" => ["Cancelado", "adiado"],
    ];
    $l = $map[$s] ?? [$s, "agendado"];
    return "<span class=\"status-badge status-{$l[1]}\">{$l[0]}</span>";
}

require_once "includes/header.php";
?>
<section class="page-hero page-hero-pro">
    <div class="container">
        <div class="breadcrumb-pc"><a href="index.php">Início</a><span class="sep">/</span><span>Jogos</span></div>
        <span class="page-kicker">Temporada 2026</span>
        <h1>Jogos</h1>
        <p>Calendário oficial, resultados e próximos confrontos da Princes Cup.</p>
    </div>
</section>

<div class="container section-spacing page-shell-pro">
    <div class="eyebrow games-calendar-label">Calendário de jogos</div>
    <div class="round-tabs-pro">
        <a href="jogos.php" class="<?= !$rodada ? "active" : "" ?>">Todas</a>
        <?php for (
            $r = 1;
            $r <= $totalRodadas;
            $r++
        ): ?><a href="jogos.php?rodada=<?= $r ?>" class="<?= $rodada === $r
    ? "active"
    : "" ?>">R<?= $r ?></a><?php endfor; ?>
    </div>

    <?php if ($porRodada): ?>
        <div class="matches-archive-pro">
        <?php foreach ($porRodada as $numRod => $jogsRod): ?>
        <section class="round-block-pro">
            <header class="round-heading-pro">
                <div><span>Rodada</span><strong><?= $numRod ?></strong></div>
                <small><?= count($jogsRod) ?> jogo<?= count($jogsRod) === 1
     ? ""
     : "s" ?></small>
            </header>
            <div class="round-matches-pro">
            <?php foreach ($jogsRod as $j): ?>
            <article class="match-row-pro <?= h($j["status"]) ?>">
                <div class="match-date-pro">
                    <strong><?= date(
                        "d",
                        strtotime($j["data_hora"]),
                    ) ?></strong>
                    <span><?= date("m", strtotime($j["data_hora"])) ?></span>
                    <small><?= date(
                        "H:i",
                        strtotime($j["data_hora"]),
                    ) ?></small>
                </div>
                <div class="match-main-pro">
                    <div class="match-team-pro home"><?= escudoTime(
                        $j["esc_casa"],
                        $j["sigla_casa"],
                    ) ?><span><?= h($j["time_casa"]) ?></span></div>
                    <div class="match-score-pro">
                        <?php if (
                            in_array($j["status"], [
                                "finalizado",
                                "em_andamento",
                            ])
                        ): ?>
                            <strong><?= $j[
                                "gols_casa"
                            ] ?></strong><span>—</span><strong><?= $j[
    "gols_fora"
] ?></strong>
                        <?php else: ?>
                            <span class="match-vs-pro">VS</span>
                        <?php endif; ?>
                    </div>
                    <div class="match-team-pro away"><?= escudoTime(
                        $j["esc_fora"],
                        $j["sigla_fora"],
                    ) ?><span><?= h($j["time_fora"]) ?></span></div>
                </div>
                <div class="match-meta-pro">
                    <?= statusLabel($j["status"]) ?>
                    <?php if ($j["local"]): ?><span><?= h(
    $j["local"],
) ?></span><?php endif; ?>
                    <a class="match-detail-link" href="jogo.php?id=<?= (int) $j['id'] ?>">Ver partida <i class="bi bi-arrow-right"></i></a>
                </div>
            </article>
            <?php endforeach; ?>
            </div>
        </section>
        <?php endforeach; ?>
        </div>
    <?php else: ?>
    <div class="empty-state-pro archive-empty"><strong>Nenhum jogo encontrado.</strong><span>Não há confrontos cadastrados para este filtro.</span></div>
    <?php endif; ?>
</div>
<?php require_once "includes/footer.php"; ?>
