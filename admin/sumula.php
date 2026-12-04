<?php
/**
 * PRINCES CUP NEWS — admin/sumula.php
 * Lançamento de gols "lance a lance":
 *   1. Escolha a partida  →  2. Iniciar partida  →  3. Botão "Gol do time"  →  4. Encerrar.
 * A edição em lote (tabela com todos os jogadores) continua disponível em "Edição em lote".
 */
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_once '../includes/sumula.php';
requireAdmin();

$pdo = getDB();
$id = max(0, (int) ($_GET['jogo'] ?? 0));
$error = '';
$posted = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $acao = (string) ($_POST['acao'] ?? '');
    $versao = (string) ($_POST['versao'] ?? '');
    try {
        switch ($acao) {
            case 'iniciar':
                sumulaIniciar($pdo, $id, $versao);
                confirmar('sumula.php?jogo=' . $id, 'Partida iniciada! O placar começa em 0 × 0. Use os botões "Gol" quando a bola entrar.');
            case 'gol':
                // Ao vivo o minuto vem do relógio da partida; só em jogo encerrado ele é digitado
                $r = sumulaAdicionarGol($pdo, $id, $versao, (int) ($_POST['time_gol'] ?? 0), (string) ($_POST['autor'] ?? ''), (string) ($_POST['tipo'] ?? 'normal'), isset($_POST['minuto']) ? (string) $_POST['minuto'] : null, (string) ($_POST['assistente'] ?? ''));
                confirmar('sumula.php?jogo=' . $id, 'Gol de ' . $r['autor'] . ' aos ' . $r['minuto'] . ' min registrado' . ($r['assistente'] ? ', com assistência de ' . $r['assistente'] : '') . '.');
            case 'remover':
                sumulaRemoverGol($pdo, $id, $versao, (string) ($_POST['lance'] ?? ''));
                confirmar('sumula.php?jogo=' . $id, 'Gol removido. O placar foi corrigido.');
            case 'intervalo':
                sumulaIniciarIntervalo($pdo, $id, $versao);
                confirmar('sumula.php?jogo=' . $id, 'Intervalo iniciado. O relógio parou; o portal mostra "Intervalo".');
            case 'segundo_tempo':
                sumulaIniciarSegundoTempo($pdo, $id, $versao);
                confirmar('sumula.php?jogo=' . $id, '2º tempo iniciado! O relógio voltou a contar de onde parou.');
            case 'encerrar':
                sumulaEncerrar($pdo, $id, $versao);
                confirmar('sumula.php?jogo=' . $id, 'Partida encerrada. O resultado já conta na classificação.');
            default: // edição em lote
                sumulaSalvar($pdo, $id, $_POST);
                confirmar('sumula.php?jogo=' . $id, 'Gols e assistências salvos.');
        }
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
        if ($acao === '') $posted = $_POST;
    } catch (Throwable $e) {
        error_log($e->getMessage());
        $error = 'Não foi possível salvar. Nenhuma alteração parcial foi mantida. Tente novamente.';
        if ($acao === '') $posted = $_POST;
    }
}

$games = $pdo->query("SELECT j.*,tc.nome casa,tf.nome fora,tc.sigla sigla_casa,tf.sigla sigla_fora,tc.escudo esc_casa,tf.escudo esc_fora FROM jogos j JOIN times tc ON tc.id=j.time_casa_id JOIN times tf ON tf.id=j.time_fora_id WHERE j.status IN ('agendado','em_andamento','finalizado') ORDER BY FIELD(j.status,'em_andamento','agendado','finalizado'), CASE WHEN j.status='agendado' THEN j.data_hora END ASC, j.data_hora DESC, j.id DESC")->fetchAll();
$model = null;
if ($id) {
    try { $model = sumulaCarregar($pdo, $id); } catch (InvalidArgumentException $e) { $error = $e->getMessage(); }
}
$jogoAtual = null;
foreach ($games as $g) if ((int) $g['id'] === $id) $jogoAtual = $g;

