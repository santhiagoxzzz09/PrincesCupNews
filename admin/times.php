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
    <meta name="robots" content="noindex, nofollow">
    <title>Times | Admin</title>
    <link rel="stylesheet" href="<?= url(
        "vendor/bootstrap/bootstrap.min.css",
    ) ?>">
    <link rel="stylesheet" href="<?= url(
        "vendor/bootstrap-icons/bootstrap-icons.css",
    ) ?>">
    <link rel="stylesheet" href="<?= h(estilo("style.css")) ?>">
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
                <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggle" aria-label="Abrir menu"><i class="bi bi-list"></i></button>
                <h1 class="h5 mb-0 fw-700"><?= $acao === "editar"
                    ? "Editar Time"
                    : ($acao === "novo"
                        ? "Novo time"
                        : "Times") ?></h1>
            </div>
            <div><?php if (
                $acao !== "listar"
            ): ?><a href="times.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Voltar</a><?php else: ?><a href="times.php?acao=novo" class="btn btn-sm btn-primary"><i class="bi bi-plus-circle"></i> Novo time</a><?php endif; ?></div>
        </div>
        <div class="admin-page-content">
            <?= flashMsg() ?>
            <?php if ($acao === "novo" || $acao === "editar"): ?>
            <?php if ($erro): ?><div class="alert alert-danger"><?= h(
    $erro,
) ?></div><?php endif; ?>
            <?php
            $tNome = $time["nome"] ?? ""; $tSigla = $time["sigla"] ?? ""; $tCor1 = $time["cor_primaria"] ?? "#003366"; $tCor2 = $time["cor_secundaria"] ?? "#FFFFFF";
            $tEscudo = urlEscudo($time["escudo"] ?? null);
            ?>
            <div class="fx-wrap" data-fx-form="time">
                <form method="post" action="times.php" enctype="multipart/form-data" class="fx-form" id="fxForm">
                    <?= inputCsrf() ?>
                    <input type="hidden" name="acao" value="salvar">
                    <input type="hidden" name="edit_id" value="<?= $time["id"] ?? 0 ?>">
                    <input type="hidden" name="escudo_atual" value="<?= h($time["escudo"] ?? "") ?>">

                    <section class="fx-card">
                        <header class="fx-head"><span class="fx-ico"><i class="bi bi-shield-fill" aria-hidden="true"></i></span><div><h2>Identificação</h2><p>Como o time aparece na tabela, nos jogos e nas notícias.</p></div></header>
                        <div class="row g-3">
                            <div class="col-md-8"><label class="form-label" for="fxNome">Nome do time <span class="fx-req">*</span></label><input type="text" class="form-control" id="fxNome" name="nome" required maxlength="100" value="<?= h($tNome) ?>" placeholder="Ex.: Príncipes FC" data-fx-campo="nome" autocomplete="off"></div>
                            <div class="col-md-4"><label class="form-label" for="fxSigla">Sigla <span class="fx-req">*</span></label><input type="text" class="form-control fx-sigla" id="fxSigla" name="sigla" required maxlength="10" value="<?= h($tSigla) ?>" placeholder="PFC" data-fx-campo="sigla" data-fx-sigla-auto="<?= $tSigla === "" ? "1" : "" ?>" autocomplete="off"><small class="fx-hint">Sugerida a partir do nome. Até 10 letras.</small></div>
                            <div class="col-md-8"><label class="form-label" for="fxCidade">Cidade</label><input type="text" class="form-control" id="fxCidade" name="cidade" maxlength="100" value="<?= h($time["cidade"] ?? "") ?>" placeholder="Ex.: Criciúma" data-fx-campo="cidade"></div>
                            <div class="col-md-4"><label class="form-label" for="fxFund">Ano de fundação</label><input type="number" class="form-control" id="fxFund" name="fundacao" min="1900" max="<?= date("Y") ?>" value="<?= h($time["fundacao"] ?? "") ?>" placeholder="Ex.: 2010" data-fx-campo="fundacao"></div>
                        </div>
                    </section>

                    <section class="fx-card">
                        <header class="fx-head"><span class="fx-ico"><i class="bi bi-palette-fill" aria-hidden="true"></i></span><div><h2>Cores do uniforme</h2><p>Usadas no cartão do time e nos placares. Clique no quadrado para escolher.</p></div></header>
                        <div class="fx-cores">
                            <label class="fx-cor"><input type="color" name="cor_primaria" value="<?= h($tCor1) ?>" data-fx-cor="1"><span class="fx-cor-amostra" aria-hidden="true"></span><span><b>Cor principal</b><code data-fx-hex="1"><?= h(strtoupper($tCor1)) ?></code></span></label>
                            <label class="fx-cor"><input type="color" name="cor_secundaria" value="<?= h($tCor2) ?>" data-fx-cor="2"><span class="fx-cor-amostra" aria-hidden="true"></span><span><b>Cor secundária</b><code data-fx-hex="2"><?= h(strtoupper($tCor2)) ?></code></span></label>
                        </div>
                    </section>

                    <section class="fx-card">
                        <header class="fx-head"><span class="fx-ico"><i class="bi bi-image-fill" aria-hidden="true"></i></span><div><h2>Escudo</h2><p>PNG com fundo transparente fica melhor. Até 1 MB.</p></div></header>
                        <label class="fx-drop<?= $tEscudo ? " tem-imagem" : "" ?>" data-fx-drop data-fx-max="1048576">
                            <input type="file" name="escudo" accept="image/png,image/jpeg,image/webp" class="visually-hidden">
                            <span class="fx-drop-img"><img src="<?= h($tEscudo) ?>" alt="" data-fx-drop-img<?= $tEscudo ? "" : " hidden" ?>><i class="bi bi-cloud-arrow-up" aria-hidden="true"<?= $tEscudo ? " hidden" : "" ?>></i></span>
                            <span class="fx-drop-txt"><b data-fx-drop-nome><?= $tEscudo ? "Escudo atual" : "Clique para escolher o escudo" ?></b><small data-fx-drop-ajuda>ou arraste a imagem até aqui</small></span>
                        </label>
                    </section>

                    <section class="fx-card fx-card-row">
                        <div class="form-check form-switch fx-switch"><input class="form-check-input" type="checkbox" role="switch" name="ativo" id="ativo" <?= ($time["ativo"] ?? 1) ? "checked" : "" ?>><label class="form-check-label" for="ativo"><b>Time ativo</b><small>Times inativos somem das listas de jogos e da classificação.</small></label></div>
                    </section>

                    <div class="fx-actions">
                        <a href="times.php" class="btn btn-outline-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle" aria-hidden="true"></i> <?= $time ? "Salvar alterações" : "Cadastrar time" ?></button>
                    </div>
                </form>

                <aside class="fx-preview" aria-label="Prévia do time">
                    <span class="fx-preview-label"><i class="bi bi-eye" aria-hidden="true"></i> Prévia</span>
                    <div class="fx-team" data-fx-cores>
                        <div class="fx-team-faixa"></div>
                        <div class="fx-team-escudo"><img src="<?= h($tEscudo) ?>" alt="" data-fx-prev-escudo<?= $tEscudo ? "" : " hidden" ?>><span data-fx-prev="sigla" data-fx-vazio="?"<?= $tEscudo ? " hidden" : "" ?>><?= h($tSigla ?: "?") ?></span></div>
                        <h3 data-fx-prev="nome" data-fx-vazio="Nome do time"><?= h($tNome ?: "Nome do time") ?></h3>
                        <span class="fx-chip" data-fx-prev="sigla" data-fx-vazio="SIGLA"><?= h($tSigla ?: "SIGLA") ?></span>
                        <ul class="fx-team-info">
                            <li><i class="bi bi-geo-alt" aria-hidden="true"></i> <span data-fx-prev="cidade" data-fx-vazio="Cidade não informada"><?= h(($time["cidade"] ?? "") ?: "Cidade não informada") ?></span></li>
                            <li><i class="bi bi-calendar3" aria-hidden="true"></i> <span data-fx-prev="fundacao" data-fx-vazio="Fundação não informada" data-fx-prefixo="Fundado em "><?= !empty($time["fundacao"]) ? "Fundado em " . h($time["fundacao"]) : "Fundação não informada" ?></span></li>
                        </ul>
                    </div>
                    <p class="fx-preview-nota">É assim que o time aparece para o torcedor.</p>
                </aside>
            </div>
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
                            ) ?>" alt="Escudo do <?= h($t["nome"]) ?>" width="60" height="60" loading="lazy" style="width:60px;height:60px;object-fit:contain;"><?php else: ?><span style="font-size:1.1rem;font-weight:900;color:#495057;"><?= h(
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
                <div class="col-12"><div class="card p-5 text-center text-muted"><i class="bi bi-shield" style="font-size:3rem;"></i><h5 class="mt-3">Nenhum time cadastrado</h5><a href="times.php?acao=novo" class="btn btn-primary btn-sm mt-3 mx-auto" style="max-width:200px;">Cadastrar time</a></div></div>
                <?php
                endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script src="<?= url("vendor/bootstrap/bootstrap.bundle.min.js") ?>"></script>
<script src="../js/main.js?v=<?= filemtime(__DIR__ . "/../js/main.js") ?>"></script>
<script src="../js/admin-formularios.js?v=<?= filemtime(__DIR__ . "/../js/admin-formularios.js") ?>"></script>
</body>
</html>
