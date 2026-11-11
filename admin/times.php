<?php
require_once __DIR__ . "/../includes/config.php";
require_once "../includes/db.php";
require_once "../includes/functions.php";
require_once "../includes/auth.php";
requireAdmin();

$pdo = getDB();
$acao = $_GET["acao"] ?? "listar";
$id = (int) ($_GET["id"] ?? 0);
$erro = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigirCsrf();
    $postAcao = $_POST["acao"] ?? "";
    if ($postAcao === "excluir") {
        try {
            $pdo->prepare("DELETE FROM times WHERE id=?")->execute([
                (int) $_POST["id"],
            ]);
            recalcularClassificacao($pdo);
            redirecionar("times.php", "Time excluído!");
        } catch (PDOException $e) {
            $pdo->prepare("UPDATE times SET ativo=0 WHERE id=?")->execute([
                (int) $_POST["id"],
            ]);
            redirecionar(
                "times.php",
                "O time possui jogos vinculados e foi desativado com segurança.",
                "warning",
            );
        }
    }
    if ($postAcao === "salvar") {
        $nome = trim($_POST["nome"] ?? "");
        $sigla = strtoupper(trim($_POST["sigla"] ?? ""));
        $cidade = trim($_POST["cidade"] ?? "");
        $fund = trim($_POST["fundacao"] ?? "") ?: null;
        $corP = trim($_POST["cor_primaria"] ?? "#000000");
        $corS = trim($_POST["cor_secundaria"] ?? "#FFFFFF");
        $ativo = isset($_POST["ativo"]) ? 1 : 0;
        $editId = (int) ($_POST["edit_id"] ?? 0);
        if (!$nome || !$sigla || mb_strlen($nome)>100 || mb_strlen($sigla)>10 || !preg_match("/^#[0-9a-fA-F]{6}$/",$corP) || !preg_match("/^#[0-9a-fA-F]{6}$/",$corS)) {
            $erro = "Informe nome (até 100 caracteres), sigla (até 10) e cores válidas.";
        } else {
            $escudo = null;
            if ($editId) {
                $atual = $pdo->prepare("SELECT escudo FROM times WHERE id=?");
                $atual->execute([$editId]);
                $escudo = $atual->fetchColumn() ?: null;
            }
            if (!empty($_FILES["escudo"]["name"])) {
                try {
                    $escudo = uploadImagem(
                        $_FILES["escudo"],
                        "../img/escudos/",
                        1024,
                    );
                } catch (Exception $e) {
                    $erro = $e->getMessage();
                }
            }
            if (!$erro) {
                if ($editId) {
                    $pdo->prepare(
                        "UPDATE times SET nome=?,sigla=?,escudo=?,cidade=?,fundacao=?,cor_primaria=?,cor_secundaria=?,ativo=? WHERE id=?",
                    )->execute([
                        $nome,
                        $sigla,
                        $escudo,
                        $cidade,
                        $fund,
                        $corP,
                        $corS,
                        $ativo,
                        $editId,
                    ]);
                } else {
                    $pdo->prepare(
                        "INSERT INTO times (nome,sigla,escudo,cidade,fundacao,cor_primaria,cor_secundaria,ativo) VALUES (?,?,?,?,?,?,?,?)",
                    )->execute([
                        $nome,
                        $sigla,
                        $escudo,
                        $cidade,
                        $fund,
                        $corP,
                        $corS,
                        $ativo,
                    ]);
                    $novoId = $pdo->lastInsertId();
                    $pos = (int) $pdo
                        ->query("SELECT COUNT(*)+1 FROM classificacao")
                        ->fetchColumn();
                    $pdo->prepare(
                        "INSERT INTO classificacao (time_id,posicao) VALUES (?,?)",
                    )->execute([$novoId, $pos]);
                }
                redirecionar(
                    "times.php",
                    $editId ? "Time atualizado!" : "Time cadastrado!",
                );
            }
        }
    }
}

$time = null;
if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM times WHERE id=?");
    $stmt->execute([$id]);
    $time = $stmt->fetch();
    $acao = $time ? "editar" : "listar";
}