function sumulaContador(string $key, string $field, int $value, string $label, string $player, array $minutes = []): void
{
    $uid = 'q-' . $key . '-' . $field; ?>
<div class="entry-number"><label for="<?= h($uid) ?>"><?= h($label) ?></label><div><button type="button" data-step="-1" aria-label="<?= h('Diminuir ' . $label . ' de ' . $player) ?>">−</button><input id="<?= h($uid) ?>" name="jogadores[<?= h($key) ?>][<?= h($field) ?>]" type="number" min="0" max="99" value="<?= $value ?>" required data-field="<?= h($field) ?>" data-count-input aria-label="<?= h($label . ' de ' . $player) ?>"><button type="button" data-step="1" aria-label="<?= h('Aumentar ' . $label . ' de ' . $player) ?>">+</button></div><?php if (in_array($field, ['normal','assistencias'], true)): ?><div class="entry-event-minutes" data-event-minute-field="<?= h($field) ?>" data-player-key="<?= h($key) ?>" data-player-name="<?= h($player) ?>" data-event-label="<?= $field === 'normal' ? 'Gol' : 'Assistência' ?>"><?php for ($i = 0; $i < $value; $i++): ?><label><?= h(($field === 'normal' ? 'Gol ' : 'Assistência ') . ($i + 1)) ?><input type="number" name="eventos[<?= h($key) ?>][<?= h($field) ?>][]" min="0" max="150" value="<?= h((string) ($minutes[$i] ?? '')) ?>" <?= isset($minutes[$i]) ? 'required' : '' ?> aria-label="<?= h('Minuto do ' . ($field === 'normal' ? 'gol' : 'passe para gol') . ' ' . ($i + 1) . ' de ' . $player) ?>" placeholder="Min."></label><?php endfor; ?></div><?php endif; ?></div>
<?php }

