<?php
$pageTitulo = "Jogos";
$pageDescricao = "Calendário e resultados da Princes Cup, rodada por rodada, com data, horário, local e placar de cada partida.";
$pageClasse = "jogos-page";
require_once "includes/db.php";
require_once "includes/functions.php";
require_once "includes/auth.php";
requirePortalAccess("jogos.php");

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
    $whereRod ORDER BY j.rodada ASC, j.data_hora ASC, j.id ASC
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
        "em_andamento" => ["AO VIVO", "em_andamento"],
        "adiado" => ["Adiado", "adiado"],
        "cancelado" => ["Cancelado", "adiado"],
    ];
    $l = $map[$s] ?? [$s, "agendado"];
    $ariaLabel = $s === "em_andamento" ? ' aria-label="Jogo acontecendo neste momento"' : "";
    return "<span class=\"status-badge status-{$l[1]}\"{$ariaLabel}>{$l[0]}</span>";
}

require_once "includes/header.php";
?>
<section class="page-hero page-hero-pro">
    <div class="container">
        <div class="breadcrumb-pc"><a href="index.php">Início</a><span class="sep">/</span><span>Jogos</span></div>
        <span class="page-kicker">Temporada 2026</span>
        <h1>Jogos e resultados</h1>
        <p>Confira os jogos cadastrados, organizados por rodada. A página mostra apenas informações registradas pela organização.</p>
    </div>
</section>

<div class="container section-spacing page-shell-pro">
    <p id="jogos-conexao" class="community-muted small" role="status" data-url="<?= h(url('jogos-dados.php')) ?>">Os placares atualizam automaticamente a cada 5 segundos.</p>
    <p class="filter-label">Escolha a rodada</p>
    <div class="round-tabs-pro">
        <a href="jogos.php" class="<?= !$rodada ? "active" : "" ?>">Todas as rodadas</a>
        <?php for (
            $r = 1;
            $r <= $totalRodadas;
            $r++
        ): ?><a href="jogos.php?rodada=<?= $r ?>" class="<?= $rodada === $r
    ? "active"
    : "" ?>">Rodada <?= $r ?></a><?php endfor; ?>
    </div>

    <?php if ($porRodada): ?>
        <div class="matches-archive-pro">
        <?php foreach ($porRodada as $numRod => $jogsRod): ?>
        <section class="round-block-pro">
            <header class="round-heading-pro">
                <div><strong><?= (int) $numRod ?>ª RODADA</strong></div>
                <small><?= count($jogsRod) ?> jogo<?= count($jogsRod) === 1
     ? ""
     : "s" ?></small>
            </header>
            <div class="round-matches-pro">
            <?php foreach ($jogsRod as $ordem => $j): ?>
            <article class="match-row-pro match-card-pro <?= h($j["status"]) ?>" data-partida="<?= (int)$j['id'] ?>">
                <div class="match-card-heading">
                    <span class="match-card-date"><b class="match-order" title="<?= $ordem + 1 ?>º jogo da <?= (int) $numRod ?>ª rodada"><?= $ordem + 1 ?>º jogo</b> <?= h(date("d/m/Y · H:i", strtotime($j["data_hora"]))) ?></span>
                    <?= statusLabel($j["status"]) ?>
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
                    ) ?><span><?= h($j["time_fora"]) ?></span>                    </div>
                </div>
                <div class="match-meta-pro">
                    <?php if (trim((string) $j["local"]) !== ""): ?><span class="match-card-venue"><i class="bi bi-geo-alt" aria-hidden="true"></i><?= h($j["local"]) ?></span><?php endif; ?>
                    <a class="match-detail-link result-status" href="jogo.php?id=<?= (int) $j['id'] ?>" aria-label="Ver partida: <?= h($j['time_casa'] . ' contra ' . $j['time_fora']) ?>">Ver jogo <i class="bi bi-arrow-right"></i></a>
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
<script src="<?= url('js/jogos-atualizacoes.js?v=' . filemtime(__DIR__ . '/js/jogos-atualizacoes.js')) ?>" defer></script>
<?php require_once "includes/footer.php"; ?>
