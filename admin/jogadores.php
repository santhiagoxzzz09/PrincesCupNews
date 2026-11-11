<?php
/**
 * PRINCES CUP NEWS — admin/jogadores.php
 * CRUD de jogadores vinculados aos times
 */

require_once __DIR__ . "/../includes/config.php";
require_once "../includes/db.php";
require_once "../includes/functions.php";
require_once "../includes/auth.php";
requireAdmin();

$pdo = getDB();
$acao = $_GET["acao"] ?? "listar";
$id = (int) ($_GET["id"] ?? 0);
$timeId = (int) ($_GET["time_id"] ?? 0);
$erro = "";

// Times para select
$times = $pdo
    ->query("SELECT id, nome, sigla FROM times WHERE ativo=1 ORDER BY nome")
    ->fetchAll();

/* ── PROCESSAR ────────────────────────────────────────────────── */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigirCsrf();
    $postAcao = $_POST["acao"] ?? "";

    if ($postAcao === "excluir") {
        $pdo->prepare("UPDATE jogadores SET ativo=0 WHERE id = ?")->execute([
            (int) $_POST["id"],
        ]);
        redirecionar(
            "jogadores.php",
            "Jogador desativado. Histórico preservado.",
        );
    }

    if ($postAcao === "salvar") {
        $tId = (int) ($_POST["time_id"] ?? 0);
        $nome = trim($_POST["nome"] ?? "");
        $apelido = trim($_POST["apelido"] ?? "");
        $numero = strlen($_POST["numero"] ?? "")
            ? (int) $_POST["numero"]
            : null;
        $posicao = $_POST["posicao"] ?? "Atacante";
        $nascimento = trim($_POST["nascimento"] ?? "") ?: null;
        $naturalidade = trim($_POST["naturalidade"] ?? "");
        $ativo = isset($_POST["ativo"]) ? 1 : 0;
        $editId = (int) ($_POST["edit_id"] ?? 0);

        if (!$tId || !$nome) {
            $erro = "Time e nome são obrigatórios.";
        } else {
            // Upload de foto
            $foto = null;
            if ($editId) {
                $atual = $pdo->prepare("SELECT foto FROM jogadores WHERE id=?");
                $atual->execute([$editId]);
                $foto = $atual->fetchColumn() ?: null;
            }
            if (!empty($_FILES["foto"]["name"])) {
                try {
                    $foto = uploadImagem(
                        $_FILES["foto"],
                        "../img/jogadores/",
                        2048,
                    );
                } catch (Exception $e) {
                    $erro = $e->getMessage();
                }
            }

            if (!$erro) {
                if ($editId) {
                    $pdo->prepare(
                        "
                        UPDATE jogadores
                        SET time_id=?, nome=?, apelido=?, numero=?, posicao=?,
                            foto=?, nascimento=?, naturalidade=?, ativo=?
                        WHERE id=?
                    ",
                    )->execute([
                        $tId,
                        $nome,
                        $apelido ?: null,
                        $numero,
                        $posicao,
                        $foto,
                        $nascimento,
                        $naturalidade ?: null,
                        $ativo,
                        $editId,
                    ]);
                    redirecionar(
                        "jogadores.php",
                        "Jogador atualizado com sucesso!",
                    );
                } else {
                    $pdo->prepare(
                        "
                        INSERT INTO jogadores
                            (time_id, nome, apelido, numero, posicao, foto, nascimento, naturalidade, ativo)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ",
                    )->execute([
                        $tId,
                        $nome,
                        $apelido ?: null,
                        $numero,
                        $posicao,
                        $foto,
                        $nascimento,
                        $naturalidade ?: null,
                        $ativo,
                    ]);
                    redirecionar(
                        "jogadores.php",
                        "Jogador cadastrado com sucesso!",
                    );
                }
            }
        }
    }
}

/* ── BUSCAR PARA EDIÇÃO ───────────────────────────────────────── */
$jogador = null;
if ($id) {
    $jogador = $pdo->prepare("SELECT * FROM jogadores WHERE id = ?");
    $jogador->execute([$id]);
    $jogador = $jogador->fetch();
    $acao = $jogador ? "editar" : "listar";
}

