<?php
/**
 * PRINCES CUP NEWS — includes/partida-painel.php
 * Painel da ficha da partida. Usado por jogo.php e recarregado a cada 5 s por partida-dados.php.
 * Espera: $jogo, $statusNome, $temPlacar, $grupos (gols, assistencias, cartoes).
 */
$casaId = (int) $jogo['time_casa_id'];
$foraId = (int) $jogo['time_fora_id'];
$aoVivo = $jogo['status'] === 'em_andamento';

// Monta a linha do tempo: cada gol vira um lance; a assistência do mesmo time/minuto é ligada ao gol.
$lances = [];
$assistLivres = [];
foreach ($grupos['assistencias'] as $a) {
    for ($i = 0; $i < max(1, (int) $a['quantidade']); $i++) $assistLivres[] = $a + ['usada' => false];
}
$autoresPorLado = ['casa' => [], 'fora' => []];
$resumo = ['casa' => ['gols' => 0, 'assist' => 0, 'amarelos' => 0, 'vermelhos' => 0], 'fora' => ['gols' => 0, 'assist' => 0, 'amarelos' => 0, 'vermelhos' => 0]];
foreach ($grupos['gols'] as $g) {
    for ($i = 0; $i < max(1, (int) $g['gols']); $i++) {
        $contra = $g['tipo'] === 'contra';
        $timeGol = $contra ? ((int) $g['time_id'] === $casaId ? $foraId : $casaId) : (int) $g['time_id'];
        $lado = $timeGol === $casaId ? 'casa' : 'fora';
        $assist = null;
        if (!$contra) {
            foreach ($assistLivres as &$a) {
                if (!$a['usada'] && (int) $a['time_id'] === $timeGol && $a['minuto'] === $g['minuto']) { $a['usada'] = true; $assist = $a; break; }
            }
            unset($a);
        }
        $nome = $g['apelido'] ?: $g['nome'];
        $lances[] = ['tipo' => 'gol', 'subtipo' => $g['tipo'], 'minuto' => $g['minuto'], 'lado' => $lado, 'nome' => $nome, 'jogador_id' => $g['jogador_id'], 'assist' => $assist];
        $chaveAutor = $nome . ($contra ? ' (contra)' : '');
        $autoresPorLado[$lado][$chaveAutor][] = $g['minuto'] !== null ? (int) $g['minuto'] . '′' : null;
        $resumo[$lado]['gols']++;
    }
}
foreach ($assistLivres as $a) {
    $lado = (int) $a['time_id'] === $casaId ? 'casa' : 'fora';
    $resumo[$lado]['assist']++;
    if (!$a['usada']) $lances[] = ['tipo' => 'assist', 'minuto' => $a['minuto'], 'lado' => $lado, 'nome' => $a['apelido'] ?: $a['nome'], 'jogador_id' => $a['jogador_id']];
}
foreach ($grupos['cartoes'] as $c) {
    $lado = (int) $c['time_id'] === $casaId ? 'casa' : 'fora';
    $resumo[$lado][$c['tipo'] === 'amarelo' ? 'amarelos' : 'vermelhos']++;
    $lances[] = ['tipo' => 'cartao', 'subtipo' => $c['tipo'], 'minuto' => $c['minuto'], 'lado' => $lado, 'nome' => $c['apelido'] ?: $c['nome'], 'jogador_id' => $c['jogador_id']];
}
usort($lances, fn($a, $b) => ($a['minuto'] ?? 999) <=> ($b['minuto'] ?? 999));
// "Cadu 12′ 40′" ou "Cadu ×4" quando não há minuto registrado
foreach ($autoresPorLado as $lado => $autores) {
    $texto = [];
    foreach ($autores as $nome => $minutos) {
        $comMinuto = array_filter($minutos);
        $semMinuto = count($minutos) - count($comMinuto);
        $texto[] = $nome . ($comMinuto ? ' ' . implode(' ', $comMinuto) : '') . ($semMinuto > 1 || ($semMinuto && $comMinuto) ? ' ×' . ($comMinuto ? $semMinuto : count($minutos)) : '');
    }
    $autoresPorLado[$lado] = $texto;
}

