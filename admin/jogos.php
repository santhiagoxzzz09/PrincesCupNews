<?php
require_once __DIR__ . "/../includes/config.php";
require_once "../includes/db.php";
require_once "../includes/functions.php";
require_once "../includes/auth.php";
requireAdmin();

$pdo = getDB();
$acao = $_GET["acao"] ?? "listar";
$id = (int) ($_GET["editar"] ?? ($_GET["id"] ?? 0));
$erro = "";
$times = $pdo
    ->query("SELECT id,nome,sigla,escudo,cor_primaria,cor_secundaria FROM times WHERE ativo=1 ORDER BY nome")
    ->fetchAll();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigirCsrf();
    try {
        if (($_POST["acao"] ?? "") === "excluir") {
            excluirJogo($pdo, (int) ($_POST["id"] ?? 0));
            redirecionar(
                "jogos.php",
                "Jogo e estatísticas vinculadas excluídos. Classificação atualizada.",
            );
        }
        if (($_POST["acao"] ?? "") === "salvar") {
            salvarJogo($pdo, $_POST, true);
            redirecionar("jogos.php", "Jogo salvo e classificação atualizada.");
        }
    } catch (InvalidArgumentException $e) {
        $_SESSION["jogo_form"] = $_POST;
        $destino = !empty($_POST["edit_id"])
            ? "jogos.php?editar=" . (int) $_POST["edit_id"]
            : "jogos.php?acao=novo";
        redirecionar($destino, $e->getMessage(), "danger");
    } catch (Throwable $e) {
        error_log($e->getMessage());
        redirecionar(
            "jogos.php",
            "Não foi possível salvar. Nenhuma alteração parcial foi mantida.",
            "danger",
        );
    }
}

$jogo = null;
if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM jogos WHERE id=?");
    $stmt->execute([$id]);
    $jogo = $stmt->fetch();
    $acao = $jogo ? "editar" : "listar";
}

if (
    isset($_SESSION["jogo_form"]) &&
    in_array($acao, ["novo", "editar"], true)
) {
    $f = $_SESSION["jogo_form"];
    unset($_SESSION["jogo_form"]);
    $jogo = [
        "id" => (int) ($f["edit_id"] ?? 0),
        "rodada" => $f["rodada"] ?? 1,
        "time_casa_id" => $f["time_casa"] ?? 0,
        "time_fora_id" => $f["time_fora"] ?? 0,
        "data_hora" => $f["data_hora"] ?? "",
        "local" => $f["local"] ?? "",
        "status" => $f["status"] ?? "agendado",
        "observacoes" => $f["observacoes"] ?? "",
    ];
}
$rodadaFiltro = (int) ($_GET["rodada"] ?? 0);
$whereRodada = $rodadaFiltro ? "WHERE j.rodada=$rodadaFiltro" : "";
$lista = $pdo
    ->query(
        "SELECT j.*,tc.sigla AS sigla_casa,tf.sigla AS sigla_fora,tc.nome AS time_casa,tf.nome AS time_fora FROM jogos j JOIN times tc ON tc.id=j.time_casa_id JOIN times tf ON tf.id=j.time_fora_id $whereRodada ORDER BY j.rodada ASC,j.data_hora ASC",
    )
    ->fetchAll();
$maxRodada = (int) $pdo
    ->query("SELECT COALESCE(MAX(rodada),1) FROM jogos")
    ->fetchColumn();
$statusOpts = [
    "agendado" => "Agendado",
    "adiado" => "Adiado",
    "cancelado" => "Cancelado",
];
$statusNomes = [
    "agendado" => "Agendado",
    "em_andamento" => "Em andamento",
    "finalizado" => "Finalizado",
    "adiado" => "Adiado",
    "cancelado" => "Cancelado",
];
$coresBadge = [
    "finalizado" => "success",
    "agendado" => "primary",
    "em_andamento" => "danger",
    "adiado" => "warning",
    "cancelado" => "secondary",
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Jogos | Admin</title>
    <link rel="stylesheet" href="<?= url(
        "vendor/bootstrap/bootstrap.min.css",
    ) ?>">
    <link rel="stylesheet" href="<?= url(
        "vendor/bootstrap-icons/bootstrap-icons.css",
    ) ?>">
    <link rel="stylesheet" href="<?= h(estilo("style.css")) ?>">
    <link rel="stylesheet" href="<?= url(
        "css/pro.css?v=" . filemtime(__DIR__ . "/../css/pro.css"),
    ) ?>">
