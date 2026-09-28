<?php
/**
 * PRINCES CUP NEWS — admin/estatisticas.php
 * Cadastro de gols, assistências e cartões por jogo
 */

require_once __DIR__ . "/../includes/config.php";
require_once "../includes/db.php";
require_once "../includes/functions.php";
require_once "../includes/auth.php";
requireAdmin();

$pdo = getDB();
$aba = $_GET["aba"] ?? "gols";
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
        redirecionar("estatisticas.php?aba=gols", "Registro removido!");
    }
    if ($postAcao === "excluir_assist") {
        $pdo->prepare("DELETE FROM assistencias WHERE id=?")->execute([
            (int) $_POST["id"],
        ]);
        redirecionar("estatisticas.php?aba=assistencias", "Registro removido!");
    }
    if ($postAcao === "excluir_cartao") {
        $pdo->prepare("DELETE FROM cartoes WHERE id=?")->execute([
            (int) $_POST["id"],
        ]);
        redirecionar("estatisticas.php?aba=cartoes", "Registro removido!");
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
                "salvar_gol" => "gols",
                "salvar_assist" => "assistencias",
                "salvar_cartao" => "cartoes",
            ][$postAcao];
            redirecionar(
                "estatisticas.php?aba=" . $destino,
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
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estatísticas | Admin Princes Cup</title>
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
                <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggle">
                    <i class="bi bi-list"></i>
                </button>
                <h5 class="mb-0 fw-700">Estatísticas</h5>
            </div>
        </div>

        <div class="admin-page-content">
            <?= flashMsg() ?>
            <?php if ($erro): ?>
                <div class="alert alert-danger"><?= h($erro) ?></div>
            <?php endif; ?>

            <!-- Abas -->
            <ul class="nav nav-tabs mb-4" style="border-bottom:2px solid var(--borda);">
                <li class="nav-item">
                    <a class="nav-link fw-600 <?= $aba === "gols"
                        ? "active"
                        : "" ?>"
                       href="estatisticas.php?aba=gols">
                        <i class="bi bi-activity me-1"></i> Gols (<?= count(
                            $listaGols,
                        ) ?>)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-600 <?= $aba === "assistencias"
                        ? "active"
                        : "" ?>"
                       href="estatisticas.php?aba=assistencias">
                        <i class="bi bi-diagram-3 me-1"></i> Assistências (<?= count(
                            $listaAssist,
                        ) ?>)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-600 <?= $aba === "cartoes"
                        ? "active"
                        : "" ?>"
                       href="estatisticas.php?aba=cartoes">
                        <i class="bi bi-square me-1"></i> Cartões (<?= count(
                            $listaCartoes,
                        ) ?>)
                    </a>
                </li>
            </ul>

            <!-- Select de jogadores reutilizável -->
            <?php
            // Helper para select de jogadores
            function selectJogadores(
                array $jogadores,
                string $name = "jogador_id",
                string $selecionado = "",
            ): string {
                $html =
                    '<select class="form-select" name="' .
                    $name .
                    '" required>';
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

            function selectJogos(array $jogos): string
            {
                $html = '<select class="form-select" name="jogo_id" required>';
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

            <!-- ── ABA GOLS ──────────────────────────────────── -->
            <?php if ($aba === "gols"): ?>
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header-pc"><div class="icon-circle"><i class="bi bi-activity"></i></div> Registrar Gol</div>
                        <div class="card-body">
                            <form method="post" action="estatisticas.php?aba=gols">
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
                                    <select class="form-select" name="tipo">
                                        <option value="normal">Normal</option>
                                        <option value="penalti">Pênalti</option>
                                        <option value="falta">Falta</option>
                                        <option value="contra">Gol Contra</option>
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
                    <div class="card" style="overflow:hidden;">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" style="font-size:.85rem;">
                                <thead style="background:var(--azul);color:#fff;">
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
                                        <tr><td colspan="6" class="text-center py-4 text-muted">Nenhum gol registrado.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── ABA ASSISTÊNCIAS ──────────────────────────── -->
            <?php elseif ($aba === "assistencias"): ?>
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header-pc"><div class="icon-circle"><i class="bi bi-diagram-3"></i></div> Registrar Assistência</div>
                        <div class="card-body">
                            <form method="post" action="estatisticas.php?aba=assistencias">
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
                    <div class="card" style="overflow:hidden;">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" style="font-size:.85rem;">
                                <thead style="background:var(--azul);color:#fff;">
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
                                                <td class="px-3 py-2 fw-700"><?= h(
                                                    $a["apelido"] ?:
                                                    $a["jog_nome"],
                                                ) ?></td>
                                                <td class="py-2 text-muted"><?= h(
                                                    $a["time_nome"],
                                                ) ?></td>
                                                <td class="py-2 text-center fw-800" style="color:var(--azul);"><?= $a[
                                                    "quantidade"
                                                ] ?></td>
                                                <td class="py-2 d-none d-md-table-cell text-muted" style="font-size:.78rem;">
                                                    <?= $a["sigla_casa"]
                                                        ? "Rd.{$a["rodada"]} {$a["sigla_casa"]}×{$a["sigla_fora"]}"
                                                        : "—" ?>
                                                </td>
                                                <td class="py-2 text-center">
                                                    <form method="post">
                    <?= inputCsrf() ?>
                                                        <input type="hidden" name="acao" value="excluir_assist">
                                                        <input type="hidden" name="id"   value="<?= $a[
                                                            "id"
                                                        ] ?>">
                                                        <button type="submit" class="btn btn-xs btn-outline-danger"
                                                                style="padding:2px 7px;font-size:.72rem;"
                                                                data-confirm="Remover esta assistência?">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="5" class="text-center py-4 text-muted">Nenhuma assistência registrada.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── ABA CARTÕES ───────────────────────────────── -->
            <?php elseif ($aba === "cartoes"): ?>
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header-pc"><div class="icon-circle"><i class="bi bi-square"></i></div> Registrar Cartão</div>
                        <div class="card-body">
                            <form method="post" action="estatisticas.php?aba=cartoes">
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
                                    <select class="form-select" name="tipo">
                                        <option value="amarelo">🟨 Amarelo</option>
                                        <option value="vermelho">🟥 Vermelho</option>
                                        <option value="amarelo_vermelho">🟨🟥 Amarelo+Vermelho (2º amarelo)</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Minuto</label>
                                    <input type="number" class="form-control" name="minuto"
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
                    <div class="card" style="overflow:hidden;">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" style="font-size:.85rem;">
                                <thead style="background:var(--azul);color:#fff;">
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
                                                    <?php
                                                    $icon = match ($c["tipo"]) {
                                                        "amarelo" => "🟨",
                                                        "vermelho" => "🟥",
                                                        "amarelo_vermelho"
                                                            => "🟨🟥",
                                                        default => "—",
                                                    };
                                                    echo $icon;
                                                    ?>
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
                                        <tr><td colspan="6" class="text-center py-4 text-muted">Nenhum cartão registrado.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>
<script src="<?= url("vendor/bootstrap/bootstrap.bundle.min.js") ?>"></script>
<script src="../js/main.js"></script>
</body>
</html>
