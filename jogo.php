<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/icones-esporte.php';
require_once 'includes/auth.php';
requirePortalAccess('jogo.php?id=' . (int) ($_GET['id'] ?? 0));
$pdo = getDB();
$pdo->beginTransaction();
$id = max(0, (int) ($_GET['id'] ?? 0));
$st = $pdo->prepare('SELECT j.*,tc.nome casa,tc.sigla sigla_casa,tc.escudo esc_casa,tf.nome fora,tf.sigla sigla_fora,tf.escudo esc_fora FROM jogos j JOIN times tc ON tc.id=j.time_casa_id JOIN times tf ON tf.id=j.time_fora_id WHERE j.id=?');
$st->execute([$id]); $jogo = $st->fetch();
if (!$jogo) {
    $pdo->rollBack();
    http_response_code(404); $pageTitulo = 'Partida não encontrada'; require 'includes/header.php';
    echo '<div class="container section-spacing page-shell-pro"><div class="community-panel empty-participation"><h1>Partida não encontrada</h1><p>Confira os confrontos disponíveis no calendário.</p><a href="jogos.php" class="btn btn-primary">Ver jogos</a></div></div>';
    require 'includes/footer.php'; exit;
}
$pageTitulo = $jogo['casa'] . ' × ' . $jogo['fora'];
$pageDescricao = 'Placar, lances e resumo de ' . $jogo['casa'] . ' x ' . $jogo['fora'] . ', pela rodada ' . (int) $jogo['rodada'] . ' da Princes Cup.';
$pageClasse = 'match-page';
$statusNome = ['agendado'=>'Agendado','em_andamento'=>'Em andamento','finalizado'=>'Finalizado','adiado'=>'Adiado','cancelado'=>'Cancelado'][$jogo['status']];
$temPlacar = in_array($jogo['status'], ['finalizado','em_andamento'], true);
$grupos = ['gols'=>[], 'assistencias'=>[], 'cartoes'=>[]];
// A ficha mostra os registros salvos durante e depois da partida.
if ($temPlacar) {
    foreach (['gols'=>'artilheiros','assistencias'=>'assistencias','cartoes'=>'cartoes'] as $chave=>$tabela) {
        $st = $pdo->prepare("SELECT e.*,p.nome,p.apelido,t.nome equipe FROM $tabela e JOIN jogadores p ON p.id=e.jogador_id JOIN times t ON t.id=e.time_id WHERE e.jogo_id=? ORDER BY (e.minuto IS NULL),e.minuto,e.id");
        $st->execute([$id]); $grupos[$chave] = $st->fetchAll();
    }
}
$pdo->commit();
require 'includes/header.php';
?>
<div class="mt-page">
    <div class="mt-band"><div class="container"><nav class="breadcrumb-pc mt-crumbs" aria-label="Você está em"><a href="index.php">Início</a><span class="sep">/</span><a href="jogos.php">Jogos</a><span class="sep">/</span><span>Rodada <?= (int) $jogo['rodada'] ?></span></nav></div></div>
    <div class="container mt-shell">
        <div id="partida-painel" data-url="<?= h(url('partida-dados.php?id='.$id)) ?>"><?php require 'includes/partida-painel.php'; ?></div>
        <p id="partida-conexao" class="mt-live-note" role="status"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Esta página se atualiza sozinha a cada 5 segundos.</p>
        <script src="<?= url('js/partida-atualizacoes.js?v=' . filemtime(__DIR__ . '/js/partida-atualizacoes.js')) ?>" defer></script>
        <nav class="mt-links" aria-label="Mais opções">
            <a href="jogos.php"><i class="bi bi-calendar3" aria-hidden="true"></i> Calendário completo</a>
            <a href="classificacao.php"><i class="bi bi-list-ol" aria-hidden="true"></i> Classificação</a>
            <a href="time.php?id=<?= (int) $jogo['time_casa_id'] ?>"><i class="bi bi-shield" aria-hidden="true"></i> <?= h($jogo['casa']) ?></a>
            <a href="time.php?id=<?= (int) $jogo['time_fora_id'] ?>"><i class="bi bi-shield" aria-hidden="true"></i> <?= h($jogo['fora']) ?></a>
        </nav>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