if ($erro && ($_POST['acao'] ?? '') === 'salvar') {
    $acao = !empty($_POST['edit_id']) ? 'editar' : 'novo';
    $jogador = ['id'=>(int)($_POST['edit_id']??0),
        'time_id'=>($_POST['time_id'] ?? ''),
        'nome'=>($_POST['nome'] ?? ''),
        'apelido'=>($_POST['apelido'] ?? ''),
        'numero'=>(($_POST['numero'] ?? '') === '' ? null : (int)$_POST['numero']),
        'posicao'=>($_POST['posicao'] ?? ''),
        'nascimento'=>($_POST['nascimento'] ?? ''),
        'naturalidade'=>($_POST['naturalidade'] ?? ''),
        'ativo'=>(isset($_POST['ativo']) ? 1 : 0),
        'foto'=>$foto ?? null];
}

// Listagem (com filtro por time)
$whereTime = $timeId ? "WHERE j.time_id = $timeId" : "";
$lista = $pdo
    ->query(
        "
    SELECT j.*, t.nome AS time_nome, t.sigla
    FROM jogadores j
    JOIN times t ON t.id = j.time_id
    $whereTime
    ORDER BY t.nome ASC, j.posicao ASC, j.nome ASC
",
    )
    ->fetchAll();

// Agrupar por time
$porTime = [];
foreach ($lista as $jog) {
    $porTime[$jog["time_nome"]][] = $jog;
}