<?= temaCss() ?>
</head>
<body>
<div id="sidebarOverlay"></div>
<div class="admin-layout">
    <?php include "includes/sidebar.php"; ?>
    <div class="admin-content">
        <div class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggle" aria-label="Abrir menu"><i class="bi bi-list"></i></button>
                <h1 class="h5 mb-0 fw-700"><?= $acao === "editar"
                    ? "Editar Jogo"
                    : ($acao === "novo"
                        ? "Novo jogo"
                        : "Jogos") ?></h1>
            </div>
            <div class="d-flex gap-2">
                <?php if (
                    $acao !== "listar"
                ): ?><a href="jogos.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Voltar</a><?php else: ?><a href="jogos.php?acao=novo" class="btn btn-sm btn-primary"><i class="bi bi-plus-circle"></i> Novo jogo</a><?php endif; ?>
            </div>
        </div>
        <div class="admin-page-content">
            <?= flashMsg() ?>
            <?php if ($acao === "novo" || $acao === "editar"): ?>
            <?php if ($erro): ?><div class="alert alert-danger"><?= h(
    $erro,
) ?></div><?php endif; ?>
            <?php
            $gCasa = (int) ($jogo["time_casa_id"] ?? 0); $gFora = (int) ($jogo["time_fora_id"] ?? 0);
            $tPorId = []; foreach ($times as $t) $tPorId[(int) $t["id"]] = $t;
            $travado = $jogo && in_array($jogo["status"], ["em_andamento", "finalizado"], true);
            $gData = !empty($jogo["data_hora"]) ? date("Y-m-d\TH:i", strtotime($jogo["data_hora"])) : "";
            $ladoPrev = function (?array $t, string $lado) { $esc = $t ? urlEscudo($t["escudo"] ?? null) : ""; ?>
                <div class="fx-lado" data-fx-lado="<?= $lado ?>">
                    <span class="fx-match-escudo"><img src="<?= h($esc) ?>" alt=""<?= $esc ? "" : " hidden" ?>><b<?= $esc ? " hidden" : "" ?>><?= h($t["sigla"] ?? "?") ?></b></span>
                    <strong><?= h($t["nome"] ?? ($lado === "casa" ? "Time da casa" : "Visitante")) ?></strong>
                    <small><?= $lado === "casa" ? "Mandante" : "Visitante" ?></small>
                </div>
            <?php };
            ?>
            <div class="fx-wrap" data-fx-form="jogo">
                <form method="post" action="jogos.php" class="fx-form" id="fxForm">
                    <?= inputCsrf() ?>
                    <input type="hidden" name="acao" value="salvar">
                    <input type="hidden" name="edit_id" value="<?= $jogo["id"] ?? 0 ?>">

                    <section class="fx-card">
                        <header class="fx-head"><span class="fx-ico"><i class="bi bi-people-fill" aria-hidden="true"></i></span><div><h2>Confronto</h2><p>Escolha quem joga em casa e quem é o visitante.</p></div></header>
                        <div class="fx-versus">
                            <div><label class="form-label" for="fxCasa">Time da casa <span class="fx-req">*</span></label>
                                <select class="form-select" id="fxCasa" name="time_casa" required data-fx-time="casa"<?= $travado ? " disabled" : "" ?>><option value="">Selecione…</option>
                                <?php foreach ($times as $t): ?><option value="<?= $t["id"] ?>"<?= atributosTimeOpcao($t) ?> <?= $gCasa === (int) $t["id"] ? "selected" : "" ?>><?= h($t["nome"]) ?> (<?= h($t["sigla"]) ?>)</option><?php endforeach; ?>
                                </select></div>
                            <span class="fx-x" aria-hidden="true">×</span>
                            <div><label class="form-label" for="fxFora">Visitante <span class="fx-req">*</span></label>
                                <select class="form-select" id="fxFora" name="time_fora" required data-fx-time="fora"<?= $travado ? " disabled" : "" ?>><option value="">Selecione…</option>
                                <?php foreach ($times as $t): ?><option value="<?= $t["id"] ?>"<?= atributosTimeOpcao($t) ?> <?= $gFora === (int) $t["id"] ? "selected" : "" ?>><?= h($t["nome"]) ?> (<?= h($t["sigla"]) ?>)</option><?php endforeach; ?>
                                </select></div>
                        </div>
                        <?php if ($travado): ?>
                        <input type="hidden" name="time_casa" value="<?= $gCasa ?>"><input type="hidden" name="time_fora" value="<?= $gFora ?>">
                        <p class="fx-hint mt-2 mb-0"><i class="bi bi-lock" aria-hidden="true"></i> Os times não podem ser trocados depois que a partida começou.</p>
                        <?php endif; ?>
                    </section>

                    <section class="fx-card">
                        <header class="fx-head"><span class="fx-ico"><i class="bi bi-calendar-event-fill" aria-hidden="true"></i></span><div><h2>Quando e onde</h2><p>A rodada define a ordem dos jogos na página Jogos e resultados.</p></div></header>
                        <div class="row g-3">
                            <div class="col-md-3"><label class="form-label" for="fxRodada">Rodada <span class="fx-req">*</span></label><input type="number" class="form-control" id="fxRodada" name="rodada" min="1" max="50" value="<?= h((string) ($jogo["rodada"] ?? 1)) ?>" required data-fx-campo="rodada"></div>
                            <div class="col-md-5"><label class="form-label" for="fxData">Data e hora <span class="fx-req">*</span></label><input type="datetime-local" class="form-control" id="fxData" name="data_hora" required value="<?= $gData ?>" data-fx-campo="data_hora"></div>
                            <div class="col-md-4"><label class="form-label" for="fxLocal">Local</label><input type="text" class="form-control" id="fxLocal" name="local" maxlength="150" value="<?= h($jogo["local"] ?? "") ?>" placeholder="Ex.: Arena Princes" data-fx-campo="local"></div>
                        </div>
                    </section>

                    <section class="fx-card">
                        <header class="fx-head"><span class="fx-ico"><i class="bi bi-flag-fill" aria-hidden="true"></i></span><div><h2>Situação</h2><p><?= $travado ? "A partida já começou: a situação muda pela súmula." : "Use Adiado ou Cancelado se o jogo não acontecer na data marcada." ?></p></div></header>
                        <div class="row g-3">
                            <div class="col-12">
                                <?php if ($travado): ?>
                                <span class="form-label d-block">Situação</span><span class="fx-status fx-status-<?= h($jogo["status"]) ?>"><?= h($statusNomes[$jogo["status"]]) ?></span><input type="hidden" name="status" value="<?= h($jogo["status"]) ?>">
                                <?php else: ?>
                                <div class="fx-segment" role="radiogroup" aria-label="Situação">
                                    <?php foreach ($statusOpts as $v => $l): ?><label><input type="radio" name="status" value="<?= $v ?>" data-fx-campo="status" <?= ($jogo["status"] ?? "agendado") === $v ? "checked" : "" ?>><span><?= $l ?></span></label><?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-12"><label class="form-label" for="fxObs">Observações</label><textarea class="form-control" id="fxObs" name="observacoes" rows="3" placeholder="Ex.: jogo transferido por causa da chuva"><?= h($jogo["observacoes"] ?? "") ?></textarea></div>
                        </div>
                    </section>

                    <div class="fx-actions">
                        <a href="jogos.php" class="btn btn-outline-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle" aria-hidden="true"></i> <?= !empty($jogo["id"]) ? "Salvar alterações" : "Cadastrar jogo" ?></button>
                    </div>
                </form>

                <aside class="fx-preview" aria-label="Prévia do jogo">
                    <span class="fx-preview-label"><i class="bi bi-eye" aria-hidden="true"></i> Prévia</span>
                    <div class="fx-match">
                        <div class="fx-match-topo">
                        <span class="fx-match-rodada"><span data-fx-prev="rodada" data-fx-prefixo="Rodada " data-fx-vazio="Rodada ?">Rodada <?= h((string) ($jogo["rodada"] ?? 1)) ?></span></span>
                        <div class="fx-match-times">
                            <?php $ladoPrev($tPorId[$gCasa] ?? null, "casa"); ?>
                            <span class="fx-match-x">×</span>
                            <?php $ladoPrev($tPorId[$gFora] ?? null, "fora"); ?>
                        </div>
                        </div>
                        <p class="fx-match-alerta" data-fx-mesmo-time hidden><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i> Escolha dois times diferentes.</p>
                        <ul class="fx-team-info">
                            <li><i class="bi bi-calendar3" aria-hidden="true"></i> <span data-fx-prev="data_hora" data-fx-tipo="data" data-fx-vazio="Data a definir">Data a definir</span></li>
                            <li><i class="bi bi-geo-alt" aria-hidden="true"></i> <span data-fx-prev="local" data-fx-vazio="Local a definir"><?= h(($jogo["local"] ?? "") ?: "Local a definir") ?></span></li>
                        </ul>
                    </div>
                    <p class="fx-preview-nota">É assim que o jogo aparece em Jogos e resultados.</p>
                </aside>
            </div>
            <?php else: ?>
            <nav class="admin-table-filters mb-4" aria-label="Filtrar jogos por rodada">
                <div class="admin-table-filters-heading">
                    <span class="admin-table-filters-icon"><i class="bi bi-calendar3"></i></span>
                    <span class="admin-table-filters-label">Filtrar jogos<span>Visualize as partidas de uma rodada</span></span>
                    <span class="admin-table-filters-current"><?= $rodadaFiltro
                        ? "Rodada " . $rodadaFiltro
                        : "Todas as rodadas" ?></span>
                </div>
                <div class="admin-table-filter-options">
                <a href="jogos.php" class="admin-table-filter-option <?= !$rodadaFiltro
                    ? "ativo"
                    : "" ?>" <?= !$rodadaFiltro ? 'aria-current="page"' : "" ?>>Todas</a>
                <?php for (
                    $r = 1;
                    $r <= $maxRodada;
                    $r++
                ): ?><a href="jogos.php?rodada=<?= $r ?>" class="admin-table-filter-option <?= $rodadaFiltro ===
