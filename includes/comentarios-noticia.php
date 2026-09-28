<?php
require_once __DIR__ . '/comunidade.php';
$retornoComentario = 'noticia.php?slug=' . rawurlencode($noticia['slug']) . '#comentarios';
?>
<section id="comentarios" class="community-panel mt-4" aria-labelledby="titulo-comentarios">
    <span class="eyebrow">A VOZ DA TORCIDA</span>
    <h2 id="titulo-comentarios">Comentários</h2>
    <?php if (!comunidadeDisponivel($pdo)): ?>
        <p class="mb-0">Os comentários estarão disponíveis em breve.</p>
    <?php else:
        $paginaComentarios = max(1, min(100000, (int) ($_GET['cp'] ?? 1)));
        $st = $pdo->prepare("SELECT COUNT(*) FROM comentarios c JOIN usuarios u ON u.id=c.usuario_id WHERE c.noticia_id=? AND c.status='aprovado' AND u.ativo=1");
        $st->execute([$noticia['id']]);
        $totalComentarios = (int) $st->fetchColumn();
        $paginaComentarios = min($paginaComentarios, max(1, (int) ceil($totalComentarios / 10)));
        $offsetComentarios = ($paginaComentarios - 1) * 10;
        $st = $pdo->prepare("SELECT c.*,u.nome FROM comentarios c JOIN usuarios u ON u.id=c.usuario_id WHERE c.noticia_id=? AND c.status='aprovado' AND u.ativo=1 ORDER BY c.criado_em DESC,c.id DESC LIMIT 10 OFFSET $offsetComentarios");
        $st->execute([$noticia['id']]);
        $comentariosPublicos = $st->fetchAll();
        $comentariosProprios = [];
        if (isLogado()) {
            $st = $pdo->prepare("SELECT c.*,u.nome FROM comentarios c JOIN usuarios u ON u.id=c.usuario_id WHERE c.noticia_id=? AND c.usuario_id=? AND c.status<>'aprovado' ORDER BY c.id DESC LIMIT 10");
            $st->execute([$noticia['id'], $_SESSION['usuario_id']]);
            $comentariosProprios = $st->fetchAll();
        }
    ?>
        <p class="community-muted">Converse sobre a notícia com respeito. Os comentários passam por aprovação antes de aparecerem para todos.</p>
        <?php if (isLogado()):
            $rascunho = $_SESSION['rascunho_comentario'] ?? [];
            $textoRascunho = (int) ($rascunho['noticia_id'] ?? 0) === (int) $noticia['id'] ? ($rascunho['conteudo'] ?? '') : '';
        ?>
        <form action="<?= url('acoes-conta.php') ?>" method="post" class="comment-form">
            <?= inputCsrf() ?>
            <input type="hidden" name="acao" value="comentar">
            <input type="hidden" name="noticia_id" value="<?= (int) $noticia['id'] ?>">
            <input type="hidden" name="retorno" value="<?= h($retornoComentario) ?>">
            <label class="form-label" for="comentario-texto">Seu comentário</label>
            <textarea id="comentario-texto" name="conteudo" class="form-control" rows="4" minlength="3" maxlength="1000" required aria-describedby="comentario-ajuda" placeholder="O que você achou desta notícia?"><?= h($textoRascunho) ?></textarea>
            <div class="community-actions mt-3"><small id="comentario-ajuda" class="community-muted">De 3 a 1.000 caracteres. Seu nome ficará visível.</small><button class="btn btn-primary" type="submit"><i class="bi bi-send"></i> Enviar comentário</button></div>
        </form>
        <?php elseif (isAdmin()): ?>
            <a class="btn btn-outline-primary mb-3" href="<?= url('admin/comentarios.php') ?>">Gerenciar comentários</a>
            <p class="community-muted">Para participar como leitor, saia do painel e entre com uma conta de usuário.</p>
        <?php else: ?>
        <div class="community-invite"><i class="bi bi-chat-square-heart" aria-hidden="true"></i><div><strong>Sua opinião faz parte do jogo.</strong><p>Entre ou crie uma conta gratuita para comentar e escolher seu time favorito.</p><div class="d-flex flex-wrap gap-2"><a class="btn btn-primary" href="<?= url('login.php?retorno=' . rawurlencode($retornoComentario)) ?>">Entrar para comentar</a><a class="btn btn-outline-primary" href="<?= url('cadastro.php?retorno=' . rawurlencode($retornoComentario)) ?>">Criar conta</a></div></div></div>
        <?php endif; ?>
        <?php if ($comentariosProprios): ?><h3 class="h6 mt-4">Seus envios recentes <span class="community-muted">· visíveis apenas para você</span></h3><?php endif; ?>
        <?php foreach (array_merge($comentariosProprios, $comentariosPublicos) as $comentario): ?>
        <article class="community-comment">
            <div class="community-actions"><strong><i class="bi bi-person-circle" aria-hidden="true"></i> <?= h($comentario['nome']) ?></strong><small class="community-muted"><?= dataFormatada($comentario['criado_em'], true) ?></small></div>
            <?php if ($comentario['status'] !== 'aprovado'): ?><span class="comment-status"><?= $comentario['status'] === 'pendente' ? 'Aguardando aprovação' : 'Não aprovado pela moderação' ?></span><?php endif; ?>
            <p class="comment-text"><?= h($comentario['conteudo']) ?></p>
            <?php if ((int) ($comentario['usuario_id']) === (int) ($_SESSION['usuario_id'] ?? 0)): ?>
            <form action="<?= url('acoes-conta.php') ?>" method="post">
                <?= inputCsrf() ?><input type="hidden" name="acao" value="excluir_comentario"><input type="hidden" name="comentario_id" value="<?= (int) $comentario['id'] ?>"><input type="hidden" name="retorno" value="<?= h($retornoComentario) ?>"><button type="submit" class="btn btn-sm btn-outline-secondary">Excluir meu comentário</button>
            </form>
            <?php endif; ?>
        </article>
        <?php endforeach; ?>
        <?php if (!$totalComentarios): ?><p class="community-muted mt-4 mb-0">Ainda não há comentários publicados. Seja o primeiro a participar!</p><?php endif; ?>
        <?php if ($totalComentarios > 10): ?><nav class="community-actions mt-3" aria-label="Páginas de comentários">
            <?php if ($paginaComentarios > 1): ?><a href="<?= h(url('noticia.php?slug=' . rawurlencode($noticia['slug']) . '&cp=' . ($paginaComentarios - 1) . '#comentarios')) ?>">Anteriores</a><?php endif; ?>
            <small>Página <?= $paginaComentarios ?> de <?= (int) ceil($totalComentarios / 10) ?></small>
            <?php if ($paginaComentarios * 10 < $totalComentarios): ?><a href="<?= h(url('noticia.php?slug=' . rawurlencode($noticia['slug']) . '&cp=' . ($paginaComentarios + 1) . '#comentarios')) ?>">Próximos</a><?php endif; ?>
        </nav><?php endif; ?>
    <?php endif; ?>
</section>
