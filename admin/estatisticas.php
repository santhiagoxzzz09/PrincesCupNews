<?php
/**
 * PRINCES CUP NEWS — admin/estatisticas.php
 * Cadastro de gols, assistências e cartões por jogo
 */

require_once __DIR__ . "/../includes/config.php";
require_once "../includes/db.php";
require_once "../includes/functions.php";
require_once __DIR__ . "/../includes/icones-esporte.php";
require_once "../includes/auth.php";
requireAdmin();
if (
    $_SERVER["REQUEST_METHOD"] !== "POST" &&
    in_array($_GET["aba"] ?? "", ["gols", "assistencias"], true)
) {
    header("Location: sumula.php");
    exit;
}

$pdo = getDB();
$aba = "cartoes";
$erro = "";

// Dados para selects
$jogos = $pdo
    ->query(
        "
    SELECT j.id, j.rodada, j.data_hora,
           tc.sigla AS sigla_casa, tf.sigla AS sigla_fora
    FROM jogos j
    JOIN times tc ON tc.id = j.time_casa_id
    JOIN times tf ON tf.id = j.time_fora_id
    WHERE j.status = 'finalizado'
    ORDER BY j.data_hora DESC
",
    )
    ->fetchAll();

$jogadores = $pdo
    ->query(
        "
    SELECT jog.id, jog.nome, jog.apelido, t.nome AS time_nome, t.id AS time_id
    FROM jogadores jog
    JOIN times t ON t.id = jog.time_id
    WHERE jog.ativo = 1
    ORDER BY t.nome, jog.nome
",
    )
    ->fetchAll();

/* ── PROCESSAR ────────────────────────────────────────────────── */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigirCsrf();
    $postAcao = $_POST["acao"] ?? "";

    // Excluir registro de qualquer tabela
    if ($postAcao === "excluir_gol") {
        $pdo->prepare("DELETE FROM artilheiros WHERE id=?")->execute([
            (int) $_POST["id"],
        ]);
        redirecionar("estatisticas.php#gols", "Registro removido!");
    }
    if ($postAcao === "excluir_assist") {
        $pdo->prepare("DELETE FROM assistencias WHERE id=?")->execute([
            (int) $_POST["id"],
        ]);
        redirecionar("estatisticas.php#assistencias", "Registro removido!");
    }
    if ($postAcao === "excluir_cartao") {
        $pdo->prepare("DELETE FROM cartoes WHERE id=?")->execute([
            (int) $_POST["id"],
        ]);
        redirecionar("estatisticas.php#cartoes", "Registro removido!");
    }

    if (
        in_array(
            $postAcao,
            ["salvar_gol", "salvar_assist", "salvar_cartao"],
            true,
        )
    ) {
        try {
            salvarEstatistica($pdo, $postAcao, $_POST);
            $destino = [
                "salvar_gol" => "#gols",
                "salvar_assist" => "#assistencias",
                "salvar_cartao" => "#cartoes",
            ][$postAcao];
            redirecionar(
                "estatisticas.php" . $destino,
                "Registro salvo e validado com a partida.",
            );
        } catch (InvalidArgumentException $e) {
            $erro = $e->getMessage();
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $erro = "Não foi possível salvar o registro. Tente novamente.";
        }
    }
}

// Listagem por aba
$listaGols = $pdo
    ->query(
        "
    SELECT a.*, jog.nome AS jog_nome, jog.apelido, t.nome AS time_nome,
           j.rodada, tc.sigla AS sigla_casa, tf.sigla AS sigla_fora
    FROM artilheiros a
    JOIN jogadores jog ON jog.id = a.jogador_id
    JOIN times t       ON t.id   = a.time_id
    LEFT JOIN jogos j  ON j.id   = a.jogo_id
    LEFT JOIN times tc ON tc.id  = j.time_casa_id
    LEFT JOIN times tf ON tf.id  = j.time_fora_id
    ORDER BY a.criado_em DESC
",
    )
    ->fetchAll();

$listaAssist = $pdo
    ->query(
        "
    SELECT a.*, jog.nome AS jog_nome, jog.apelido, t.nome AS time_nome,
           j.rodada, tc.sigla AS sigla_casa, tf.sigla AS sigla_fora
    FROM assistencias a
    JOIN jogadores jog ON jog.id = a.jogador_id
    JOIN times t       ON t.id   = a.time_id
    LEFT JOIN jogos j  ON j.id   = a.jogo_id
    LEFT JOIN times tc ON tc.id  = j.time_casa_id
    LEFT JOIN times tf ON tf.id  = j.time_fora_id
    ORDER BY a.criado_em DESC
",
    )
    ->fetchAll();