// Contagem regressiva simples para jogos que ainda não começaram
$inicio = strtotime($jogo['data_hora']);
$faltam = $inicio - time();
if ($faltam > 86400 * 2) $quando = 'Faltam ' . (int) ceil($faltam / 86400) . ' dias';
elseif ($faltam > 86400) $quando = 'É amanhã, às ' . date('H:i', $inicio);
elseif ($faltam > 0 && date('Y-m-d', $inicio) === date('Y-m-d')) $quando = 'É hoje, às ' . date('H:i', $inicio);
elseif ($faltam > 0) $quando = 'Amanhã, às ' . date('H:i', $inicio);
else $quando = 'Aguardando o início';
$diasSemana = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
?>
<section class="mt-board is-<?= h($jogo['status']) ?>" aria-label="Placar da partida">
    <div class="mt-board-top">
        <span class="mt-status"><i aria-hidden="true"></i><?= h($aoVivo ? 'Ao vivo' : $statusNome) ?></span>
        <span>Rodada <?= (int) $jogo['rodada'] ?></span>
        <?php if (!empty($jogo['inicio_em'])): $clockStart = strtotime($jogo['inicio_em']); $clockEnd = !empty($jogo['fim_em']) ? strtotime($jogo['fim_em']) : null; ?>
            <span class="mt-clock match-detail-clock" data-match-clock data-clock-start="<?= $clockStart ?>" data-clock-end="<?= $clockEnd ?: '' ?>" aria-label="Minuto da partida"><?= sprintf('%02d′', (int) floor(max(0, ($clockEnd ?? time()) - $clockStart) / 60)) ?></span>
        <?php endif; ?>
    </div>
    <div class="mt-board-main">
        <?php foreach (['casa', 'placar', 'fora'] as $slot): if ($slot === 'placar'): ?>
            <div class="mt-score">
                <?php if ($temPlacar): ?>
                    <strong><span><?= (int) $jogo['gols_casa'] ?></span><i>×</i><span><?= (int) $jogo['gols_fora'] ?></span></strong>
                    <small><?= $aoVivo ? 'Placar ao vivo' : 'Placar final' ?></small>
                <?php else: ?>
                    <strong class="mt-vs">VS</strong>
                    <small><?= h($jogo['status'] === 'agendado' ? $quando : $statusNome) ?></small>
                <?php endif; ?>
            </div>
        <?php else: $tid = $slot === 'casa' ? $casaId : $foraId; ?>
            <a class="mt-team" href="<?= url('time.php?id=' . $tid) ?>">
                <span class="mt-crest"><?= escudoTime($jogo['esc_' . $slot], $jogo['sigla_' . $slot]) ?></span>
                <strong><?= h($jogo[$slot]) ?></strong>
                <small><?= $slot === 'casa' ? 'Mandante' : 'Visitante' ?></small>
                <?php if ($autoresPorLado[$slot]): ?>
                    <span class="mt-scorers"><i class="bi bi-dribbble" aria-hidden="true"></i> <?= h(implode(', ', $autoresPorLado[$slot])) ?></span>
                <?php endif; ?>
            </a>
        <?php endif; endforeach; ?>
    </div>
    <div class="mt-board-info">
        <span><i class="bi bi-calendar-event" aria-hidden="true"></i> <?= ucfirst($diasSemana[(int) date('w', $inicio)]) ?>, <?= date('d/m/Y', $inicio) ?></span>
        <span><i class="bi bi-clock" aria-hidden="true"></i> <?= date('H:i', $inicio) ?></span>
        <span><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= h($jogo['local'] ?: 'Local a definir') ?></span>
    </div>
</section>

<?php if ($jogo['observacoes']): ?>
    <aside class="mt-note"><i class="bi bi-info-circle" aria-hidden="true"></i><p><?= h($jogo['observacoes']) ?></p></aside>
<?php endif; ?>

<?php if (!$temPlacar): ?>
    <section class="mt-card mt-waiting">
        <i class="bi <?= $jogo['status'] === 'cancelado' ? 'bi-x-octagon' : 'bi-hourglass-split' ?>" aria-hidden="true"></i>
        <h2><?= $jogo['status'] === 'cancelado' ? 'Partida cancelada' : ($jogo['status'] === 'adiado' ? 'Partida adiada' : 'A bola ainda não rolou') ?></h2>
        <p><?= $jogo['status'] === 'cancelado' || $jogo['status'] === 'adiado' ? 'Consulte o calendário para conferir os demais confrontos.' : 'Quando a organização iniciar a partida, o placar, os gols e os cartões aparecem aqui sozinhos, sem precisar recarregar a página.' ?></p>
    </section>
