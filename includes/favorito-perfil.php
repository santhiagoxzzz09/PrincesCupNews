<?php
require_once __DIR__ . '/comunidade.php';
?>
<section class="community-panel mt-4" id="meu-time" aria-labelledby="titulo-meu-time">
    <span class="eyebrow">MINHA TORCIDA</span><h2 id="titulo-meu-time">Meu time favorito</h2>
    <?php if (!comunidadeDisponivel($pdo)): ?><p>Você poderá escolher seu time em breve.</p>
    <?php else:
        $favorito = timeFavorito($pdo, (int) $_SESSION['usuario_id']);
        $equipesFavorito = $pdo->query('SELECT id,nome FROM times WHERE ativo=1 ORDER BY nome')->fetchAll();
        $proximoJogo = null;
        if ($favorito) {
            $st = $pdo->prepare("SELECT j.*,tc.nome casa,tf.nome fora FROM jogos j JOIN times tc ON tc.id=j.time_casa_id JOIN times tf ON tf.id=j.time_fora_id WHERE (j.time_casa_id=? OR j.time_fora_id=?) AND j.status='agendado' AND j.data_hora>=NOW() AND tc.ativo=1 AND tf.ativo=1 ORDER BY j.data_hora,j.id LIMIT 1");
            $st->execute([$favorito['id'], $favorito['id']]);
            $proximoJogo = $st->fetch();
        }
    ?>
    <p class="community-muted">Escolha uma equipe e tenha as informações dela sempre à mão. Você pode trocar quando quiser.</p>
    <?php if ($favorito): ?>
        <div class="favorite-summary"><div class="favorite-shield"><?= escudoTime($favorito['escudo'], $favorito['sigla']) ?></div><div><a href="<?= url('time.php?id=' . $favorito['id']) ?>" class="favorite-name"><?= h($favorito['nome']) ?></a><p class="mb-0"><?= $favorito['posicao'] ? (int) $favorito['posicao'] . 'º na classificação · ' . (int) $favorito['pontos'] . ' pontos' : 'Classificação ainda não disponível' ?></p></div></div>
        <div class="favorite-fixture"><span class="eyebrow">PRÓXIMO JOGO</span>
        <?php if ($proximoJogo): ?><h3 class="h5"><?= h($proximoJogo['casa']) ?> × <?= h($proximoJogo['fora']) ?></h3><p class="mb-0"><?= dataFormatada($proximoJogo['data_hora'], true) ?> · <?= h($proximoJogo['local'] ?: 'Local a definir') ?></p>
        <?php else: ?><p class="mb-0">Nenhum próximo jogo agendado para esta equipe.</p><?php endif; ?>
        <a href="<?= url($proximoJogo ? 'jogo.php?id=' . $proximoJogo['id'] : 'jogos.php') ?>" class="d-inline-block mt-2"><?= $proximoJogo ? 'Ver detalhes da partida' : 'Ver calendário de jogos' ?> <i class="bi bi-arrow-right"></i></a></div>
    <?php else: ?><div class="favorite-fixture"><i class="bi bi-star" aria-hidden="true"></i> Você ainda não escolheu seu time.</div><?php endif; ?>
    <form action="<?= url('acoes-conta.php') ?>" method="post" class="favorite-form">
        <?= inputCsrf() ?><input type="hidden" name="acao" value="favorito"><input type="hidden" name="retorno" value="perfil.php#meu-time">
        <div><label class="form-label" for="time-favorito">Equipe favorita</label><select class="form-select" id="time-favorito" name="time_id"><option value="0">Sem time favorito</option><?php foreach ($equipesFavorito as $e): ?><option value="<?= (int) $e['id'] ?>" <?= (int) ($favorito['id'] ?? 0) === (int) $e['id'] ? 'selected' : '' ?>><?= h($e['nome']) ?></option><?php endforeach; ?></select></div>
        <button type="submit" class="btn btn-primary"><i class="bi bi-star"></i> Salvar preferência</button>
    </form>
    <?php endif; ?>
</section>