if ($erro && ($_POST['acao'] ?? '') === 'salvar') {
    $acao = !empty($_POST['edit_id']) ? 'editar' : 'novo';
    $time = ['id'=>(int)($_POST['edit_id']??0),
        'nome'=>($_POST['nome'] ?? ''),
        'sigla'=>($_POST['sigla'] ?? ''),
        'cidade'=>($_POST['cidade'] ?? ''),
        'fundacao'=>($_POST['fundacao'] ?? ''),
        'cor_primaria'=>($_POST['cor_primaria'] ?? ''),
        'cor_secundaria'=>($_POST['cor_secundaria'] ?? ''),
        'ativo'=>(isset($_POST['ativo']) ? 1 : 0),
        'escudo'=>$escudo ?? null];
}

$lista = $pdo
    ->query(
        "SELECT t.*,c.pontos,c.jogos FROM times t LEFT JOIN classificacao c ON c.time_id=t.id ORDER BY t.nome ASC",
    )
    ->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Times | Admin</title>
    <link rel="stylesheet" href="<?= url(
        "vendor/bootstrap/bootstrap.min.css",
    ) ?>">
    <link rel="stylesheet" href="<?= url(
        "vendor/bootstrap-icons/bootstrap-icons.css",
    ) ?>">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/pro.css?v=<?= filemtime(
        __DIR__ . "/../css/pro.css",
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
                <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggle"><i class="bi bi-list"></i></button>
                <h5 class="mb-0 fw-700"><?= $acao === "editar"
                    ? "Editar Time"
                    : ($acao === "novo"
                        ? "Novo Time"
                        : "Times") ?></h5>
            </div>
            <div><?php if (
                $acao !== "listar"
            ): ?><a href="times.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Voltar</a><?php else: ?><a href="times.php?acao=novo" class="btn btn-sm btn-primary"><i class="bi bi-plus-circle"></i> Novo Time</a><?php endif; ?></div>
        </div>
        <div class="admin-page-content">
            <?= flashMsg() ?>
            <?php if ($acao === "novo" || $acao === "editar"): ?>
            <?php if ($erro): ?><div class="alert alert-danger"><?= h(
    $erro,
) ?></div><?php endif; ?>
            <div class="card"><div class="card-body p-4">
                <form method="post" action="times.php" enctype="multipart/form-data">
                    <?= inputCsrf() ?>
                    <input type="hidden" name="acao" value="salvar">
                    <input type="hidden" name="edit_id" value="<?= $time[
                        "id"
                    ] ?? 0 ?>">
                    <input type="hidden" name="escudo_atual" value="<?= h(
                        $time["escudo"] ?? "",
                    ) ?>">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Nome do Time *</label><input type="text" class="form-control" name="nome" required maxlength="100" value="<?= h(
                            $time["nome"] ?? "",
                        ) ?>" placeholder="Ex: Príncipes FC"></div>
                        <div class="col-md-2"><label class="form-label">Sigla *</label><input type="text" class="form-control text-uppercase" name="sigla" required maxlength="10" value="<?= h(
                            $time["sigla"] ?? "",
                        ) ?>" placeholder="PFC" style="font-weight:700;letter-spacing:.1em;"></div>
                        <div class="col-md-4"><label class="form-label">Cidade</label><input type="text" class="form-control" name="cidade" maxlength="100" value="<?= h(
                            $time["cidade"] ?? "",
                        ) ?>" placeholder="Cidade do time"></div>
                        <div class="col-md-3"><label class="form-label">Ano de Fundação</label><input type="number" class="form-control" name="fundacao" min="1900" max="<?= date(
                            "Y",
                        ) ?>" value="<?= h(
    $time["fundacao"] ?? "",
) ?>" placeholder="Ex: 2010"></div>
                        <div class="col-md-3"><label class="form-label">Cor Primária</label><div class="input-group"><input type="color" class="form-control form-control-color" name="cor_primaria" value="<?= h(
                            $time["cor_primaria"] ?? "#003366",
                        ) ?>"><span class="input-group-text">Primária</span></div></div>
                        <div class="col-md-3"><label class="form-label">Cor Secundária</label><div class="input-group"><input type="color" class="form-control form-control-color" name="cor_secundaria" value="<?= h(
                            $time["cor_secundaria"] ?? "#FFFFFF",
                        ) ?>"><span class="input-group-text">Secundária</span></div></div>
                        <div class="col-md-3 d-flex align-items-end"><div class="form-check form-switch mb-1"><input class="form-check-input" type="checkbox" name="ativo" id="ativo" <?= $time[
                            "ativo"
                        ] ?? 1
                            ? "checked"
                            : "" ?>><label class="form-check-label" for="ativo">Time ativo</label></div></div>
                        <div class="col-12">
                            <label class="form-label">Escudo do Time</label>
                            <input type="file" class="form-control" name="escudo" accept="image/*" data-preview="previewEscudo">
                            <?php if (
                                !empty($time["escudo"]) &&
                                file_exists("../img/escudos/" . $time["escudo"])
                            ): ?><div class="mt-2"><img id="previewEscudo" src="../img/escudos/<?= h(
    $time["escudo"],
) ?>" style="width:80px;height:80px;object-fit:contain;border-radius:8px;border:1px solid #e5e7eb;"></div><?php else: ?><img id="previewEscudo" style="width:80px;height:80px;object-fit:contain;border-radius:8px;border:1px solid #e5e7eb;display:none;"><?php endif; ?>
                            <small class="text-muted">PNG transparente recomendado — máx 1MB</small>
                        </div>
                        <div class="col-12 pt-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle"></i> <?= $time
                                ? "Atualizar Time"
                                : "Cadastrar Time" ?></button>
                            <a href="times.php" class="btn btn-outline-secondary ms-2">Cancelar</a>
                        </div>
                    </div>
                </form>
            </div></div>
            <?php else: ?>
            <div class="row g-3">
                <?php if ($lista):
                    foreach ($lista as $t): ?>
                <div class="col-sm-6 col-md-4 col-lg-3">
                    <div class="card h-100 text-center p-3">
                        <div class="mx-auto mb-3" style="width:70px;height:70px;border-radius:10px;overflow:hidden;background:linear-gradient(135deg,<?= h(
                            $t["cor_primaria"],
                        ) ?>,<?= h(
    $t["cor_secundaria"],
) ?>);display:flex;align-items:center;justify-content:center;">
                            <?php if (
                                $t["escudo"] &&
                                file_exists("../img/escudos/" . $t["escudo"])
                            ): ?><img src="../img/escudos/<?= h(
    $t["escudo"],
                            ) ?>" style="width:60px;height:60px;object-fit:contain;"><?php else: ?><span style="font-size:1.1rem;font-weight:900;color:#495057;"><?= h(
    $t["sigla"],
) ?></span><?php endif; ?>
                        </div>
                        <h6 class="fw-800 mb-1"><?= h($t["nome"]) ?></h6>
                        <span class="badge mb-2" style="background:<?= h(
                            $t["cor_primaria"],
                        ) ?>;"><?= h($t["sigla"]) ?></span>
                        <?php if (
                            $t["cidade"]
                        ): ?><p class="text-muted small mb-1"><i class="bi bi-geo-alt"></i> <?= h(
    $t["cidade"],
) ?></p><?php endif; ?>
                        <div class="d-flex justify-content-center gap-2 mb-2">
                            <span class="badge bg-primary"><?= $t["jogos"] ??
                                0 ?> J</span>
                            <span class="badge bg-success"><?= $t["pontos"] ??
                                0 ?> pts</span>
                            <?php if (
                                !$t["ativo"]
                            ): ?><span class="badge bg-secondary">Inativo</span><?php endif; ?>
                        </div>
                        <div class="d-flex gap-2 justify-content-center mt-auto">
                            <a href="times.php?id=<?= $t[
                                "id"
                            ] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                            <a href="jogadores.php?time_id=<?= $t[
                                "id"
                            ] ?>" class="btn btn-sm btn-outline-secondary" title="Ver jogadores"><i class="bi bi-people"></i></a>
                            <form method="post" style="display:inline;">
                    <?= inputCsrf() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= $t[
    "id"
] ?>"><button type="submit" class="btn btn-sm btn-outline-danger" data-confirm="Excluir '<?= h(
    addslashes($t["nome"]),
) ?>'?"><i class="bi bi-trash"></i></button></form>
                        </div>
                    </div>
                </div>
                <?php endforeach;
                else:
                     ?>
                <div class="col-12"><div class="card p-5 text-center text-muted"><i class="bi bi-shield" style="font-size:3rem;"></i><h5 class="mt-3">Nenhum time cadastrado</h5><a href="times.php?acao=novo" class="btn btn-primary btn-sm mt-3 mx-auto" style="max-width:200px;">Cadastrar Time</a></div></div>
                <?php
                endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script src="<?= url("vendor/bootstrap/bootstrap.bundle.min.js") ?>"></script>
<script src="../js/main.js?v=<?= filemtime(__DIR__ . "/../js/main.js") ?>"></script>
</body>
</html>
