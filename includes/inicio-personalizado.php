<?php
require_once __DIR__ . '/personalizacao.php';
if (isLogado() && comunidadeDisponivel($pdo)):
    $resumoTorcida = resumoTorcida($pdo, (int) $_SESSION['usuario_id']);
?>
<section class="container personal-home" aria-labelledby="minha-torcida-titulo">
    <div class="personal-heading"><div><span class="eyebrow">SUA EXPERIÊNCIA</span><h2 id="minha-torcida-titulo">Meu time favorito</h2></div></div>
    <?php if (!$resumoTorcida): ?>
        <div class="community-panel favorite-empty-state">
            <span class="favorite-empty-icon"><i class="bi bi-shield-shaded" aria-hidden="true"></i></span>
            <div class="favorite-empty-copy">
                <span class="eyebrow">PERSONALIZE SUA TORCIDA</span>
                <h3>Qual time tem seu coração?</h3>
                <p>Escolha sua equipe para ver a classificação, os resultados e os próximos jogos direto no seu início.</p>
            </div>
            <a class="btn btn-primary" href="<?= url('perfil.php#meu-time') ?>"><i class="bi bi-star" aria-hidden="true"></i> Escolher meu time</a>
        </div>
    <?php else: $timeTorcida = $resumoTorcida['time']; ?>
        <div class="personal-grid">
            <article class="personal-team"><div class="favorite-shield"><?= escudoTime($timeTorcida['escudo'], $timeTorcida['sigla']) ?></div><div><span class="eyebrow">MEU TIME</span><h3><a href="<?= url('time.php?id=' . $timeTorcida['id']) ?>"><?= h($timeTorcida['nome']) ?></a></h3><p><?= $timeTorcida['posicao'] ? (int) $timeTorcida['posicao'] . 'º lugar · ' . (int) $timeTorcida['pontos'] . ' pontos' : 'Classificação a definir' ?></p><a href="<?= url('perfil.php#meu-time') ?>" class="small">Trocar meu time</a></div></article>
            <?php foreach (['ultimo' => 'ÚLTIMO RESULTADO', 'proximo' => 'PRÓXIMO JOGO'] as $chave => $rotulo): $partidaTorcida = $resumoTorcida[$chave]; ?>
            <article class="personal-fixture"><span class="eyebrow is-info"><?= $chave === 'proximo' && !empty($partidaTorcida['horario_passado']) ? 'AGENDAMENTO PENDENTE' : $rotulo ?></span><?php if ($partidaTorcida): ?><h3><?= h($partidaTorcida['casa']) ?> <span><?= $chave === 'ultimo' ? (int) $partidaTorcida['gols_casa'] . ' × ' . (int) $partidaTorcida['gols_fora'] : '×' ?></span> <?= h($partidaTorcida['fora']) ?></h3><p><?= dataFormatada($partidaTorcida['data_hora'], true) ?></p><?php if ($chave === 'proximo' && !empty($partidaTorcida['horario_passado'])): ?><p class="community-muted small">O horário cadastrado já passou. Aguardando atualização da organização.</p><?php endif; ?><a href="<?= url('jogo.php?id=' . $partidaTorcida['id']) ?>">Ver detalhes do jogo <i class="bi bi-arrow-right"></i></a><?php else: ?><h3><?= $chave === 'ultimo' ? 'A estreia está por vir' : 'Aguardando a próxima rodada' ?></h3><p><?= $chave === 'ultimo' ? 'Ainda não há resultados desta equipe.' : 'Nenhum próximo jogo agendado.' ?></p><a href="<?= url('jogos.php') ?>">Consultar calendário</a><?php endif; ?></article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>