<?php else: ?>
    <div class="mt-grid">
        <section class="mt-card" aria-labelledby="mt-lances-titulo">
            <header class="mt-card-head"><h2 id="mt-lances-titulo">Lance a lance</h2><span><?= count($lances) ?> registro<?= count($lances) === 1 ? '' : 's' ?></span></header>
            <?php if (!$lances): ?>
                <p class="mt-empty"><i class="bi bi-stopwatch" aria-hidden="true"></i> Nenhum lance registrado ainda.</p>
            <?php else: ?>
                <div class="mt-legend" aria-hidden="true"><span><?= h($jogo['sigla_casa'] ?: $jogo['casa']) ?></span><span><?= h($jogo['sigla_fora'] ?: $jogo['fora']) ?></span></div>
                <ol class="mt-timeline">
                    <?php foreach ($lances as $l): ?>
                        <li class="is-<?= $l['lado'] ?> mt-<?= $l['tipo'] ?>">
                            <div class="mt-event">
                                <span class="mt-icon <?= $l['tipo'] === 'cartao' ? 'card-' . h($l['subtipo']) : '' ?>" aria-hidden="true"><?php if ($l['tipo'] === 'gol'): ?><i class="bi bi-dribbble"></i><?php elseif ($l['tipo'] === 'assist'): ?><i class="bi bi-arrow-return-right"></i><?php else: ?><b></b><?php endif; ?></span>
                                <div>
                                    <a href="<?= url('jogador.php?id=' . (int) $l['jogador_id']) ?>"><?= h($l['nome']) ?></a>
                                    <small>
                                        <?php if ($l['tipo'] === 'gol'): ?>
                                            <?= ['normal' => 'Gol', 'penalti' => 'Gol de pênalti', 'falta' => 'Gol de falta', 'contra' => 'Gol contra'][$l['subtipo']] ?>
                                            <?php if ($l['assist']): ?> · passe de <?= h($l['assist']['apelido'] ?: $l['assist']['nome']) ?><?php endif; ?>
                                        <?php elseif ($l['tipo'] === 'assist'): ?>Assistência
                                        <?php else: ?><?= ['amarelo' => 'Cartão amarelo', 'vermelho' => 'Cartão vermelho', 'amarelo_vermelho' => 'Segundo amarelo'][$l['subtipo']] ?><?php endif; ?>
                                    </small>
                                </div>
                            </div>
                            <span class="mt-minute"><?= $l['minuto'] !== null ? (int) $l['minuto'] . '′' : '–' ?></span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>

        <section class="mt-card" aria-labelledby="mt-resumo-titulo">
            <header class="mt-card-head"><h2 id="mt-resumo-titulo">Resumo do jogo</h2></header>
            <div class="mt-compare-head"><span><?= escudoTime($jogo['esc_casa'], $jogo['sigla_casa']) ?></span><span><?= escudoTime($jogo['esc_fora'], $jogo['sigla_fora']) ?></span></div>
            <?php foreach (['gols' => 'Gols', 'assist' => 'Assistências', 'amarelos' => 'Cartões amarelos', 'vermelhos' => 'Cartões vermelhos'] as $k => $rotulo):
                $a = $resumo['casa'][$k]; $b = $resumo['fora'][$k]; $total = max(1, $a + $b); ?>
                <div class="mt-compare">
                    <div class="mt-compare-nums"><strong class="<?= $a > $b ? 'lead' : '' ?>"><?= $a ?></strong><span><?= $rotulo ?></span><strong class="<?= $b > $a ? 'lead' : '' ?>"><?= $b ?></strong></div>
                    <div class="mt-compare-bar<?= $a + $b === 0 ? ' is-zero' : '' ?>" aria-hidden="true"><i style="width:<?= $a + $b === 0 ? 50 : round($a / $total * 100) ?>%"></i><i style="width:<?= $a + $b === 0 ? 50 : round($b / $total * 100) ?>%"></i></div>
                </div>
            <?php endforeach; ?>
        </section>
    </div>
<?php endif; ?>
