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
    ->query("SELECT id, nome, sigla, escudo, cor_primaria, cor_secundaria FROM times WHERE ativo=1 ORDER BY nome")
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
    <meta name="robots" content="noindex, nofollow">
    <title>Jogadores | Admin Princes Cup</title>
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

        <!-- Topbar -->
        <div class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggle" aria-label="Abrir menu">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="h5 mb-0 fw-700">
                    <?php if ($acao === "editar") {
                        echo "Editar Jogador";
                    } elseif ($acao === "novo") {
                        echo "Novo jogador";
                    } else {
                        echo "Jogadores";
                    } ?>
                </h1>
            </div>
            <div class="d-flex gap-2">
                <?php if ($acao !== "listar"): ?>
                    <a href="jogadores.php" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Voltar
                    </a>
                <?php else: ?>
                    <a href="jogadores.php?acao=novo" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-circle"></i> Novo jogador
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

            <?php
            $jTimeSel = (int) ($jogador["time_id"] ?? $timeId ?? 0);
            $jPos = $jogador["posicao"] ?? "Atacante";
            $jFoto = caminhoFotoJogador($jogador["foto"] ?? null);
            $jNome = $jogador["nome"] ?? ""; $jApelido = $jogador["apelido"] ?? ""; $jNum = $jogador["numero"] ?? "";
            $jTime = null; foreach ($times as $t) if ((int) $t["id"] === $jTimeSel) $jTime = $t;
            $iniciais = function (string $n): string { $p = preg_split('/\s+/', trim($n)); return mb_strtoupper(mb_substr($p[0] ?? "", 0, 1) . (count($p) > 1 ? mb_substr(end($p), 0, 1) : "")); };
            ?>
            <div class="fx-wrap" data-fx-form="jogador">
                <form method="post" action="jogadores.php" enctype="multipart/form-data" class="fx-form" id="fxForm">
                    <?= inputCsrf() ?>
                    <input type="hidden" name="acao" value="salvar">
                    <input type="hidden" name="edit_id" value="<?= $jogador["id"] ?? 0 ?>">
                    <input type="hidden" name="foto_atual" value="<?= h($jogador["foto"] ?? "") ?>">

                    <section class="fx-card">
                        <header class="fx-head"><span class="fx-ico"><i class="bi bi-shield-fill" aria-hidden="true"></i></span><div><h2>Time e posição</h2><p>Em qual elenco o jogador entra e onde ele joga.</p></div></header>
                        <div class="row g-3">
                            <div class="col-md-8"><label class="form-label" for="fxTime">Time <span class="fx-req">*</span></label>
                                <select class="form-select" id="fxTime" name="time_id" required data-fx-time="prev">
                                    <option value="">Selecione o time…</option>
                                    <?php foreach ($times as $t): ?><option value="<?= $t["id"] ?>"<?= atributosTimeOpcao($t) ?> <?= $jTimeSel === (int) $t["id"] ? "selected" : "" ?>><?= h($t["nome"]) ?> (<?= h($t["sigla"]) ?>)</option><?php endforeach; ?>
                                </select></div>
                            <div class="col-md-4"><label class="form-label" for="fxNum">Número da camisa</label><input type="number" class="form-control fx-numero" id="fxNum" name="numero" min="1" max="99" value="<?= h((string) $jNum) ?>" placeholder="Ex.: 9" data-fx-campo="numero"></div>
                            <div class="col-12"><span class="form-label d-block">Posição <span class="fx-req">*</span></span>
                                <div class="fx-segment" role="radiogroup" aria-label="Posição">
                                    <?php foreach ($posicoes as $pos): ?><label><input type="radio" name="posicao" value="<?= h($pos) ?>" required data-fx-campo="posicao" <?= $jPos === $pos ? "checked" : "" ?>><span><?= h($pos) ?></span></label><?php endforeach; ?>
                                </div></div>
                        </div>
                    </section>

                    <section class="fx-card">
                        <header class="fx-head"><span class="fx-ico"><i class="bi bi-person-fill" aria-hidden="true"></i></span><div><h2>Dados do jogador</h2><p>O apelido é o nome que aparece nos lances e nas estatísticas.</p></div></header>
                        <div class="row g-3">
                            <div class="col-md-7"><label class="form-label" for="fxNome">Nome completo <span class="fx-req">*</span></label><input type="text" class="form-control" id="fxNome" name="nome" required maxlength="100" value="<?= h($jNome) ?>" placeholder="Ex.: Carlos Eduardo Silva" data-fx-campo="nome" autocomplete="off"></div>
                            <div class="col-md-5"><label class="form-label" for="fxApelido">Apelido</label><input type="text" class="form-control" id="fxApelido" name="apelido" maxlength="60" value="<?= h($jApelido) ?>" placeholder="Ex.: Cadu" data-fx-campo="apelido" autocomplete="off"></div>
                            <div class="col-md-5"><label class="form-label" for="fxNasc">Data de nascimento</label><input type="date" class="form-control" id="fxNasc" name="nascimento" value="<?= h($jogador["nascimento"] ?? "") ?>" max="<?= date("Y-m-d") ?>" data-fx-campo="nascimento"></div>
                            <div class="col-md-7"><label class="form-label" for="fxNat">Naturalidade</label><input type="text" class="form-control" id="fxNat" name="naturalidade" maxlength="100" value="<?= h($jogador["naturalidade"] ?? "") ?>" placeholder="Ex.: Criciúma/SC" data-fx-campo="naturalidade"></div>
                        </div>
                    </section>

                    <section class="fx-card">
                        <header class="fx-head"><span class="fx-ico"><i class="bi bi-camera-fill" aria-hidden="true"></i></span><div><h2>Foto</h2><p>Foto de rosto, de preferência quadrada. JPG ou PNG, até 2 MB.</p></div></header>
                        <label class="fx-drop fx-drop-redonda<?= $jFoto ? " tem-imagem" : "" ?>" data-fx-drop data-fx-max="2097152">
                            <input type="file" name="foto" accept="image/png,image/jpeg,image/webp" class="visually-hidden">
                            <span class="fx-drop-img"><img src="<?= h($jFoto ?: "") ?>" alt="" data-fx-drop-img<?= $jFoto ? "" : " hidden" ?>><i class="bi bi-person-bounding-box" aria-hidden="true"<?= $jFoto ? " hidden" : "" ?>></i></span>
                            <span class="fx-drop-txt"><b data-fx-drop-nome><?= $jFoto ? "Foto atual" : "Clique para escolher a foto" ?></b><small data-fx-drop-ajuda>ou arraste a imagem até aqui</small></span>
                        </label>
                    </section>

                    <section class="fx-card fx-card-row">
                        <div class="form-check form-switch fx-switch"><input class="form-check-input" type="checkbox" role="switch" name="ativo" id="ativoJog" <?= ($jogador["ativo"] ?? 1) ? "checked" : "" ?>><label class="form-check-label" for="ativoJog"><b>Jogador ativo</b><small>Só jogadores ativos aparecem na súmula para marcar gols e cartões.</small></label></div>
                    </section>

                    <div class="fx-actions">
                        <a href="jogadores.php" class="btn btn-outline-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle" aria-hidden="true"></i> <?= $jogador ? "Salvar alterações" : "Cadastrar jogador" ?></button>
                    </div>
                </form>

                <aside class="fx-preview" aria-label="Prévia do jogador">
                    <span class="fx-preview-label"><i class="bi bi-eye" aria-hidden="true"></i> Prévia</span>
                    <div class="fx-player" data-fx-cores<?php if ($jTime): ?> data-fx-c1="<?= h($jTime["cor_primaria"] ?? "") ?>" data-fx-c2="<?= h($jTime["cor_secundaria"] ?? "") ?>"<?php endif; ?>>
                        <div class="fx-player-topo">
                            <span class="fx-player-num" data-fx-prev="numero" data-fx-vazio="–"><?= h((string) ($jNum ?: "–")) ?></span>
                            <div class="fx-player-foto"><img src="<?= h($jFoto ?: "") ?>" alt="" data-fx-prev-foto<?= $jFoto ? "" : " hidden" ?>><span data-fx-iniciais<?= $jFoto ? " hidden" : "" ?>><?= h($iniciais($jApelido ?: $jNome) ?: "?") ?></span></div>
                        </div>
                        <h3 data-fx-prev="apelido|nome" data-fx-vazio="Nome do jogador"><?= h($jApelido ?: ($jNome ?: "Nome do jogador")) ?></h3>
                        <p class="fx-player-nome" data-fx-prev="nome" data-fx-vazio=""><?= h($jApelido ? $jNome : "") ?></p>
                        <span class="fx-chip" data-fx-prev="posicao"><?= h($jPos) ?></span>
                        <div class="fx-player-time"><span class="fx-mini-escudo"><img src="<?= h($jTime ? urlEscudo($jTime["escudo"]) : "") ?>" alt="" data-fx-prev-time-escudo<?= ($jTime && urlEscudo($jTime["escudo"])) ? "" : " hidden" ?>></span><span data-fx-prev-time="nome"><?= h($jTime["nome"] ?? "Sem time") ?></span></div>
                        <ul class="fx-team-info">
                            <li><i class="bi bi-geo-alt" aria-hidden="true"></i> <span data-fx-prev="naturalidade" data-fx-vazio="Naturalidade não informada"><?= h(($jogador["naturalidade"] ?? "") ?: "Naturalidade não informada") ?></span></li>
                            <li><i class="bi bi-cake2" aria-hidden="true"></i> <span data-fx-prev="nascimento" data-fx-vazio="Idade não informada" data-fx-tipo="idade">Idade não informada</span></li>
                        </ul>
                    </div>
                    <p class="fx-preview-nota">É assim que o jogador aparece no elenco do time.</p>
                </aside>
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
                                                        <?php if ($fotoLista = caminhoFotoJogador($jog["foto"] ?? null)): ?>
                                                            <img src="<?= h($fotoLista) ?>" alt=""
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
<script src="../js/admin-formularios.js?v=<?= filemtime(__DIR__ . "/../js/admin-formularios.js") ?>"></script>
</body>
</html>