$listaCartoes = $pdo
    ->query(
        "
    SELECT c.*, jog.nome AS jog_nome, jog.apelido, t.nome AS time_nome,
           j.rodada, tc.sigla AS sigla_casa, tf.sigla AS sigla_fora
    FROM cartoes c
    JOIN jogadores jog ON jog.id = c.jogador_id
    JOIN times t       ON t.id   = c.time_id
    LEFT JOIN jogos j  ON j.id   = c.jogo_id
    LEFT JOIN times tc ON tc.id  = j.time_casa_id
    LEFT JOIN times tf ON tf.id  = j.time_fora_id
    ORDER BY c.criado_em DESC
",
    )
    ->fetchAll();
$totalAmarelos = count(array_filter(
    $listaCartoes,
    fn($cartao) => $cartao["tipo"] === "amarelo",
));
$totalVermelhos = count(array_filter(
    $listaCartoes,
    fn($cartao) => $cartao["tipo"] === "vermelho",
));
$totalSegundosAmarelos = count(array_filter(
    $listaCartoes,
    fn($cartao) => $cartao["tipo"] === "amarelo_vermelho",
));
$totalGols = array_sum(array_column($listaGols, "gols"));
$totalAssistencias = array_sum(array_column($listaAssist, "quantidade"));
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Cartões | Admin Princes Cup</title>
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
<body class="admin-stats-page">
<div id="sidebarOverlay"></div>
<div class="admin-layout">
    <?php include "includes/sidebar.php"; ?>
    <div class="admin-content">

        <div class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggle">
                    <i class="bi bi-list"></i>
                </button>
                <h5 class="mb-0 fw-700">Cartões</h5>
            </div>
        </div>

        <div class="admin-page-content">
            <?= flashMsg() ?>
            <?php if ($erro): ?>
                <div class="alert alert-danger" role="alert"><?= h($erro) ?></div>
            <?php endif; ?>

            <section class="admin-page-intro statistics-intro">
                <div>
                    <span class="statistics-eyebrow">CONTROLE DISCIPLINAR</span>
                    <h1>Cartões da temporada</h1>
                    <p>Registre advertências e expulsões e acompanhe os cartões lançados nas partidas.</p>
                </div>
                <div class="statistics-total">
                    <span class="statistics-total-mark" aria-hidden="true"><i></i><i></i><i></i></span>
                    <span><strong><?= count($listaCartoes) ?></strong> registros</span>
                </div>
            </section>

            <section class="statistics-summary" aria-label="Resumo dos cartões">
                <article class="statistics-summary-card">
                    <span class="statistics-summary-icon yellow"><span class="statistics-card-illustration yellow" aria-hidden="true"><i></i></span></span>
                    <div><small>Cartões amarelos</small><strong><?= $totalAmarelos ?></strong></div>
                </article>
                <article class="statistics-summary-card">
                    <span class="statistics-summary-icon red"><span class="statistics-card-illustration red" aria-hidden="true"><i></i></span></span>
                    <div><small>Cartões vermelhos</small><strong><?= $totalVermelhos ?></strong></div>
                </article>
                <article class="statistics-summary-card">
                    <span class="statistics-summary-icon second-yellow"><span class="statistics-card-illustration second-yellow" aria-hidden="true"><i></i></span></span>
                    <div><small>2º amarelo</small><strong><?= $totalSegundosAmarelos ?></strong></div>
                </article>
            </section>

            <!-- Select de jogadores reutilizável -->
            <?php
            // Helper para select de jogadores
            function selectJogadores(
                array $jogadores,
                string $name = "jogador_id",
                string $selecionado = "",
                string $id = "",
            ): string {
                $html =
                    '<select class="form-select"' .
                    ($id !== "" ? ' id="' . $id . '"' : "") .
                    ' name="' .
                    $name .
                    '" aria-label="Jogador" required>';
                $html .= '<option value="">Selecione o jogador...</option>';
                $time = "";
                foreach ($jogadores as $j) {
                    if ($j["time_nome"] !== $time) {
                        if ($time) {
                            $html .= "</optgroup>";
                        }
                        $html .=
                            '<optgroup label="' .
                            htmlspecialchars($j["time_nome"], ENT_QUOTES) .
                            '">';
                        $time = $j["time_nome"];
                    }
                    $nome = htmlspecialchars(
                        $j["apelido"] ?: $j["nome"],
                        ENT_QUOTES,
                    );
                    $html .=
                        '<option value="' .
                        $j["id"] .
                        '" ' .
                        ($selecionado == $j["id"] ? "selected" : "") .
                        ">" .
                        $nome .
                        "</option>";
                }
                if ($time) {
                    $html .= "</optgroup>";
                }
                $html .= "</select>";
                return $html;
            }

            function selectJogos(array $jogos, string $id = ""): string
            {
                $html =
                    '<select class="form-select"' .
                    ($id !== "" ? ' id="' . $id . '"' : "") .
                    ' name="jogo_id" aria-label="Partida" required>';
                $html .= '<option value="">Selecione uma partida</option>';
                foreach ($jogos as $j) {
                    $label =
                        "Rd." .
                        $j["rodada"] .
                        " — " .
                        $j["sigla_casa"] .
                        " × " .
                        $j["sigla_fora"] .
                        " (" .
                        date("d/m", strtotime($j["data_hora"])) .
                        ")";
                    $html .=
                        '<option value="' .
                        $j["id"] .
                        '">' .
                        htmlspecialchars($label, ENT_QUOTES) .
                        "</option>";
                }
                $html .= "</select>";
                return $html;
            }
            ?>

            <?php if ($aba === "gols"): ?>
            <section class="statistics-group" id="gols">
                <header class="statistics-section-heading">
                    <span class="statistics-section-icon goals"><?= iconeEsporte('bola') ?></span>
                    <div><h2>Gols e artilharia</h2><p>Registre os gols da partida e confira os lançamentos.</p></div>
                </header>
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="card statistics-form-card">
                        <div class="card-header-pc"><div class="icon-circle"><i class="bi bi-plus-lg"></i></div><span>Registrar gol</span></div>
                        <div class="card-body">
                            <p class="statistics-form-hint">Informe o jogador, a partida, a quantidade e o tipo de gol.</p>
                            <form method="post" action="estatisticas.php#gols">
                    <?= inputCsrf() ?>
                                <input type="hidden" name="acao" value="salvar_gol">
                                <div class="mb-3">
                                    <label class="form-label">Jogador *</label>
                                    <?= selectJogadores($jogadores) ?>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Jogo</label>
                                    <?= selectJogos($jogos) ?>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Quantidade de gols</label>
                                    <input type="number" class="form-control" name="gols" min="1" max="10" value="1">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Tipo</label>
                                    <select class="form-select" name="tipo" aria-label="Tipo">
                                        <option value="normal">Normal</option>
                                        <option value="penalti">Pênalti</option>
                                        <option value="falta">Falta</option>
                                        <option value="contra">Gol contra</option>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-plus-circle"></i> Registrar Gol
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="col-lg-8">
                    <div class="card statistics-table-card">
                        <div class="statistics-table-heading">
                            <div><h2>Gols registrados</h2><p>Artilheiros e ocorrências cadastradas</p></div>
                            <span><?= count($listaGols) ?> registros</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 statistics-table">
                                <thead>
                                    <tr>
                                        <th class="px-3 py-2">Jogador</th>
                                        <th class="py-2">Time</th>
                                        <th class="py-2 text-center">Gols</th>
                                        <th class="py-2">Tipo</th>
                                        <th class="py-2 d-none d-md-table-cell">Jogo</th>
                                        <th class="py-2 text-center">Excluir</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($listaGols): ?>
                                        <?php foreach ($listaGols as $g): ?>
                                            <tr>
                                                <td class="px-3 py-2 fw-700"><?= h(
                                                    $g["apelido"] ?:
                                                    $g["jog_nome"],
                                                ) ?></td>
                                                <td class="py-2 text-muted"><?= h(
                                                    $g["time_nome"],
                                                ) ?></td>
                                                <td class="py-2 text-center fw-800 text-red"><?= $g[
                                                    "gols"
                                                ] ?></td>
                                                <td class="py-2">
                                                    <span class="badge bg-secondary"><?= ucfirst(
                                                        $g["tipo"],
                                                    ) ?></span>
                                                </td>
                                                <td class="py-2 d-none d-md-table-cell text-muted" style="font-size:.78rem;">
                                                    <?= $g["sigla_casa"]
                                                        ? "Rd.{$g["rodada"]} {$g["sigla_casa"]}×{$g["sigla_fora"]}"
                                                        : "—" ?>
                                                </td>
                                                <td class="py-2 text-center">
                                                    <form method="post">
                    <?= inputCsrf() ?>
                                                        <input type="hidden" name="acao" value="excluir_gol">
                                                        <input type="hidden" name="id"   value="<?= $g[
                                                            "id"
                                                        ] ?>">
                                                        <button type="submit" class="btn btn-xs btn-outline-danger"
                                                                style="padding:2px 7px;font-size:.72rem;"
                                                                data-confirm="Remover este gol?">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="6" class="statistics-empty">
                                            <span><i class="bi bi-bullseye" aria-hidden="true"></i></span>
                                            <strong>Nenhum gol registrado</strong>
                                            <small>Os gols adicionados aparecerão nesta lista.</small>
                                        </td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            </section>

            <?php elseif ($aba === "assistencias"): ?>
            <section class="statistics-group" id="assistencias">
                <header class="statistics-section-heading">
                    <span class="statistics-section-icon assists"><?= iconeEsporte('assistencia') ?></span>
                    <div><h2>Assistências</h2><p>Registre os passes para gol e confira os lançamentos.</p></div>
                </header>
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="card statistics-form-card">
                        <div class="card-header-pc"><div class="icon-circle"><i class="bi bi-plus-lg"></i></div><span>Registrar assistência</span></div>
                        <div class="card-body">
                            <p class="statistics-form-hint">Selecione o jogador e a partida e informe a quantidade.</p>
                            <form method="post" action="estatisticas.php#assistencias">
                    <?= inputCsrf() ?>
                                <input type="hidden" name="acao" value="salvar_assist">
                                <div class="mb-3">
                                    <label class="form-label">Jogador *</label>
                                    <?= selectJogadores($jogadores) ?>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Jogo</label>
                                    <?= selectJogos($jogos) ?>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Quantidade</label>
                                    <input type="number" class="form-control" name="quantidade" min="1" max="10" value="1">
                                </div>
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-plus-circle"></i> Registrar Assistência
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="col-lg-8">
                    <div class="card statistics-table-card">
                        <div class="statistics-table-heading">
                            <div><h2>Assistências registradas</h2><p>Jogadores e partidas com assistência</p></div>
                            <span><?= count($listaAssist) ?> registros</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 statistics-table">
                                <thead>
                                    <tr>
                                        <th class="px-3 py-2">Jogador</th>
                                        <th class="py-2">Time</th>
                                        <th class="py-2 text-center">Qtd.</th>
                                        <th class="py-2 d-none d-md-table-cell">Jogo</th>
                                        <th class="py-2 text-center">Excluir</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($listaAssist): ?>
                                        <?php foreach ($listaAssist as $a): ?>
                                            <tr>
                                                <td class="px-3 py-2 fw-700"><?= h($a["apelido"] ?: $a["jog_nome"]) ?></td>
                                                <td class="py-2 text-muted"><?= h($a["time_nome"]) ?></td>
                                                <td class="py-2 text-center fw-800" style="color:var(--azul);"><?= $a["quantidade"] ?></td>
                                                <td class="py-2 d-none d-md-table-cell text-muted" style="font-size:.78rem;">
                                                    <?= $a["sigla_casa"] ? "Rd.{$a["rodada"]} {$a["sigla_casa"]}×{$a["sigla_fora"]}" : "—" ?>
                                                </td>
                                                <td class="py-2 text-center">
                                                    <form method="post">
                                                        <?= inputCsrf() ?>
                                                        <input type="hidden" name="acao" value="excluir_assist">
                                                        <input type="hidden" name="id" value="<?= $a["id"] ?>">
                                                        <button type="submit" class="btn btn-xs btn-outline-danger" style="padding:2px 7px;font-size:.72rem;" data-confirm="Remover esta assistência?">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="5" class="statistics-empty">
                                            <span><i class="bi bi-diagram-3" aria-hidden="true"></i></span>
                                            <strong>Nenhuma assistência registrada</strong>
                                            <small>As assistências adicionadas aparecerão nesta lista.</small>
                                        </td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            </section>

            <?php else: ?>
            <section class="statistics-group" id="cartoes">
                <header class="statistics-section-heading">
                    <span class="statistics-section-icon cards" aria-hidden="true"><span class="statistics-inline-card-stack"><i></i><i></i></span></span>
                    <div><h2>Cartões</h2><p>Registre advertências e expulsões por partida.</p></div>
                </header>
            <div class="row g-4 statistics-layout">
                <div class="col-lg-4">
                    <div class="card statistics-form-card">
                        <div class="card-header-pc"><span class="statistics-register-mark" aria-hidden="true"><i class="statistics-register-card"></i><b>+</b></span><span>Registrar cartão</span></div>
                        <div class="card-body">
                            <p class="statistics-form-hint">Selecione o jogador, a partida e o tipo de cartão.</p>
                            <form method="post" action="estatisticas.php#cartoes">
                    <?= inputCsrf() ?>
                                <input type="hidden" name="acao" value="salvar_cartao">
                                <div class="mb-3">
                                    <label class="form-label">Jogador *</label>
                                    <?= selectJogadores($jogadores) ?>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Jogo</label>
                                    <?= selectJogos($jogos) ?>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Tipo de cartão</label>
                                    <select class="form-select" name="tipo" aria-label="Tipo">
                                        <option value="amarelo">Amarelo</option>
                                        <option value="vermelho">Vermelho</option>
                                        <option value="amarelo_vermelho">Amarelo + vermelho (2º amarelo)</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Minuto</label>
                                    <input type="number" class="form-control" name="minuto" aria-label="Minuto"
                                           min="1" max="120" placeholder="Ex: 45">
                                </div>
                                <button type="submit" class="btn btn-warning w-100 fw-700">
                                    <i class="bi bi-plus-circle"></i> Registrar Cartão
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="col-lg-8">
                    <div class="card statistics-table-card">
                        <div class="statistics-table-heading">
                            <div><h2>Cartões registrados</h2><p>Advertências e expulsões cadastradas</p></div>
                            <span><?= count($listaCartoes) ?> registros</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 statistics-table">
                                <thead>
                                    <tr>
                                        <th class="px-3 py-2">Jogador</th>
                                        <th class="py-2">Time</th>
                                        <th class="py-2 text-center">Tipo</th>
                                        <th class="py-2 text-center">Min.</th>
                                        <th class="py-2 d-none d-md-table-cell">Jogo</th>
                                        <th class="py-2 text-center">Excluir</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($listaCartoes): ?>
                                        <?php foreach ($listaCartoes as $c): ?>
                                            <tr>
                                                <td class="px-3 py-2 fw-700"><?= h(
                                                    $c["apelido"] ?:
                                                    $c["jog_nome"],
                                                ) ?></td>
                                                <td class="py-2 text-muted"><?= h(
                                                    $c["time_nome"],
                                                ) ?></td>
                                                <td class="py-2 text-center">
                                                    <?php if ($c["tipo"] === "amarelo"): ?>
                                                        <span class="statistics-card-type yellow"><span class="statistics-inline-card yellow" aria-hidden="true"></span> Amarelo</span>
                                                    <?php elseif ($c["tipo"] === "vermelho"): ?>
                                                        <span class="statistics-card-type red"><span class="statistics-inline-card red" aria-hidden="true"></span> Vermelho</span>
                                                    <?php elseif ($c["tipo"] === "amarelo_vermelho"): ?>
                                                        <span class="statistics-card-type second-yellow"><span class="statistics-inline-card-stack" aria-hidden="true"><i></i><i></i></span> 2º amarelo</span>
                                                    <?php else: ?>
                                                        <span class="text-muted">—</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="py-2 text-center text-muted">
                                                    <?= $c["minuto"]
                                                        ? $c["minuto"] . "'"
                                                        : "—" ?>
                                                </td>
                                                <td class="py-2 d-none d-md-table-cell text-muted" style="font-size:.78rem;">
                                                    <?= $c["sigla_casa"]
                                                        ? "Rd.{$c["rodada"]} {$c["sigla_casa"]}×{$c["sigla_fora"]}"
                                                        : "—" ?>
                                                </td>
                                                <td class="py-2 text-center">
                                                    <form method="post">
                    <?= inputCsrf() ?>
                                                        <input type="hidden" name="acao" value="excluir_cartao">
                                                        <input type="hidden" name="id"   value="<?= $c[
                                                            "id"
                                                        ] ?>">
                                                        <button type="submit" class="btn btn-xs btn-outline-danger"
                                                                style="padding:2px 7px;font-size:.72rem;"
                                                                data-confirm="Remover este cartão?">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="6" class="statistics-empty">
                                            <span><i class="bi bi-card-list" aria-hidden="true"></i></span>
                                            <strong>Nenhum cartão registrado</strong>
                                            <small>Os cartões adicionados aparecerão nesta lista.</small>
                                        </td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            </section>
            <?php endif; ?>

        </div>
    </div>
</div>
<script src="<?= url("vendor/bootstrap/bootstrap.bundle.min.js") ?>"></script>
<script src="../js/main.js?v=<?= filemtime(__DIR__ . "/../js/main.js") ?>"></script>
</body>
</html>
