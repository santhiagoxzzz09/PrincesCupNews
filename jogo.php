<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
$pdo = getDB();
$id = max(0, (int) ($_GET['id'] ?? 0));
$st = $pdo->prepare('SELECT j.*,tc.nome casa,tc.sigla sigla_casa,tc.escudo esc_casa,tf.nome fora,tf.sigla sigla_fora,tf.escudo esc_fora FROM jogos j JOIN times tc ON tc.id=j.time_casa_id JOIN times tf ON tf.id=j.time_fora_id WHERE j.id=?');
$st->execute([$id]); $jogo = $st->fetch();
if (!$jogo) {
    http_response_code(404); $pageTitulo = 'Partida não encontrada'; require 'includes/header.php';
    echo '<div class="container section-spacing page-shell-pro"><div class="community-panel empty-participation"><h1>Partida não encontrada</h1><p>Confira os confrontos disponíveis no calendário.</p><a href="jogos.php" class="btn btn-primary">Ver jogos</a></div></div>';
    require 'includes/footer.php'; exit;
}
$pageTitulo = $jogo['casa'] . ' × ' . $jogo['fora'];
$statusNome = ['agendado'=>'Agendado','em_andamento'=>'Em andamento','finalizado'=>'Finalizado','adiado'=>'Adiado','cancelado'=>'Cancelado'][$jogo['status']];
$temPlacar = in_array($jogo['status'], ['finalizado','em_andamento'], true);
$grupos = ['gols'=>[], 'assistencias'=>[], 'cartoes'=>[]];
// O painel lança estatísticas em jogos finalizados. Evita exibir registros legados de jogos reabertos.
if ($jogo['status'] === 'finalizado') {
    foreach (['gols'=>'artilheiros','assistencias'=>'assistencias','cartoes'=>'cartoes'] as $chave=>$tabela) {
        $st = $pdo->prepare("SELECT e.*,p.nome,p.apelido,t.nome equipe FROM $tabela e JOIN jogadores p ON p.id=e.jogador_id JOIN times t ON t.id=e.time_id WHERE e.jogo_id=? ORDER BY e.time_id,e.id");
        $st->execute([$id]); $grupos[$chave] = $st->fetchAll();
    }
}
require 'includes/header.php';
?>
<section class="page-hero page-hero-pro"><div class="container"><div class="breadcrumb-pc"><a href="index.php">Início</a><span class="sep">/</span><a href="jogos.php">Jogos</a><span class="sep">/</span><span>Rodada <?= (int) $jogo['rodada'] ?></span></div><span class="page-kicker">Ficha da partida</span><h1><?= h($pageTitulo) ?></h1><p><?= dataFormatada($jogo['data_hora'], true) ?> · <?= h($jogo['local'] ?: 'Local a definir') ?></p></div></section>
<div class="container section-spacing page-shell-pro match-detail-shell">
    <section class="match-detail-score" aria-label="Placar da partida"><div class="match-detail-top"><span>RODADA <?= (int) $jogo['rodada'] ?></span><span class="match-detail-status"><?= $statusNome ?></span></div><div class="match-detail-teams">
        <a class="detail-team" href="<?= url('time.php?id=' . $jogo['time_casa_id']) ?>"><?= escudoTime($jogo['esc_casa'], $jogo['sigla_casa']) ?><strong><?= h($jogo['casa']) ?></strong><small>Mandante</small></a>
        <div class="detail-score"><strong><?= $temPlacar ? h((string) ($jogo['gols_casa'] ?? '—')) . ' <span>×</span> ' . h((string) ($jogo['gols_fora'] ?? '—')) : '×' ?></strong><span><?= $temPlacar ? $statusNome : 'Placar a definir' ?></span></div>
        <a class="detail-team" href="<?= url('time.php?id=' . $jogo['time_fora_id']) ?>"><?= escudoTime($jogo['esc_fora'], $jogo['sigla_fora']) ?><strong><?= h($jogo['fora']) ?></strong><small>Visitante</small></a>
    </div></section>
    <?php if ($jogo['observacoes']): ?><aside class="community-panel mt-4"><h2 class="h5">Informações da partida</h2><p class="comment-text mb-0"><?= h($jogo['observacoes']) ?></p></aside><?php endif; ?>
    <?php if ($jogo['status'] !== 'finalizado'): ?><div class="community-panel mt-4"><h2 class="h5"><?= $jogo['status'] === 'cancelado' ? 'Partida cancelada' : 'Acompanhe os detalhes após a partida' ?></h2><p class="mb-0"><?= $jogo['status'] === 'cancelado' ? 'Consulte o calendário para conferir os demais confrontos.' : 'Gols, assistências e cartões serão exibidos quando o resultado final e as estatísticas forem cadastrados.' ?></p></div>
    <?php else: ?>
    <div class="match-events-grid">
        <?php foreach (['gols'=>['Gols','bi-bullseye'],'assistencias'=>['Assistências','bi-arrow-up-right-circle'],'cartoes'=>['Cartões','bi-file-fill']] as $chave=>[$titulo,$icone]): ?>
        <section class="community-panel event-panel"><h2><i class="bi <?= $icone ?>" aria-hidden="true"></i> <?= $titulo ?></h2>
            <?php if (!$grupos[$chave]): ?><p class="community-muted mb-0">Nenhum registro de <?= mb_strtolower($titulo) ?> para esta partida.</p><?php else: ?><ul class="event-list">
            <?php foreach ($grupos[$chave] as $evento): ?><li><div><a href="<?= url('jogador.php?id=' . $evento['jogador_id']) ?>"><?= h($evento['apelido'] ?: $evento['nome']) ?></a><small><?= h($evento['equipe']) ?></small><?php if ($chave === 'gols'): ?><small><?= ['normal'=>'Gol','penalti'=>'Pênalti','falta'=>'Falta','contra'=>'Gol contra · a favor do adversário'][$evento['tipo']] ?></small><?php elseif ($chave === 'cartoes'): ?><small><?= ['amarelo'=>'Amarelo','vermelho'=>'Vermelho','amarelo_vermelho'=>'Segundo amarelo / expulsão'][$evento['tipo']] ?><?= $evento['minuto'] !== null ? ' · ' . (int) $evento['minuto'] . ' min' : '' ?></small><?php endif; ?></div>
                <?php if ($chave !== 'cartoes'): ?><strong class="event-quantity"><?= (int) ($evento[$chave === 'gols' ? 'gols' : 'quantidade']) ?></strong><?php else: ?><span class="card-indicator <?= $evento['tipo'] === 'amarelo' ? 'yellow' : 'red' ?>" aria-hidden="true"></span><?php endif; ?></li><?php endforeach; ?></ul><?php endif; ?>
        </section>
        <?php endforeach; ?>
    </div><p class="community-muted small mt-3">Estatísticas registradas pela organização. O placar oficial pode ser atualizado antes do detalhamento dos lances.</p>
    <?php endif; ?>
    <div class="community-actions mt-4"><a href="jogos.php" class="btn btn-outline-primary"><i class="bi bi-arrow-left"></i> Calendário completo</a><a href="classificacao.php" class="btn btn-primary">Ver classificação</a></div>
</div>
<?php require 'includes/footer.php'; ?>