$posicoes = ["Goleiro", "Zagueiro", "Lateral", "Volante", "Meia", "Atacante"];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jogadores | Admin Princes Cup</title>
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

        <!-- Topbar -->
        <div class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggle">
                    <i class="bi bi-list"></i>
                </button>
                <h5 class="mb-0 fw-700">
                    <?php if ($acao === "editar") {
                        echo "Editar Jogador";
                    } elseif ($acao === "novo") {
                        echo "Novo Jogador";
                    } else {
                        echo "Jogadores";
                    } ?>
                </h5>
            </div>
            <div class="d-flex gap-2">
                <?php if ($acao !== "listar"): ?>
                    <a href="jogadores.php" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Voltar
                    </a>
                <?php else: ?>
                    <a href="jogadores.php?acao=novo" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-circle"></i> Novo Jogador
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="admin-page-content">
            <?= flashMsg() ?>

            <?php if ($acao === "novo" || $acao === "editar"): ?>
            <!-- ── FORMULÁRIO ──────────────────────────────── -->
            <?php if ($erro): ?>
                <div class="alert alert-danger"><?= h($erro) ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-body p-4">
                    <form method="post" action="jogadores.php" enctype="multipart/form-data">
                    <?= inputCsrf() ?>
                        <input type="hidden" name="acao"      value="salvar">
                        <input type="hidden" name="edit_id"   value="<?= $jogador[
                            "id"
                        ] ?? 0 ?>">
                        <input type="hidden" name="foto_atual" value="<?= h(
                            $jogador["foto"] ?? "",
                        ) ?>">

                        <div class="row g-3">
                            <!-- Time -->
                            <div class="col-md-6">
                                <label class="form-label">Time *</label>
                                <select class="form-select" name="time_id" required>
                                    <option value="">Selecione o time...</option>
                                    <?php foreach ($times as $t): ?>
                                        <option value="<?= $t["id"] ?>"
                                            <?= ($jogador["time_id"] ??
                                                $timeId) ==
                                            $t["id"]
                                                ? "selected"
                                                : "" ?>>
                                            <?= h($t["nome"]) ?> (<?= h(
     $t["sigla"],
 ) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Posição -->
                            <div class="col-md-3">
                                <label class="form-label">Posição *</label>
                                <select class="form-select" name="posicao" required>
                                    <?php foreach ($posicoes as $pos): ?>
                                        <option value="<?= $pos ?>"
                                            <?= ($jogador["posicao"] ??
                                                "Atacante") ===
                                            $pos
                                                ? "selected"
                                                : "" ?>>
                                            <?= $pos ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Número -->
                            <div class="col-md-3">
                                <label class="form-label">Número da Camisa</label>
                                <input type="number" class="form-control" name="numero"
                                       min="1" max="99"
                                       value="<?= $jogador["numero"] ?? "" ?>"
                                       placeholder="Ex: 9">
                            </div>

                            <!-- Nome -->
                            <div class="col-md-6">
                                <label class="form-label">Nome Completo *</label>
                                <input type="text" class="form-control" name="nome" required maxlength="100"
                                       value="<?= h($jogador["nome"] ?? "") ?>"
                                       placeholder="Nome completo do jogador">
                            </div>

                            <!-- Apelido -->
                            <div class="col-md-6">
                                <label class="form-label">Apelido</label>
                                <input type="text" class="form-control" name="apelido" maxlength="60"
                                       value="<?= h(
                                           $jogador["apelido"] ?? "",
                                       ) ?>"
                                       placeholder="Como é chamado em campo">
                            </div>

                            <!-- Nascimento -->
                            <div class="col-md-4">
                                <label class="form-label">Data de Nascimento</label>
                                <input type="date" class="form-control" name="nascimento"
                                       value="<?= h(
                                           $jogador["nascimento"] ?? "",
                                       ) ?>">
                            </div>

                            <!-- Naturalidade -->
                            <div class="col-md-4">
                                <label class="form-label">Naturalidade</label>
                                <input type="text" class="form-control" name="naturalidade" maxlength="100"
                                       value="<?= h(
                                           $jogador["naturalidade"] ?? "",
                                       ) ?>"
                                       placeholder="Cidade/Estado">
                            </div>

                            <!-- Ativo -->
                            <div class="col-md-4 d-flex align-items-end">
                                <div class="form-check form-switch mb-1">
                                    <input class="form-check-input" type="checkbox" name="ativo" id="ativoJog"
                                           <?= $jogador["ativo"] ?? 1
                                               ? "checked"
                                               : "" ?>>
                                    <label class="form-check-label" for="ativoJog">Jogador ativo</label>
                                </div>
                            </div>

                            <!-- Foto -->
                            <div class="col-12">
                                <label class="form-label">Foto do Jogador</label>
                                <input type="file" class="form-control" name="foto"
                                       accept="image/*" data-preview="previewFoto">
                                <?php if (
                                    !empty($jogador["foto"]) &&
                                    file_exists("../img/" . $jogador["foto"])
                                ): ?>
                                    <div class="mt-2">
                                        <img id="previewFoto" src="../img/<?= h(
                                            $jogador["foto"],
                                        ) ?>"
                                             style="width:80px;height:80px;object-fit:cover;border-radius:50%;border:2px solid var(--borda);">
                                    </div>
                                <?php else: ?>
                                    <img id="previewFoto" style="width:80px;height:80px;object-fit:cover;border-radius:50%;display:none;">
                                <?php endif; ?>
                                <small class="text-muted">JPG ou PNG — máximo 2MB</small>
                            </div>

                            <div class="col-12 pt-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-check-circle"></i>
                                    <?= $jogador
                                        ? "Atualizar Jogador"
                                        : "Cadastrar Jogador" ?>
                                </button>
                                <a href="jogadores.php" class="btn btn-outline-secondary ms-2">Cancelar</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <?php else: ?>
            <!-- ── LISTAGEM ───────────────────────────────────── -->

            <!-- Filtro por time -->
            <?php
            $timeFiltroNome = "Todas as equipes";
            foreach ($times as $timeFiltro) {
                if ($timeId === (int) $timeFiltro["id"]) {
                    $timeFiltroNome = $timeFiltro["nome"];
                    break;
                }
            }
            ?>
            <nav class="admin-table-filters mb-4" aria-label="Filtrar jogadores por equipe">
                <div class="admin-table-filters-heading">
                    <span class="admin-table-filters-icon"><i class="bi bi-funnel"></i></span>
                    <span class="admin-table-filters-label">Filtrar jogadores<span>Escolha uma equipe para refinar a lista</span></span>
                    <span class="admin-table-filters-current"><?= h($timeFiltroNome) ?></span>
                </div>
                <div class="admin-table-filter-options">
                <a href="jogadores.php" class="admin-table-filter-option <?= !$timeId
                    ? "ativo"
                    : "" ?>" <?= !$timeId ? 'aria-current="page"' : "" ?>>
                    Todos os times
                </a>
                <?php foreach ($times as $t): ?>
                    <a href="jogadores.php?time_id=<?= $t["id"] ?>"
                       class="admin-table-filter-option <?= $timeId === (int) $t["id"]
                           ? "ativo"
                           : "" ?>" <?= $timeId === (int) $t["id"] ? 'aria-current="page"' : "" ?>>
                        <?= h($t["sigla"]) ?>
                    </a>
                <?php endforeach; ?>
                </div>
            </nav>

            <?php if ($porTime): ?>
                <?php foreach ($porTime as $nomeTime => $jogadores): ?>
                    <div class="mb-4">
                        <!-- Cabeçalho do time -->
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <h6 class="fw-800 mb-0 text-azul"><?= h(
                                $nomeTime,
                            ) ?></h6>
                            <div style="flex:1;height:1px;background:var(--borda);"></div>
                            <span class="badge bg-primary"><?= count(
                                $jogadores,
                            ) ?> jogadores</span>
                        </div>

                        <div class="card" style="overflow:hidden;">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0 admin-players-table" style="font-size:.88rem;">
                                    <thead style="background:rgba(26,39,68,.07);">
                                        <tr>
                                            <th class="px-3 py-2" style="width:44px;">#</th>
                                            <th class="py-2">Jogador</th>
                                            <th class="py-2 d-none d-md-table-cell">Posição</th>
                                            <th class="py-2 d-none d-lg-table-cell">Nascimento</th>
                                            <th class="py-2 text-center">Status</th>
                                            <th class="py-2 text-center">Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($jogadores as $jog): ?>
                                            <tr>
                                                <td class="px-3 py-2">
                                                    <span style="font-weight:800;color:var(--azul);">
                                                        <?= $jog["numero"]
                                                            ? $jog["numero"]
                                                            : "—" ?>
                                                    </span>
                                                </td>
                                                <td class="py-2">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <!-- Avatar -->
                                                        <?php if (
                                                            $jog["foto"] &&
                                                            file_exists(
                                                                "../img/" .
                                                                    $jog[
                                                                        "foto"
                                                                    ],
                                                            )
                                                        ): ?>
                                                            <img src="../img/<?= h(
                                                                $jog["foto"],
                                                            ) ?>"
                                                                 style="width:34px;height:34px;border-radius:50%;object-fit:cover;flex-shrink:0;">
                                                        <?php else: ?>
                                                            <div style="width:34px;height:34px;border-radius:50%;
                                                                        background:var(--azul);color:#fff;
                                                                        display:flex;align-items:center;justify-content:center;
                                                                        font-weight:800;font-size:.78rem;flex-shrink:0;">
                                                                <?= strtoupper(
                                                                    substr(
                                                                        $jog[
                                                                            "nome"
                                                                        ],
                                                                        0,
                                                                        2,
                                                                    ),
                                                                ) ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        <div>
                                                            <div class="fw-700"><?= h(
                                                                $jog[
                                                                    "apelido"
                                                                ] ?:
                                                                $jog["nome"],
                                                            ) ?></div>
                                                            <?php if (
                                                                $jog["apelido"]
                                                            ): ?>
                                                                <div class="text-muted" style="font-size:.75rem;"><?= h(
                                                                    $jog[
                                                                        "nome"
                                                                    ],
                                                                ) ?></div>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="py-2 d-none d-md-table-cell">
                                                    <span class="badge player-position-badge"><?= h(
    $jog["posicao"],
) ?></span>
                                                </td>
                                                <td class="py-2 d-none d-lg-table-cell text-muted" style="font-size:.8rem;">
                                                    <?= $jog["nascimento"]
                                                        ? dataFormatada(
                                                            $jog["nascimento"],
                                                        )
                                                        : "—" ?>
                                                </td>
                                                <td class="py-2 text-center">
                                                    <?php if ($jog["ativo"]): ?>
                                                        <span class="badge bg-success">Ativo</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">Inativo</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="py-2 text-center">
                                                    <a href="jogadores.php?id=<?= $jog[
                                                        "id"
                                                    ] ?>"
                                                       class="btn btn-xs btn-outline-primary me-1"
                                                       style="padding:3px 8px;font-size:.72rem;">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <form method="post" style="display:inline;">
                    <?= inputCsrf() ?>
                                                        <input type="hidden" name="acao" value="excluir">
                                                        <input type="hidden" name="id"   value="<?= $jog[
                                                            "id"
                                                        ] ?>">
                                                        <button type="submit"
                                                                class="btn btn-xs btn-outline-danger"
                                                                style="padding:3px 8px;font-size:.72rem;"
                                                                data-confirm="Excluir jogador '<?= h(
                                                                    addslashes(
                                                                        $jog[
                                                                            "nome"
                                                                        ],
                                                                    ),
                                                                ) ?>'?">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="card p-5 text-center text-muted">
                    <i class="bi bi-people" style="font-size:3rem;"></i>
                    <h5 class="mt-3">Nenhum jogador cadastrado</h5>
                    <a href="jogadores.php?acao=novo" class="btn btn-primary btn-sm mt-3 mx-auto" style="max-width:200px;">
                        Cadastrar Jogador
                    </a>
                </div>
            <?php endif; ?>

            <?php endif; ?>
        </div>
    </div>
</div>
<script src="<?= url("vendor/bootstrap/bootstrap.bundle.min.js") ?>"></script>
<script src="../js/main.js?v=<?= filemtime(__DIR__ . "/../js/main.js") ?>"></script>
</body>
</html>
