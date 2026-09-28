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
    ->query("SELECT id,nome,sigla FROM times WHERE ativo=1 ORDER BY nome")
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
            salvarJogo($pdo, $_POST);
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
        "gols_casa" => $f["gols_casa"] ?? "",
        "gols_fora" => $f["gols_fora"] ?? "",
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
    <title>Jogos | Admin</title>
    <link rel="stylesheet" href="<?= url(
        "vendor/bootstrap/bootstrap.min.css",
    ) ?>">
    <link rel="stylesheet" href="<?= url(
        "vendor/bootstrap-icons/bootstrap-icons.css",
    ) ?>">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/pro.css">
</head>
<body>
<div id="sidebarOverlay"></div>
<div class="admin-layout">
    <?php include "includes/sidebar.php"; ?>
    <div class="admin-content">
        <div class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggle"><i class="bi bi-list"></i></button>
                <h5 class="mb-0 fw-700"><?= $acao === "editar"
                    ? "Editar Jogo"
                    : ($acao === "novo"
                        ? "Novo Jogo"
                        : "Jogos") ?></h5>
            </div>
            <div class="d-flex gap-2">
                <?php if (
                    $acao !== "listar"
                ): ?><a href="jogos.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Voltar</a><?php else: ?><a href="jogos.php?acao=novo" class="btn btn-sm btn-primary"><i class="bi bi-plus-circle"></i> Novo Jogo</a><?php endif; ?>
            </div>
        </div>
        <div class="admin-page-content">
            <?= flashMsg() ?>
            <?php if ($acao === "novo" || $acao === "editar"): ?>
            <?php if ($erro): ?><div class="alert alert-danger"><?= h(
    $erro,
) ?></div><?php endif; ?>
            <div class="card"><div class="card-body p-4">
                <form method="post" action="jogos.php">
                    <?= inputCsrf() ?>
                    <input type="hidden" name="acao" value="salvar">
                    <input type="hidden" name="edit_id" value="<?= $jogo[
                        "id"
                    ] ?? 0 ?>">
                    <div class="row g-3">
                        <div class="col-md-2"><label class="form-label">Rodada *</label><input type="number" class="form-control" name="rodada" min="1" max="50" value="<?= h(
                            (string) ($jogo["rodada"] ?? 1),
                        ) ?>" required></div>
                        <div class="col-md-4"><label class="form-label">Time da Casa *</label>
                            <select class="form-select" name="time_casa" required><option value="">Selecione...</option>
                            <?php foreach (
                                $times
                                as $t
                            ): ?><option value="<?= $t["id"] ?>" <?= ($jogo[
    "time_casa_id"
] ??
    0) ==
$t["id"]
    ? "selected"
    : "" ?>><?= h($t["nome"]) ?> (<?= h(
     $t["sigla"],
 ) ?>)</option><?php endforeach; ?>
                            </select></div>
                        <div class="col-md-4"><label class="form-label">Time Visitante *</label>
                            <select class="form-select" name="time_fora" required><option value="">Selecione...</option>
                            <?php foreach (
                                $times
                                as $t
                            ): ?><option value="<?= $t["id"] ?>" <?= ($jogo[
    "time_fora_id"
] ??
    0) ==
$t["id"]
    ? "selected"
    : "" ?>><?= h($t["nome"]) ?> (<?= h(
     $t["sigla"],
 ) ?>)</option><?php endforeach; ?>
                            </select></div>
                        <div class="col-md-2"><label class="form-label">Status</label>
                            <select class="form-select" name="status">
                            <?php foreach (
                                $statusOpts
                                as $v => $l
                            ): ?><option value="<?= $v ?>" <?= ($jogo[
    "status"
] ??
    "agendado") ===
$v
    ? "selected"
    : "" ?>><?= $l ?></option><?php endforeach; ?>
                            </select></div>
                        <div class="col-md-4"><label class="form-label">Data e Hora *</label><input type="datetime-local" class="form-control" name="data_hora" required value="<?= $jogo
                            ? date("Y-m-d\TH:i", strtotime($jogo["data_hora"]))
                            : "" ?>"></div>
                        <div class="col-md-4"><label class="form-label">Local/Estádio</label><input type="text" class="form-control" name="local" maxlength="150" value="<?= h(
                            $jogo["local"] ?? "",
                        ) ?>" placeholder="Nome do estádio"></div>
                        <div class="col-md-2"><label class="form-label">Gols Casa</label><input type="number" class="form-control" name="gols_casa" min="0" max="99" value="<?= h(
                            (string) ($jogo["gols_casa"] ?? ""),
                        ) ?>" placeholder="—"></div>
                        <div class="col-md-2"><label class="form-label">Gols Fora</label><input type="number" class="form-control" name="gols_fora" min="0" max="99" value="<?= h(
                            (string) ($jogo["gols_fora"] ?? ""),
                        ) ?>" placeholder="—"></div>
                        <div class="col-12"><label class="form-label">Observações</label><textarea class="form-control" name="observacoes" rows="2" placeholder="Observações adicionais"><?= h(
                            $jogo["observacoes"] ?? "",
                        ) ?></textarea></div>
                        <div class="col-12 pt-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle"></i> <?= $jogo
                                ? "Atualizar Jogo"
                                : "Cadastrar Jogo" ?></button>
                            <a href="jogos.php" class="btn btn-outline-secondary ms-2">Cancelar</a>
                        </div>
                    </div>
                </form>
            </div></div>
            <?php else: ?>
            <div class="rodada-filter mb-4">
                <a href="jogos.php" class="rodada-btn <?= !$rodadaFiltro
                    ? "ativo"
                    : "" ?>">Todos</a>
                <?php for (
                    $r = 1;
                    $r <= $maxRodada;
                    $r++
                ): ?><a href="jogos.php?rodada=<?= $r ?>" class="rodada-btn <?= $rodadaFiltro ===
$r
    ? "ativo"
    : "" ?>">Rodada <?= $r ?></a><?php endfor; ?>
            </div>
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
                            ] ?? "secondary" ?>"><?= $statusOpts[
    $j["status"]
] ?? $j["status"] ?></span></td>
                            <td class="text-center py-2">
                                <a href="jogos.php?editar=<?= $j[
                                    "id"
                                ] ?>" class="btn btn-xs btn-outline-primary me-1" style="padding:3px 8px;font-size:.72rem;"><i class="bi bi-pencil"></i></a>
                                <form method="post" style="display:inline;"><?= inputCsrf() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= $j[
    "id"
] ?>"><button type="submit" class="btn btn-xs btn-outline-danger" style="padding:3px 8px;font-size:.72rem;" data-confirm="Excluir este jogo?"><i class="bi bi-trash"></i></button></form>
                            </td>
                        </tr>
                        <?php endforeach;
                        else:
                             ?>
                        <tr><td colspan="6" class="text-center py-5 text-muted"><i class="bi bi-calendar-x" style="font-size:2rem;"></i><p class="mt-2 mb-3">Nenhum jogo cadastrado.</p><a href="jogos.php?acao=novo" class="btn btn-primary btn-sm">Cadastrar Jogo</a></td></tr>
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
<script src="../js/main.js"></script>
</body>
</html>
