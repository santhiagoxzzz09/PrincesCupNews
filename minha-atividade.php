<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/comunidade.php';
requireLogin('minha-atividade.php');
$pdo = getDB();
$pageTitulo = 'Meus comentários';
$rotulos = ['todos' => 'Todos', 'pendente' => 'Em análise', 'aprovado' => 'Aprovados', 'rejeitado' => 'Não aprovados'];
$filtro = is_string($_GET['status'] ?? null) && isset($rotulos[$_GET['status']]) ? $_GET['status'] : 'todos';
$comentarios = []; $total = 0; $pagina = 1; $paginas = 1; $contagens = array_fill_keys(array_keys($rotulos), 0);
$disponivel = comunidadeDisponivel($pdo);
if ($disponivel) {
    $st = $pdo->prepare('SELECT status,COUNT(*) total FROM comentarios WHERE usuario_id=? GROUP BY status');
    $st->execute([$_SESSION['usuario_id']]);
    foreach ($st->fetchAll() as $grupo) { $contagens[$grupo['status']] = (int) $grupo['total']; $contagens['todos'] += (int) $grupo['total']; }
    $total = $contagens[$filtro]; $paginas = max(1, (int) ceil($total / 10));
    $pagina = max(1, min($paginas, (int) ($_GET['p'] ?? 1))); $offset = ($pagina - 1) * 10;
    $where = $filtro === 'todos' ? '' : ' AND c.status=?';
    $params = [$_SESSION['usuario_id']]; if ($filtro !== 'todos') $params[] = $filtro;
    $st = $pdo->prepare("SELECT c.*,n.titulo,n.slug,n.publicada FROM comentarios c JOIN noticias n ON n.id=c.noticia_id WHERE c.usuario_id=? $where ORDER BY c.criado_em DESC,c.id DESC LIMIT 10 OFFSET $offset");
    $st->execute($params); $comentarios = $st->fetchAll();
}
require 'includes/header.php';
?>
<section class="page-hero page-hero-pro"><div class="container"><div class="breadcrumb-pc"><a href="index.php">Início</a><span class="sep">/</span><span>Meus comentários</span></div><span class="page-kicker">Sua participação</span><h1>Meus comentários</h1><p>Veja os comentários que você enviou e quais já foram aprovados para aparecer nas notícias.</p></div></section>
<div class="container section-spacing page-shell-pro activity-shell">
    <p class="plain-help">Comentários novos são publicados automaticamente, com termos ofensivos substituídos por asteriscos. A organização ainda pode ocultar comentários que violem as regras da comunidade.</p>
    <div class="activity-tabs" role="navigation" aria-label="Filtrar meus comentários"><?php foreach ($rotulos as $valor => $rotulo): ?><a class="<?= $filtro === $valor ? 'active' : '' ?>" href="minha-atividade.php?status=<?= $valor ?>" <?= $filtro === $valor ? 'aria-current="page"' : '' ?>><?= $rotulo ?><span><?= $contagens[$valor] ?></span></a><?php endforeach; ?></div>
    <?php if (!$disponivel): ?><div class="community-panel"><h2>Participação em preparação</h2><p>Seu histórico de comentários estará disponível em breve.</p><a href="noticias.php" class="btn btn-primary">Explorar notícias</a></div>
    <?php elseif (!$comentarios): ?><div class="community-panel empty-participation"><i class="bi bi-chat-square-text" aria-hidden="true"></i><h2><?= $filtro === 'todos' ? 'Sua torcida tem voz' : 'Nenhum comentário nesta situação' ?></h2><p><?= $filtro === 'todos' ? 'Leia uma notícia e compartilhe sua opinião. Seus comentários aparecerão aqui.' : 'Escolha outro filtro para acompanhar seus envios.' ?></p><a href="<?= $filtro === 'todos' ? 'noticias.php' : 'minha-atividade.php' ?>" class="btn btn-primary"><?= $filtro === 'todos' ? 'Explorar notícias' : 'Ver todos os comentários' ?></a></div>
    <?php else: foreach ($comentarios as $c): ?>
    <article class="community-panel activity-card"><div class="community-actions"><span class="activity-status status-<?= h($c['status']) ?>"><?= ['pendente'=>'Aguardando aprovação','aprovado'=>'Aprovado','rejeitado'=>'Não aprovado'][$c['status']] ?></span><small class="community-muted"><?= dataFormatada($c['criado_em'], true) ?></small></div><h2 class="h5 mt-3"><?= h($c['titulo']) ?></h2><p class="comment-text"><?= h($c['conteudo']) ?></p><div class="community-actions"><?php if ($c['publicada']): ?><a href="<?= h(url('noticia.php?slug=' . rawurlencode($c['slug']) . '#comentarios')) ?>">Voltar à notícia <i class="bi bi-arrow-right"></i></a><?php else: ?><span class="community-muted small">Esta notícia não está disponível no portal.</span><?php endif; ?><form action="acoes-conta.php" method="post"><?= inputCsrf() ?><input type="hidden" name="acao" value="excluir_comentario"><input type="hidden" name="comentario_id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="retorno" value="minha-atividade.php"><button class="btn btn-sm btn-outline-secondary" type="submit" data-confirm="Excluir este comentário? Essa ação não pode ser desfeita.">Excluir comentário</button></form></div></article>
    <?php endforeach; endif; ?>
    <?php if ($paginas > 1): ?><nav class="community-actions mt-4" aria-label="Paginação da atividade"><?php if ($pagina > 1): ?><a class="btn btn-outline-primary" href="minha-atividade.php?status=<?= $filtro ?>&p=<?= $pagina-1 ?>">Anterior</a><?php endif; ?><span>Página <?= $pagina ?> de <?= $paginas ?></span><?php if ($pagina < $paginas): ?><a class="btn btn-outline-primary" href="minha-atividade.php?status=<?= $filtro ?>&p=<?= $pagina+1 ?>">Próxima</a><?php endif; ?></nav><?php endif; ?>
</div>
<?php require 'includes/footer.php'; ?>
