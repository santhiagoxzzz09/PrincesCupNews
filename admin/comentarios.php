<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/comunidade.php';
require_once 'includes/layout.php';
requireAdmin();
$pdo = getDB();
if (!comunidadeDisponivel($pdo)) {
    adminInicio('Comentários');
    echo '<div class="alert alert-warning">Atualize o portal executando ATUALIZAR_PROJETO.bat na pasta do projeto ou importe banco/atualizar_comunidade.sql no banco existente pelo phpMyAdmin.</div>';
    adminFim();
    exit;
}
$estados = ['pendente' => 'Pendentes', 'aprovado' => 'Aprovados', 'rejeitado' => 'Não aprovados'];
$filtro = is_string($_GET['status'] ?? null) && isset($estados[$_GET['status']]) ? $_GET['status'] : 'pendente';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $estado = $_POST['status'] ?? '';
    if (!is_string($estado) || !isset($estados[$estado])) {
        http_response_code(400);
        exit('Status inválido.');
    }
    $st = $pdo->prepare('UPDATE comentarios SET status=? WHERE id=?');
    $st->execute([$estado, (int) ($_POST['id'] ?? 0)]);
    redirecionar('comentarios.php?status=' . $filtro, 'Moderação atualizada.');
}
$st = $pdo->prepare('SELECT COUNT(*) FROM comentarios WHERE status=?');
$st->execute([$filtro]);
$total = (int) $st->fetchColumn();
$paginas = max(1, (int) ceil($total / 20));
$pagina = max(1, min($paginas, (int) ($_GET['p'] ?? 1)));
$offset = ($pagina - 1) * 20;
$st = $pdo->prepare("SELECT c.*,u.nome,u.ativo,n.titulo,n.slug,n.publicada FROM comentarios c JOIN usuarios u ON u.id=c.usuario_id JOIN noticias n ON n.id=c.noticia_id WHERE c.status=? ORDER BY c.criado_em,c.id LIMIT 20 OFFSET $offset");
$st->execute([$filtro]);
$comentarios = $st->fetchAll();
adminInicio('Comentários');
?>
<div class="community-panel mb-4"><span class="eyebrow">COMUNIDADE</span><h2>Moderação de comentários</h2><p class="community-muted mb-3">Aprove contribuições relacionadas à notícia. Recuse ofensas, spam e dados pessoais. Comentários aprovados só ficam públicos enquanto a notícia e a conta estiverem ativas.</p><nav class="d-flex flex-wrap gap-2" aria-label="Filtrar comentários"><?php foreach ($estados as $valor => $rotulo): ?><a class="btn btn-sm btn-<?= $filtro === $valor ? 'primary' : 'outline-primary' ?>" <?= $filtro === $valor ? 'aria-current="page"' : '' ?> href="comentarios.php?status=<?= $valor ?>"><?= $rotulo ?></a><?php endforeach; ?></nav></div>
<p><?= $total ?> comentário(s) · <?= h($estados[$filtro]) ?></p>
<?php if (!$comentarios): ?><div class="community-panel">Nenhum comentário nesta lista.</div><?php endif; ?>
<?php foreach ($comentarios as $c): ?>
<article class="community-panel mb-3" data-comentario-id="<?= (int) $c['id'] ?>">
    <div class="community-actions"><strong><?= h($c['nome']) ?><?= !$c['ativo'] ? ' · conta inativa' : '' ?></strong><small class="community-muted"><?= dataFormatada($c['criado_em'], true) ?></small></div>
    <p class="small mt-2">Notícia: <?php if ($c['publicada']): ?><a href="<?= h(url('noticia.php?slug=' . rawurlencode($c['slug']) . '#comentarios')) ?>"><?= h($c['titulo']) ?></a><?php else: ?><?= h($c['titulo']) ?> · não publicada<?php endif; ?></p>
    <p class="comment-text"><?= h($c['conteudo']) ?></p>
    <form method="post" action="comentarios.php?status=<?= $filtro ?>" class="d-flex flex-wrap gap-2">
        <?= inputCsrf() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
        <?php if ($c['status'] !== 'aprovado'): ?><button class="btn btn-success btn-sm" name="status" value="aprovado">Aprovar</button><?php endif; ?>
        <?php if ($c['status'] !== 'rejeitado'): ?><button class="btn btn-outline-danger btn-sm" name="status" value="rejeitado">Não aprovar</button><?php endif; ?>
        <?php if ($c['status'] !== 'pendente'): ?><button class="btn btn-outline-secondary btn-sm" name="status" value="pendente">Voltar para pendente</button><?php endif; ?>
    </form>
</article>
<?php endforeach; ?>
<?php if ($paginas > 1): ?><nav class="community-actions mt-3" aria-label="Paginação"><?php if ($pagina > 1): ?><a href="comentarios.php?status=<?= $filtro ?>&p=<?= $pagina - 1 ?>">Anterior</a><?php endif; ?><span>Página <?= $pagina ?> de <?= $paginas ?></span><?php if ($pagina < $paginas): ?><a href="comentarios.php?status=<?= $filtro ?>&p=<?= $pagina + 1 ?>">Próxima</a><?php endif; ?></nav><?php endif; ?>
<?php adminFim(); ?>