$r
    ? "ativo"
    : "" ?>" <?= $rodadaFiltro === $r ? 'aria-current="page"' : "" ?>><span class="admin-round-number"><?= str_pad(
    (string) $r,
    2,
    "0",
    STR_PAD_LEFT,
) ?></span><span>Rodada <?= $r ?></span></a><?php endfor; ?>
                </div>
            </nav>
            <div class="card" style="overflow:hidden;"><div class="table-responsive">
                <table class="table table-hover mb-0" style="font-size:.88rem;">
                    <thead style="background:var(--azul);color:#fff;"><tr><th class="px-3 py-3 text-center">Rd.</th><th class="py-3">Partida</th><th class="py-3 text-center">Placar</th><th class="py-3 d-none d-md-table-cell">Data/Hora</th><th class="py-3 text-center">Status</th><th class="py-3 text-center">Ações</th></tr></thead>
                    <tbody>
                        <?php if ($lista):
                            foreach ($lista as $j): ?>
                        <tr>
                            <td class="px-3 py-2 text-center fw-700"><?= $j[
                                "rodada"
                            ] ?></td>
                            <td class="py-2"><span class="fw-700"><?= h(
                                $j["sigla_casa"],
                            ) ?></span><span class="text-muted mx-1">vs</span><span class="fw-700"><?= h(
    $j["sigla_fora"],
) ?></span><?php if (
    $j["local"]
): ?><div class="text-muted" style="font-size:.75rem;"><i class="bi bi-geo-alt"></i> <?= h(
    $j["local"],
) ?></div><?php endif; ?></td>
                            <td class="py-2 text-center fw-800"><?= in_array(
                                $j["status"],
                                ["finalizado", "em_andamento"],
                            )
                                ? $j["gols_casa"] . " × " . $j["gols_fora"]
                                : '<span class="text-muted">—</span>' ?></td>
                            <td class="py-2 d-none d-md-table-cell text-muted" style="font-size:.8rem;"><?= dataFormatada(
                                $j["data_hora"],
                                true,
                            ) ?></td>
                            <td class="text-center py-2"><span class="badge bg-<?= $coresBadge[
                                $j["status"]
                            ] ?? "secondary" ?>"><?= $statusNomes[
    $j["status"]
] ?? $j["status"] ?></span></td>
                            <td class="text-center py-2">
                                <div class="admin-game-actions">
                                    <?php if (in_array($j['status'],['agendado','em_andamento'],true)): ?>
                                    <a class="admin-game-score-action" href="sumula.php?jogo=<?= (int)$j['id'] ?>" aria-label="<?= $j['status'] === 'agendado' ? 'Iniciar partida' : 'Registrar gols' ?>">
                                        <i class="bi <?= $j['status'] === 'agendado' ? 'bi-play-circle' : 'pc-ico-bola' ?>" aria-hidden="true"></i>
                                        <span><?= $j['status'] === 'agendado' ? 'Iniciar partida' : 'Registrar gols' ?></span>
                                    </a>
                                    <?php else: ?><span class="admin-game-score-placeholder" aria-hidden="true"></span><?php endif; ?>
                                    <a href="jogos.php?editar=<?= $j[
                                        "id"
                                    ] ?>" class="admin-game-icon-action admin-game-edit" aria-label="Editar jogo" title="Editar jogo"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                    <form method="post" class="admin-game-delete-form"><?= inputCsrf() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= $j[
    "id"
] ?>"><button type="submit" class="admin-game-icon-action admin-game-delete" aria-label="Excluir jogo" title="Excluir jogo" data-confirm="Excluir este jogo?"><i class="bi bi-trash" aria-hidden="true"></i></button></form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach;
                        else:
                             ?>
                        <tr><td colspan="6" class="text-center py-5 text-muted"><i class="bi bi-calendar-x" style="font-size:2rem;"></i><p class="mt-2 mb-3">Nenhum jogo cadastrado.</p><a href="jogos.php?acao=novo" class="btn btn-primary btn-sm">Cadastrar jogo</a></td></tr>
                        <?php
                        endif; ?>
                    </tbody>
                </table>
            </div></div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script src="<?= url("vendor/bootstrap/bootstrap.bundle.min.js") ?>"></script>
<script src="../js/main.js?v=<?= filemtime(__DIR__ . "/../js/main.js") ?>"></script>
<script src="../js/admin-formularios.js?v=<?= filemtime(__DIR__ . "/../js/admin-formularios.js") ?>"></script>
</body>
</html>
