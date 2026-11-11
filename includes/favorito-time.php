<?php
require_once __DIR__ . '/comunidade.php';
if (!empty($time['ativo']) && comunidadeDisponivel($pdo)):
    $favoritoAtual = isLogado() ? timeFavorito($pdo, (int) $_SESSION['usuario_id']) : null;
    $ehFavorito = $favoritoAtual && (int) $favoritoAtual['id'] === (int) $time['id'];
?>
<div class="community-panel community-actions mb-4">
    <div><strong><i class="bi bi-star<?= $ehFavorito ? '-fill' : '' ?>" aria-hidden="true"></i> <?= $ehFavorito ? 'Este é o seu time favorito' : 'É para essa equipe que você torce?' ?></strong><p class="community-muted mb-0">Salve seu time para acompanhar a posição e o próximo jogo no perfil.</p></div>
    <?php if (isLogado()): ?>
    <form action="<?= url('acoes-conta.php') ?>" method="post">
        <?= inputCsrf() ?><input type="hidden" name="acao" value="favorito"><input type="hidden" name="time_id" value="<?= $ehFavorito ? 0 : (int) $time['id'] ?>"><input type="hidden" name="retorno" value="time.php?id=<?= (int) $time['id'] ?>"><button type="submit" class="btn btn-<?= $ehFavorito ? 'outline-primary' : 'primary' ?>"><?= $ehFavorito ? 'Remover favorito' : 'Escolher como favorito' ?></button>
    </form>
    <?php elseif (!isAdmin()): ?><a class="btn btn-primary" href="<?= url('login.php?retorno=' . rawurlencode('time.php?id=' . $time['id'])) ?>">Entrar para favoritar</a><?php endif; ?>
</div>
<?php endif; ?>
