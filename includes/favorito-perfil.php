<?php
require_once __DIR__ . '/personalizacao.php';
?>
<section class="community-panel mt-4" id="meu-time" aria-labelledby="titulo-meu-time">
    <h2 id="titulo-meu-time">Meu time favorito</h2>
    <?php if (!comunidadeDisponivel($pdo)): ?><p>Você poderá escolher seu time em breve.</p>
    <?php else:
        $favorito = timeFavorito($pdo, (int) $_SESSION['usuario_id']);
        $equipesFavorito = $pdo->query('SELECT id,nome,sigla,escudo FROM times WHERE ativo=1 ORDER BY nome')->fetchAll();
        $proximoJogo = $favorito ? proximoJogoDoTime($pdo, (int) $favorito['id']) : null;
    ?>
    <p class="community-muted">Escolha uma equipe e tenha as informações dela sempre à mão. Você pode trocar quando quiser.</p>
    <?php if ($favorito): ?>
        <div class="favorite-summary"><div class="favorite-shield"><?= escudoTime($favorito['escudo'], $favorito['sigla']) ?></div><div><a href="<?= url('time.php?id=' . $favorito['id']) ?>" class="favorite-name"><?= h($favorito['nome']) ?></a><p class="mb-0"><?= $favorito['posicao'] ? (int) $favorito['posicao'] . 'º na classificação · ' . (int) $favorito['pontos'] . ' pontos' : 'Classificação ainda não disponível' ?></p></div></div>
        <div class="favorite-fixture"><span class="eyebrow is-info"><?= !empty($proximoJogo['horario_passado']) ? 'AGENDAMENTO PENDENTE' : 'PRÓXIMO JOGO' ?></span>
        <?php if ($proximoJogo): ?><h3 class="h5"><?= h($proximoJogo['casa']) ?> × <?= h($proximoJogo['fora']) ?></h3><p class="mb-0"><?= dataFormatada($proximoJogo['data_hora'], true) ?> · <?= h($proximoJogo['local'] ?: 'Local a definir') ?></p>
        <?php else: ?><p class="mb-0">Nenhum próximo jogo agendado para esta equipe.</p><?php endif; ?>
        <?php if (!empty($proximoJogo['horario_passado'])): ?><p class="community-muted small mt-2 mb-0">O horário cadastrado já passou. A partida continua agendada e aguarda atualização da organização.</p><?php endif; ?>
        <a href="<?= url($proximoJogo ? 'jogo.php?id=' . $proximoJogo['id'] : 'jogos.php') ?>" class="d-inline-block mt-2"><?= $proximoJogo ? 'Ver detalhes da partida' : 'Ver calendário de jogos' ?> <i class="bi bi-arrow-right"></i></a></div>
    <?php else: ?><div class="favorite-fixture"><i class="bi bi-star" aria-hidden="true"></i> Você ainda não escolheu seu time.</div><?php endif; ?>
    <form action="<?= url('acoes-conta.php') ?>" method="post" class="favorite-team-picker">
        <?= inputCsrf() ?><input type="hidden" name="acao" value="favorito"><input type="hidden" name="retorno" value="perfil.php#meu-time">
        <fieldset class="favorite-team-fieldset">
            <legend class="favorite-team-legend"><span><i class="bi bi-shield-heart" aria-hidden="true"></i> Meu time do coração</span><small>Selecione uma equipe</small></legend>
            <div class="favorite-team-grid">
                <?php foreach ($equipesFavorito as $e): ?>
                    <label class="favorite-team-option">
                        <input type="radio" name="time_id" value="<?= (int) $e['id'] ?>" <?= (int) ($favorito['id'] ?? 0) === (int) $e['id'] ? 'checked' : '' ?> required>
                        <span class="favorite-team-card">
                            <span class="favorite-team-crest"><?= escudoTime($e['escudo'], $e['sigla']) ?></span>
                            <span class="favorite-team-name" title="<?= h($e['nome']) ?>"><?= h($e['nome']) ?></span>
                        </span>
                    </label>
                <?php endforeach; ?>
                <label class="favorite-team-option favorite-team-none">
                    <input type="radio" name="time_id" value="0" required>
                    <span class="favorite-team-card">
                        <span class="favorite-team-crest"><i class="bi bi-shield-minus" aria-hidden="true"></i></span>
                        <span class="favorite-team-name">Sem preferência</span>
                    </span>
                </label>
            </div>
        </fieldset>
        <button type="submit" class="btn favorite-team-confirm" <?= !$favorito ? 'disabled' : '' ?>><i class="bi bi-check2" aria-hidden="true"></i> Confirmar</button>
    </form>
    <script<?= nonce() ?>>
    document.querySelectorAll('.favorite-team-picker').forEach(form => {
        const confirmButton = form.querySelector('.favorite-team-confirm');
        form.querySelectorAll('input[name="time_id"]').forEach(option => {
            option.addEventListener('change', () => {
                confirmButton.disabled = !form.querySelector('input[name="time_id"]:checked');
            });
        });
    });
    </script>
    <?php endif; ?>
</section>
