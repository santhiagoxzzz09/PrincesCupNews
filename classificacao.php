<?php
$pageTitulo = "Classificação";
require_once "includes/db.php";
require_once "includes/functions.php";
require_once "includes/auth.php";

$pdo = getDB();
$classificacao = $pdo
    ->query(
        "SELECT c.*, t.nome, t.sigla, t.escudo, t.cor_primaria FROM classificacao c JOIN times t ON t.id=c.time_id ORDER BY c.pontos DESC, c.saldo_gols DESC, c.gols_pro DESC, c.time_id ASC",
    )
    ->fetchAll();

$formTimes = [];
foreach ($classificacao as $c) {
    $stmt = $pdo->prepare(
        "SELECT CASE WHEN (j.time_casa_id=? AND j.gols_casa>j.gols_fora) THEN 'V' WHEN (j.time_fora_id=? AND j.gols_fora>j.gols_casa) THEN 'V' WHEN j.gols_casa=j.gols_fora THEN 'E' ELSE 'D' END AS resultado FROM jogos j WHERE (j.time_casa_id=? OR j.time_fora_id=?) AND j.status='finalizado' ORDER BY j.data_hora DESC LIMIT 5",
    );
    $stmt->execute([
        $c["time_id"],
        $c["time_id"],
        $c["time_id"],
        $c["time_id"],
    ]);
    $formTimes[$c["time_id"]] = array_reverse(
        $stmt->fetchAll(PDO::FETCH_COLUMN),
    );
}
require_once "includes/header.php";
?>
<section class="page-hero page-hero-pro">
    <div class="container">
        <div class="breadcrumb-pc"><a href="index.php">Início</a><span class="sep">/</span><span>Classificação</span></div>
        <span class="page-kicker">Temporada 2026</span>
        <h1>Classificação</h1>
        <p>Desempenho atualizado das equipes ao longo da competição.</p>
    </div>
</section>

<div class="container section-spacing page-shell-pro">
    <div class="standings-table-pro">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr>
                    <th class="position-col">Pos.</th><th>Equipe</th>
                    <th class="text-center d-none d-sm-table-cell">Forma</th>
                    <th class="text-center">J</th><th class="text-center">V</th><th class="text-center">E</th><th class="text-center">D</th>
                    <th class="text-center d-none d-md-table-cell">GP</th><th class="text-center d-none d-md-table-cell">GC</th>
                    <th class="text-center">SG</th><th class="text-center d-none d-lg-table-cell">Aprov.</th><th class="text-center points-col">Pts</th>
                </tr></thead>
                <tbody>
                <?php foreach ($classificacao as $pos => $c):
                    $num = $pos + 1; ?>
                    <tr class="<?= $num <= 3
                        ? "podium-row podium-" . $num
                        : "" ?>">
                        <td class="position-col"><span class="position-number-pro"><?= $num ?></span></td>
                        <td><div class="team-cell-pro"><?= escudoTime(
                            $c["escudo"],
                            $c["sigla"],
                        ) ?><div><strong class="d-none d-sm-block"><?= h(
    $c["nome"],
) ?></strong><strong class="d-sm-none"><?= h(
    $c["sigla"],
) ?></strong><small><?= h($c["sigla"]) ?></small></div></div></td>
                        <td class="text-center d-none d-sm-table-cell"><div class="form-line-pro">
                            <?php
                            $form = $formTimes[$c["time_id"]] ?? [];
                            foreach (
                                $form
                                as $res
                            ): ?><span class="form-dot-pro form-<?= strtolower(
    $res,
) ?>"><?= $res ?></span><?php endforeach;
                            if (
                                !$form
                            ): ?><span class="text-muted small">—</span><?php endif;
                            ?>
                        </div></td>
                        <td class="text-center"><?= $c[
                            "jogos"
                        ] ?></td><td class="text-center"><?= $c[
    "vitorias"
] ?></td><td class="text-center"><?= $c[
    "empates"
] ?></td><td class="text-center"><?= $c["derrotas"] ?></td>
                        <td class="text-center d-none d-md-table-cell"><?= $c[
                            "gols_pro"
                        ] ?></td><td class="text-center d-none d-md-table-cell"><?= $c[
    "gols_contra"
] ?></td>
                        <td class="text-center <?= $c["saldo_gols"] >= 0
                            ? "saldo-pos"
                            : "saldo-neg" ?>"><?= ($c["saldo_gols"] > 0
    ? "+"
    : "") . $c["saldo_gols"] ?></td>
                        <td class="text-center d-none d-lg-table-cell"><span class="percentage-pro"><?= number_format(
                            $c["aproveitamento"],
                            0,
                        ) ?>%</span></td>
                        <td class="text-center points-col"><strong><?= $c[
                            "pontos"
                        ] ?></strong></td>
                    </tr>
                <?php
                endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <p class="competition-rule">Desempate: pontos, saldo de gols, gols marcados e ordem de cadastro em empate completo.</p>
    <div class="standings-legend-pro">
        <span><strong>J</strong> Jogos</span><span><strong>V</strong> Vitórias</span><span><strong>E</strong> Empates</span><span><strong>D</strong> Derrotas</span><span><strong>GP</strong> Gols pró</span><span><strong>GC</strong> Gols contra</span><span><strong>SG</strong> Saldo</span><span><strong>Pts</strong> Pontos</span>
    </div>
</div>
<?php require_once "includes/footer.php"; ?>