$statusNome = ['agendado' => 'Agendado', 'em_andamento' => 'Ao vivo', 'finalizado' => 'Encerrado'];
$tiposGol = ['normal' => 'Gol', 'penalti' => 'Pênalti', 'falta' => 'Falta', 'contra' => 'Gol contra'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
<title>Súmula da partida | Admin</title>
<link rel="stylesheet" href="<?= url('vendor/bootstrap/bootstrap.min.css') ?>">
<link rel="stylesheet" href="<?= url('vendor/bootstrap-icons/bootstrap-icons.css') ?>">
<link rel="stylesheet" href="<?= h(estilo("style.css")) ?>">
<link rel="stylesheet" href="<?= url('css/pro.css?v=' . filemtime(__DIR__ . '/../css/pro.css')) ?>">
<link rel="stylesheet" href="<?= url('css/sumula.css?v=' . filemtime(__DIR__ . '/../css/sumula.css')) ?>">
<?= temaCss() ?>
<link rel="stylesheet" href="<?= url('css/lances.css?v=' . filemtime(__DIR__ . '/../css/lances.css')) ?>">
</head>
<body>
<div id="sidebarOverlay"></div>
<div class="admin-layout">
<?php include 'includes/sidebar.php'; ?>
<div class="admin-content">
  <div class="admin-topbar">
    <div class="d-flex gap-3 align-items-center">
      <button class="btn btn-outline-secondary d-lg-none" id="sidebarToggle" aria-label="Abrir menu"><i class="bi bi-list"></i></button>
      <h1 class="h4 mb-0">Súmula da partida</h1>
    </div>
    <a class="btn btn-outline-primary btn-sm" href="estatisticas.php?aba=cartoes"><i class="bi pc-ico-cartao"></i> Cartões</a>
  </div>

  <div class="admin-page-content lc-page">
    <?= flashMsg() ?><?= mostrarConfirmacao() ?>
    <?php if ($error): ?><div class="alert alert-danger" role="alert"><i class="bi bi-exclamation-circle"></i> <?= h($error) ?></div><?php endif; ?>

    <!-- Passo a passo visível: deixa claro o caminho para quem está assistindo a apresentação -->
    <?php
    $etapa = !$model ? 1 : ($model['jogo']['status'] === 'agendado' ? 2 : ($model['jogo']['status'] === 'em_andamento' ? 3 : 4));
    $etapas = [1 => 'Escolher a partida', 2 => 'Iniciar a partida', 3 => 'Registrar os gols', 4 => 'Partida encerrada'];
    ?>
    <ol class="lc-steps" aria-label="Etapas">
      <?php foreach ($etapas as $n => $rotulo): ?>
        <li class="<?= $n < $etapa ? 'is-done' : ($n === $etapa ? 'is-current' : '') ?>" <?= $n === $etapa ? 'aria-current="step"' : '' ?>>
          <span><?= $n < $etapa ? '<i class="bi bi-check-lg"></i>' : $n ?></span><?= $rotulo ?>
        </li>
      <?php endforeach; ?>
    </ol>

<?php if (!$model): ?>
    <!-- ETAPA 1: escolher a partida -->
    <?php if (!$games): ?>
      <div class="lc-empty"><i class="bi bi-calendar-plus"></i><h2>Nenhuma partida cadastrada</h2><p>Cadastre um jogo com os dois times, a data e o horário. Depois volte aqui para registrar os gols.</p><a class="btn btn-primary" href="jogos.php">Cadastrar jogo</a></div>
    <?php else: ?>
      <?php
      $grupos = ['em_andamento' => ['Ao vivo agora', 'bi-broadcast'], 'agendado' => ['Próximos jogos', 'bi-calendar-event'], 'finalizado' => ['Jogos encerrados', 'bi-flag']];
      foreach ($grupos as $st => [$titulo, $icone]):
          $lista = array_filter($games, fn($g) => $g['status'] === $st);
          if (!$lista) continue; ?>
        <section class="lc-group">
          <h2><i class="bi <?= $icone ?>"></i> <?= $titulo ?> <small><?= count($lista) ?></small></h2>
          <div class="lc-match-grid">
            <?php foreach ($lista as $g): ?>
              <a class="lc-match-card is-<?= h($g['status']) ?>" href="sumula.php?jogo=<?= (int) $g['id'] ?>">
                <span class="lc-match-meta">Rodada <?= (int) $g['rodada'] ?> · <?= date('d/m H:i', strtotime($g['data_hora'])) ?><b class="lc-badge-<?= h($g['status']) ?>"><?= $statusNome[$g['status']] ?></b></span>
                <span class="lc-match-teams">
                  <span><?= escudoTime($g['esc_casa'], $g['sigla_casa']) ?><em><?= h($g['casa']) ?></em></span>
                  <strong><?= $g['status'] === 'agendado' ? 'vs' : (int) $g['gols_casa'] . ' × ' . (int) $g['gols_fora'] ?></strong>
                  <span><?= escudoTime($g['esc_fora'], $g['sigla_fora']) ?><em><?= h($g['fora']) ?></em></span>
                </span>
                <span class="lc-match-cta"><?= $g['status'] === 'agendado' ? 'Abrir e iniciar' : ($g['status'] === 'em_andamento' ? 'Registrar gols' : 'Ver ou corrigir gols') ?> <i class="bi bi-chevron-right"></i></span>
              </a>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endforeach; ?>
    <?php endif; ?>

<?php else:
    $j = $model['jogo'];
    $casaId = (int) $j['time_casa_id']; $foraId = (int) $j['time_fora_id'];
    $live = $j['status'] === 'em_andamento';
    $lances = sumulaLances($model);
    $jogadoresPorTime = [$casaId => [], $foraId => []];
    foreach ($model['jogadores'] as $key => $p) $jogadoresPorTime[$p['time_id']][$key] = $p;
    $times = [$casaId => ['nome' => $j['casa'], 'sigla' => $jogoAtual['sigla_casa'] ?? '', 'escudo' => $jogoAtual['esc_casa'] ?? null, 'gols' => (int) $j['gols_casa']],
              $foraId => ['nome' => $j['fora'], 'sigla' => $jogoAtual['sigla_fora'] ?? '', 'escudo' => $jogoAtual['esc_fora'] ?? null, 'gols' => (int) $j['gols_fora']]];
    $relogio = relogioPartida($j);
    $fase = $relogio['fase'] ?? null;
?>
    <a class="lc-back" href="sumula.php"><i class="bi bi-arrow-left"></i> Trocar de partida</a>

    <!-- PLACAR -->
    <section class="lc-scoreboard is-<?= h($j['status']) ?>" aria-label="Placar">
      <div class="lc-score-top">
        <span class="lc-status<?= $fase === 'intervalo' ? ' is-intervalo' : '' ?>"><i></i><?= $fase === 'intervalo' ? 'Intervalo' : ($statusNome[$j['status']] ?? $j['status']) ?><?= $fase === '2t' ? ' · 2º tempo' : ($fase === '1t' ? ' · 1º tempo' : '') ?></span>
        <span>Rodada <?= (int) $j['rodada'] ?> · <?= date('d/m/Y H:i', strtotime($j['data_hora'])) ?></span>
        <?= relogioPartidaHtml($relogio, 'lc-clock') ?>
      </div>
      <div class="lc-score-main">
        <?php foreach ([$casaId, 'placar', $foraId] as $slot):
            if ($slot === 'placar'): ?>
              <div class="lc-score-num" aria-live="polite"><?= $j['status'] === 'agendado' ? '– × –' : $times[$casaId]['gols'] . '<i>×</i>' . $times[$foraId]['gols'] ?></div>
            <?php else: $t = $times[$slot]; ?>
              <div class="lc-team">
                <?= escudoTime($t['escudo'], $t['sigla']) ?>
                <strong><?= h($t['nome']) ?></strong>
                <small><?= $slot === $casaId ? 'Mandante' : 'Visitante' ?></small>
                <?php if ($j['status'] !== 'agendado'): ?>
                  <button type="button" class="btn lc-goal-btn" data-bs-toggle="modal" data-bs-target="#modalGol" data-time="<?= $slot ?>" data-time-nome="<?= h($t['nome']) ?>">
                    <i class="bi bi-plus-circle-fill"></i> Gol do <?= h($t['sigla'] ?: $t['nome']) ?>
                  </button>
                <?php endif; ?>
              </div>
            <?php endif; endforeach; ?>
      </div>
    </section>

    <?php if ($j['status'] === 'agendado'): ?>
      <!-- ETAPA 2: iniciar -->
      <div class="lc-start">
        <div><h2>Pronto para começar?</h2><p>Clique em <b>Iniciar partida</b> quando o juiz apitar. O placar começa em 0 × 0, o relógio começa a contar e o jogo aparece como "ao vivo" no portal.</p></div>
        <form method="post"><?= inputCsrf() ?><input type="hidden" name="acao" value="iniciar"><input type="hidden" name="versao" value="<?= h($model['versao']) ?>">
          <button class="btn btn-primary btn-lg"><i class="bi bi-play-fill"></i> Iniciar partida</button></form>
      </div>
    <?php else: ?>
      <div class="lc-columns">
        <!-- LANCES -->
        <section class="lc-card">
          <header><h2><i class="bi bi-list-ol"></i> Gols da partida</h2><span><?= count($lances['gols']) ?> registrado<?= count($lances['gols']) === 1 ? '' : 's' ?></span></header>
          <?php if (!$lances['gols']): ?>
            <div class="lc-timeline-empty"><i class="bi bi-hand-index-thumb"></i><p>Nenhum gol ainda. Quando sair um gol, clique no botão <b>Gol</b> do time que marcou, no placar acima.</p></div>
          <?php else: ?>
            <ol class="lc-timeline">
              <?php $marcoFeito = false; $minIntervalo = $relogio['minuto_intervalo'] ?? null;
              foreach (array_merge($lances['gols'], [null]) as $g):
                  if ($minIntervalo !== null && !$marcoFeito && ($g === null || $g['minuto'] === null || $g['minuto'] > $minIntervalo)): $marcoFeito = true;
                      $pc = [$casaId => 0, $foraId => 0];
                      foreach ($lances['gols'] as $x) if ($x['minuto'] !== null && $x['minuto'] <= $minIntervalo) $pc[$x['time_gol']]++; ?>
                <li class="lc-marco"><span class="lc-min"><?= $minIntervalo ?>′</span><span><i class="bi bi-cup-hot"></i> Intervalo · <?= $pc[$casaId] ?> × <?= $pc[$foraId] ?></span></li>
              <?php endif; if ($g === null) continue;
                  $lado = $g['time_gol'] === $casaId ? 'casa' : 'fora'; ?>
                <li class="is-<?= $lado ?>">
                  <span class="lc-min"><?= $g['minuto'] !== null ? (int) $g['minuto'] . '′' : '—' ?></span>
                  <span class="lc-ball"><i class="bi pc-ico-bola"></i></span>
                  <div class="lc-desc">
                    <strong><?= h($g['nome']) ?><?= $g['tipo'] !== 'normal' ? ' <em class="lc-tag lc-tag-' . h($g['tipo']) . '">' . $tiposGol[$g['tipo']] . '</em>' : '' ?></strong>
                    <small>
                      Gol do <?= h($times[$g['time_gol']]['nome']) ?>
                      <?php if ($g['tipo'] === 'contra'): ?> · marcado por jogador do <?= h($times[$g['time_autor']]['nome']) ?><?php endif; ?>
                      <?php if ($g['assistencia']): ?> · <i class="bi bi-arrow-return-right"></i> assistência de <?= h($g['assistencia']['nome']) ?><?php endif; ?>
                    </small>
                  </div>
                  <form method="post" class="lc-del">
                    <?= inputCsrf() ?><input type="hidden" name="acao" value="remover"><input type="hidden" name="versao" value="<?= h($model['versao']) ?>"><input type="hidden" name="lance" value="<?= h($g['key'] . '|' . $g['tipo'] . '|' . $g['indice']) ?>">
                    <button class="btn btn-sm" aria-label="Remover este gol" title="Remover este gol" data-confirm="Remover o gol de <?= h($g['nome']) ?><?= $g['assistencia'] ? ' (e a assistência de ' . h($g['assistencia']['nome']) . ')' : '' ?>? O placar será corrigido."><i class="bi bi-trash3"></i></button>
                  </form>
                </li>
              <?php endforeach; ?>
            </ol>
          <?php endif; ?>
          <?php if ($lances['assistencias_soltas']): ?>
            <p class="lc-hint"><i class="bi bi-info-circle"></i> Há <?= count($lances['assistencias_soltas']) ?> assistência(s) sem gol correspondente no mesmo minuto. Confira na edição em lote.</p>
          <?php endif; ?>
          <?php
          $semAutor = [];
          $golsPorTime = sumulaGolsPorTime($model);
          foreach ([$casaId, $foraId] as $t) if ($times[$t]['gols'] > $golsPorTime[$t]) $semAutor[] = $times[$t]['nome'] . ': ' . ($times[$t]['gols'] - $golsPorTime[$t]) . ' gol(s) sem autor';
          if ($semAutor): ?><p class="lc-hint"><i class="bi bi-info-circle"></i> Placar oficial com gols ainda sem autor — <?= h(implode(' · ', $semAutor)) ?>. Use o botão Gol para identificá-los.</p><?php endif; ?>
        </section>

        <!-- AÇÕES -->
        <aside class="lc-card lc-side">
          <?php if ($live && $fase === '1t'): ?>
            <h2><i class="bi bi-cup-hot-fill"></i> Intervalo</h2>
            <p>Quando o juiz apitar o fim do 1º tempo, clique abaixo. O relógio para e o portal mostra <b>Intervalo</b>. Você ainda pode registrar gols.</p>
            <form method="post" class="mb-3">
              <?= inputCsrf() ?><input type="hidden" name="acao" value="intervalo"><input type="hidden" name="versao" value="<?= h($model['versao']) ?>">
              <button class="btn btn-warning w-100 lc-break-btn"><i class="bi bi-pause-circle-fill"></i> Iniciar intervalo</button>
            </form>
          <?php elseif ($live && $fase === 'intervalo'): ?>
            <h2><i class="bi bi-play-circle-fill"></i> 2º tempo</h2>
            <p>Intervalo desde o minuto <b><?= (int) $relogio['minuto_intervalo'] ?></b>. Quando a bola voltar a rolar, clique abaixo: o relógio continua de onde parou.</p>
            <form method="post" class="mb-3">
              <?= inputCsrf() ?><input type="hidden" name="acao" value="segundo_tempo"><input type="hidden" name="versao" value="<?= h($model['versao']) ?>">
              <button class="btn btn-primary w-100 lc-break-btn"><i class="bi bi-play-fill"></i> Iniciar 2º tempo</button>
            </form>
          <?php endif; ?>
          <?php if ($live): ?>
            <h2><i class="bi bi-flag-fill"></i> Fim de jogo</h2>
            <p>Quando o juiz encerrar, clique abaixo. O resultado <b><?= $times[$casaId]['gols'] ?> × <?= $times[$foraId]['gols'] ?></b> passa a contar na classificação.</p>
            <form method="post">
              <?= inputCsrf() ?><input type="hidden" name="acao" value="encerrar"><input type="hidden" name="versao" value="<?= h($model['versao']) ?>">
              <button class="btn btn-dark w-100 lc-end-btn" data-confirm="Encerrar a partida com o placar <?= $times[$casaId]['gols'] ?> × <?= $times[$foraId]['gols'] ?>? A classificação será atualizada."><i class="bi bi-stopwatch"></i> Encerrar partida</button>
            </form>
          <?php else: ?>
            <h2><i class="bi bi-check-circle-fill text-success"></i> Partida encerrada</h2>
            <p>O placar oficial já conta na classificação. Você ainda pode registrar ou remover autores dos gols, respeitando o placar.</p>
            <a class="btn btn-outline-primary w-100" href="jogos.php?editar=<?= $id ?>"><i class="bi bi-pencil"></i> Corrigir o placar oficial</a>
          <?php endif; ?>
          <a class="btn btn-outline-secondary w-100 mt-2" href="../jogo.php?id=<?= $id ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Ver página pública do jogo</a>
          <ul class="lc-tips">
            <li><i class="bi bi-lightning-charge"></i> O placar do portal atualiza sozinho a cada 5 segundos.</li>
            <li><i class="bi bi-arrow-counterclockwise"></i> Errou? Remova o gol na lista com o ícone de lixeira.</li>
          </ul>
        </aside>
      </div>

      <!-- EDIÇÃO EM LOTE (modo antigo, preservado) -->
      <details class="lc-avancado" <?= $posted ? 'open' : '' ?>>
        <summary><i class="bi bi-table"></i> Edição em lote <small>Ajustar vários jogadores de uma vez (inclui pênaltis, faltas e minutos)</small></summary>
        <?php $rows = $model['jogadores']; $oldGoals = sumulaGolsPorTime($model); ?>
        <header class="entry-roster-heading"><div><div><p>Altere os números e clique em salvar. Útil para lançar uma partida inteira depois que ela terminou.</p></div></div><label class="entry-search"><i class="bi bi-search" aria-hidden="true"></i><span class="visually-hidden">Encontrar jogador</span><input type="search" id="entry-search" placeholder="Buscar jogador..." autocomplete="off"></label></header>
        <form method="post" id="entry-form" data-live="<?= $live ? '1' : '0' ?>"><?= inputCsrf() ?><input type="hidden" name="versao" value="<?= h($posted['versao'] ?? $model['versao']) ?>"><div id="entry-validation" class="entry-validation" role="alertdialog" aria-modal="true" aria-labelledby="entry-validation-title" aria-describedby="entry-validation-message" tabindex="-1" hidden><section class="entry-validation-dialog"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i><div><strong id="entry-validation-title"></strong><span id="entry-validation-message"></span><button type="button" id="entry-validation-ack" class="btn btn-danger mt-2">Entendi, liberar correções</button></div></section></div><div class="entry-teams">
        <?php foreach ([[$casaId, $j['casa'], (int) $j['gols_casa'], 'Mandante'], [$foraId, $j['fora'], (int) $j['gols_fora'], 'Visitante']] as [$tid, $name, $score, $lado]): ?>
          <section class="entry-team" data-team="<?= $tid ?>" data-score="<?= $score ?>" data-base="<?= max(0, $score - $oldGoals[$tid]) ?>"><header><span class="entry-team-label"><?= h($lado) ?></span><h3><?= h($name) ?></h3><p class="entry-progress"></p></header><div class="entry-player-list">
          <?php $count = 0; foreach ($rows as $key => $player): if ($player['time_id'] !== $tid) continue; $count++; $values = $player; $minuteValues = $player['minutos'];
              if ($posted && isset($posted['jogadores'][$key]) && is_array($posted['jogadores'][$key])) foreach (['normal','penalti','falta','contra','assistencias'] as $f) $values[$f] = max(0, min(99, (int) ($posted['jogadores'][$key][$f] ?? 0)));
              if ($posted && isset($posted['eventos'][$key]) && is_array($posted['eventos'][$key])) foreach (['normal','assistencias'] as $f) if (isset($posted['eventos'][$key][$f]) && is_array($posted['eventos'][$key][$f])) $minuteValues[$f] = $posted['eventos'][$key][$f]; ?>
            <article class="entry-player"><h4><?= $player['numero'] !== null ? '<span class="entry-shirt">' . (int) $player['numero'] . '</span>' : '' ?><?= h($player['nome']) ?></h4><?php if ($player['historico']): ?><small>Jogador com registros nesta partida; mantido para preservar o histórico.</small><?php endif; ?>
            <div class="entry-main-counts"><?php sumulaContador($key, 'normal', $values['normal'], 'Gols de jogada', $player['nome'], $minuteValues['normal']); sumulaContador($key, 'assistencias', $values['assistencias'], 'Assistências', $player['nome'], $minuteValues['assistencias']); ?></div>
            <?php foreach (['penalti','falta','contra'] as $field): ?><input type="hidden" name="jogadores[<?= h($key) ?>][<?= h($field) ?>]" value="<?= (int) $values[$field] ?>" data-field="<?= h($field) ?>"><?php endforeach; ?></article>
          <?php endforeach; if (!$count): ?><p class="p-3">Nenhum jogador cadastrado. <a href="jogadores.php?time_id=<?= $tid ?>">Cadastrar jogadores</a>.</p><?php endif; ?></div></section>
        <?php endforeach; ?></div><div class="entry-save"><div><strong id="entry-dirty" role="status">Confira os números antes de salvar.</strong><small>Você pode salvar o preenchimento parcial e completar depois.</small></div><div class="d-flex gap-2 flex-wrap"><button type="submit" class="btn btn-primary btn-lg">Salvar edição em lote</button></div></div></form>
      </details>

      <!-- MODAL: REGISTRAR GOL -->
      <div class="modal fade" id="modalGol" tabindex="-1" aria-labelledby="modalGolTitulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
          <form method="post" class="modal-content lc-modal" id="formGol" novalidate>
            <?= inputCsrf() ?>
            <input type="hidden" name="acao" value="gol">
            <input type="hidden" name="versao" value="<?= h($model['versao']) ?>">
            <input type="hidden" name="time_gol" id="golTime">
            <div class="modal-header">
              <h2 class="modal-title" id="modalGolTitulo"><i class="bi pc-ico-bola"></i> <span>Gol do <span id="golTimeNome"></span></span></h2>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
              <fieldset class="lc-field">
                <legend><span>1</span> Como foi o gol?</legend>
                <div class="lc-chips lc-tipos">
                  <?php foreach ($tiposGol as $tipo => $rotulo): ?>
                    <label><input type="radio" name="tipo" value="<?= $tipo ?>" <?= $tipo === 'normal' ? 'checked' : '' ?>><span><?= $tipo === 'normal' ? 'Jogada normal' : $rotulo ?></span></label>
                  <?php endforeach; ?>
                </div>
                <p class="lc-contra-aviso" id="avisoContra" hidden><i class="bi bi-info-circle"></i> Gol contra: escolha abaixo o jogador do <b id="avisoContraTime"></b> que mandou a bola para o próprio gol.</p>
              </fieldset>

              <fieldset class="lc-field">
                <legend><span>2</span> Quem marcou?</legend>
                <?php foreach ([$casaId, $foraId] as $tid): ?>
                  <div class="lc-chips lc-players" data-lista-autor="<?= $tid ?>" hidden>
                    <?php foreach ($jogadoresPorTime[$tid] as $key => $p): ?>
                      <label><input type="radio" name="autor" value="<?= h($key) ?>"><span><?= $p['numero'] !== null ? '<b>' . (int) $p['numero'] . '</b>' : '' ?><?= h($p['nome']) ?></span></label>
                    <?php endforeach; ?>
                    <?php if (!$jogadoresPorTime[$tid]): ?><p class="lc-hint">Este time não tem jogadores cadastrados. <a href="jogadores.php">Cadastrar jogadores</a></p><?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </fieldset>

              <fieldset class="lc-field" id="campoAssist">
                <legend><span>3</span> Quem deu o passe? <small>(opcional)</small></legend>
                <?php foreach ([$casaId, $foraId] as $tid): ?>
                  <div class="lc-chips lc-players lc-assist" data-lista-assist="<?= $tid ?>" hidden>
                    <label><input type="radio" name="assistente" value="" checked><span><i class="bi bi-dash-circle"></i> Sem assistência</span></label>
                    <?php foreach ($jogadoresPorTime[$tid] as $key => $p): ?>
                      <label><input type="radio" name="assistente" value="<?= h($key) ?>"><span><?= $p['numero'] !== null ? '<b>' . (int) $p['numero'] . '</b>' : '' ?><?= h($p['nome']) ?></span></label>
                    <?php endforeach; ?>
                  </div>
                <?php endforeach; ?>
              </fieldset>

              <?php if ($live): ?>
              <p class="lc-auto-min"><i class="bi bi-stopwatch" aria-hidden="true"></i> <span>O minuto do gol é registrado <b>automaticamente</b> pelo relógio da partida: <b id="golMinutoAuto"></b></span></p>
              <?php else: ?>
              <fieldset class="lc-field">
                <legend><span id="numMinuto">4</span> Em que minuto?</legend>
                <div class="lc-minute">
                  <button type="button" data-min="-1" aria-label="Menos um minuto">−</button>
                  <input type="number" name="minuto" id="golMinuto" min="0" max="150" inputmode="numeric" required aria-describedby="golMinutoAjuda">
                  <button type="button" data-min="1" aria-label="Mais um minuto">+</button>
                  <small id="golMinutoAjuda">Informe o minuto do gol.</small>
                </div>
              </fieldset>
              <?php endif; ?>
              <div class="alert alert-danger mb-0" id="golErro" role="alert" hidden></div>
            </div>
            <div class="modal-footer">
              <div class="lc-resumo" id="golResumo" aria-live="polite"></div>
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
              <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-check2-circle"></i> Confirmar gol</button>
            </div>
          </form>
        </div>
      </div>
    <?php endif; ?>
<?php endif; ?>
  </div>
</div>
</div>
<script src="<?= url('vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="../js/main.js?v=<?= filemtime(__DIR__ . '/../js/main.js') ?>"></script>
<script src="../js/sumula.js?v=<?= filemtime(__DIR__ . '/../js/sumula.js') ?>"></script>
<script src="../js/lances.js?v=<?= filemtime(__DIR__ . '/../js/lances.js') ?>"></script>
</body>
</html>
