<?php
require_once __DIR__ . "/../includes/config.php";
require_once "../includes/db.php";
require_once "../includes/functions.php";
require_once "../includes/auth.php";
requireAdmin();

$pdo = getDB();
$acao = $_GET["acao"] ?? "listar";
$id = (int) ($_GET["editar"] ?? 0);
$erro = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigirCsrf();
    $postAcao = $_POST["acao"] ?? "";
    if ($postAcao === "excluir") {
        $del = $pdo->prepare("SELECT imagem FROM noticias WHERE id=?");
        $del->execute([(int) $_POST["id"]]);
        $delN = $del->fetch();
        if (
            $delN &&
            $delN["imagem"] &&
            file_exists("../img/" . $delN["imagem"])
        ) {
            unlink("../img/" . $delN["imagem"]);
        }
        $pdo->prepare("DELETE FROM noticias WHERE id=?")->execute([
            (int) $_POST["id"],
        ]);
        redirecionar("noticias.php", "Notícia excluída!");
    }
    if ($postAcao === "salvar") {
        $titulo = trim($_POST["titulo"] ?? "");
        $subtitulo = trim($_POST["subtitulo"] ?? "");
        $conteudo = sanitizarNoticia($_POST["conteudo"] ?? "");
        $categoria = $_POST["categoria"] ?? "geral";
        $destaque = isset($_POST["destaque"]) ? 1 : 0;
        $publicada = isset($_POST["publicada"]) ? 1 : 0;
        $editId = (int) ($_POST["edit_id"] ?? 0);
        $slug = gerarSlug($titulo);
        if (!$titulo || !trim(strip_tags($conteudo)) || mb_strlen($titulo)>250 || mb_strlen($subtitulo)>300 || !in_array($categoria,["geral","resultado","entrevista","transferencia","curiosidade"],true)) {
            $erro = "Informe título (até 250 caracteres), subtítulo (até 300), conteúdo e categoria válida.";
        } else {
            $imagem = null;
            if ($editId) {
                $atual = $pdo->prepare(
                    "SELECT imagem FROM noticias WHERE id=?",
                );
                $atual->execute([$editId]);
                $imagem = $atual->fetchColumn() ?: null;
            }
            if (!empty($_FILES["imagem"]["name"])) {
                try {
                    $imagem = uploadImagem($_FILES["imagem"], "../img/", 3072);
                } catch (Exception $e) {
                    $erro = $e->getMessage();
                }
            }
            if (!$erro) {
                $stmtSlug = $pdo->prepare(
                    "SELECT id FROM noticias WHERE slug=? AND id!=?",
                );
                $stmtSlug->execute([$slug, $editId]);
                if ($stmtSlug->fetch()) {
                    $slug .= "-" . time();
                }
                if ($editId) {
                    $pdo->prepare(
                        "UPDATE noticias SET titulo=?,subtitulo=?,slug=?,conteudo=?,imagem=?,categoria=?,destaque=?,publicada=?,admin_id=? WHERE id=?",
                    )->execute([
                        $titulo,
                        $subtitulo,
                        $slug,
                        $conteudo,
                        $imagem,
                        $categoria,
                        $destaque,
                        $publicada,
                        $_SESSION["admin_id"],
                        $editId,
                    ]);
                } else {
                    $pdo->prepare(
                        "INSERT INTO noticias (titulo,subtitulo,slug,conteudo,imagem,categoria,destaque,publicada,admin_id) VALUES (?,?,?,?,?,?,?,?,?)",
                    )->execute([
                        $titulo,
                        $subtitulo,
                        $slug,
                        $conteudo,
                        $imagem,
                        $categoria,
                        $destaque,
                        $publicada,
                        $_SESSION["admin_id"],
                    ]);
                }
                redirecionar(
                    "noticias.php",
                    $editId ? "Notícia atualizada!" : "Notícia cadastrada!",
                );
            }
        }
    }
}

$noticia = null;
if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM noticias WHERE id=?");
    $stmt->execute([$id]);
    $noticia = $stmt->fetch();
    $acao = $noticia ? "editar" : "listar";
}

if ($erro && ($_POST['acao'] ?? '') === 'salvar') {
    $acao = !empty($_POST['edit_id']) ? 'editar' : 'nova';
    $noticia = ['id'=>(int)($_POST['edit_id']??0),
        'titulo'=>($_POST['titulo'] ?? ''),
        'subtitulo'=>($_POST['subtitulo'] ?? ''),
        'conteudo'=>($_POST['conteudo'] ?? ''),
        'categoria'=>($_POST['categoria'] ?? ''),
        'destaque'=>(isset($_POST['destaque']) ? 1 : 0),
        'publicada'=>(isset($_POST['publicada']) ? 1 : 0),
        'imagem'=>$imagem ?? null];
}

$pagina = max(1, (int) ($_GET["p"] ?? 1));
$porPagina = 12;
$offset = ($pagina - 1) * $porPagina;
$total = (int) $pdo->query("SELECT COUNT(*) FROM noticias")->fetchColumn();
$totalPags = max(1, ceil($total / $porPagina));
$lista = $pdo
    ->query(
        "SELECT n.*,a.nome AS autor FROM noticias n JOIN administradores a ON a.id=n.admin_id ORDER BY n.publicado_em DESC LIMIT $porPagina OFFSET $offset",
    )
    ->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notícias | Admin</title>
    <link rel="stylesheet" href="<?= url(
        "vendor/bootstrap/bootstrap.min.css",
    ) ?>">
    <link rel="stylesheet" href="<?= url(
        "vendor/bootstrap-icons/bootstrap-icons.css",
    ) ?>">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/pro.css?v=<?= filemtime(
        __DIR__ . "/../css/pro.css",
    ) ?>">
<?= temaCss() ?>
</head>
<body>
<div id="sidebarOverlay"></div>
<div class="admin-layout">
    <?php include "includes/sidebar.php"; ?>
    <div class="admin-content">
        <div class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggle"><i class="bi bi-list"></i></button>
                <h5 class="mb-0 fw-700"><?= $acao !== "listar"
                    ? ($noticia
                        ? "Editar Notícia"
                        : "Nova Notícia")
                    : "Notícias" ?></h5>
            </div>
            <div><?php if (
                $acao !== "listar"
            ): ?><a href="noticias.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Voltar</a><?php else: ?><a href="noticias.php?acao=nova" class="btn btn-sm btn-primary"><i class="bi bi-plus-circle"></i> Nova Notícia</a><?php endif; ?></div>
        </div>
        <div class="admin-page-content">
            <?= flashMsg() ?>
            <?php if ($acao === "nova" || $acao === "editar"): ?>
            <?php if ($erro): ?><div class="alert alert-danger"><?= h(
    $erro,
) ?></div><?php endif; ?>
            <div class="card"><div class="card-body p-4">
                <form method="post" action="noticias.php" enctype="multipart/form-data">
                    <?= inputCsrf() ?>
                    <input type="hidden" name="acao" value="salvar">
                    <input type="hidden" name="edit_id" value="<?= $noticia[
                        "id"
                    ] ?? 0 ?>">
                    <input type="hidden" name="imagem_atual" value="<?= h(
                        $noticia["imagem"] ?? "",
                    ) ?>">
                    <div class="row g-3">
                        <div class="col-12"><label class="form-label">Título *</label><input type="text" class="form-control" id="titulo" name="titulo" value="<?= h(
                            $noticia["titulo"] ?? "",
                        ) ?>" required maxlength="250" placeholder="Título da notícia"></div>
                        <div class="col-12"><label class="form-label">Subtítulo</label><input type="text" class="form-control" name="subtitulo" value="<?= h(
                            $noticia["subtitulo"] ?? "",
                        ) ?>" maxlength="300" placeholder="Subtítulo opcional"></div>
                        <div class="col-md-6"><label class="form-label">Slug</label><input type="text" class="form-control" id="slug" name="slug" readonly value="<?= h(
                            $noticia["slug"] ?? "",
                        ) ?>" style="background:#f8f9fa;font-size:.82rem;" placeholder="Gerado automaticamente"></div>
                        <div class="col-md-3"><label class="form-label">Categoria</label>
                            <select class="form-select" name="categoria">
                                <?php
                                $cats = [
                                    "geral" => "Geral",
                                    "resultado" => "Resultado",
                                    "entrevista" => "Entrevista",
                                    "transferencia" => "Transferência",
                                    "curiosidade" => "Curiosidade",
                                ];
                                $catAtual = $noticia["categoria"] ?? "geral";
                                foreach (
                                    $cats
                                    as $v => $l
                                ): ?><option value="<?= $v ?>" <?= $catAtual ===
$v
    ? "selected"
    : "" ?>><?= $l ?></option><?php endforeach;
                                ?>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex flex-column justify-content-end gap-2">
                            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="publicada" id="publicada" <?= $noticia[
                                "publicada"
                            ] ?? 1
                                ? "checked"
                                : "" ?>><label class="form-check-label" for="publicada">Publicada</label></div>
                            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="destaque" id="destaque" <?= $noticia[
                                "destaque"
                            ] ?? 0
                                ? "checked"
                                : "" ?>><label class="form-check-label" for="destaque">Em destaque</label></div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Imagem de capa</label>
                            <input type="file" class="form-control" name="imagem" accept="image/*" data-preview="previewImg">
                            <?php if (
                                !empty($noticia["imagem"]) &&
                                file_exists("../img/" . $noticia["imagem"])
                            ): ?><div class="mt-2"><img id="previewImg" src="../img/<?= h(
    $noticia["imagem"],
) ?>" style="max-height:150px;border-radius:8px;"></div><?php else: ?><img id="previewImg" style="max-height:150px;border-radius:8px;display:none;"><?php endif; ?>
                            <small class="text-muted">JPG, PNG ou WEBP — máx 3MB</small>
                        </div>
                        <div class="col-12"><label class="form-label">Conteúdo *</label><textarea class="form-control" name="conteudo" rows="12" required style="font-family:monospace;font-size:.88rem;" placeholder="Conteúdo da notícia (HTML permitido)"><?= h(
                            $noticia["conteudo"] ?? "",
                        ) ?></textarea><small class="text-muted">Use &lt;p&gt;, &lt;strong&gt;, &lt;em&gt;, &lt;h2&gt;, &lt;h3&gt;</small></div>
                        <div class="col-12 d-flex gap-2 pt-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-check-circle"></i> <?= $noticia
                                ? "Atualizar Notícia"
                                : "Publicar Notícia" ?></button>
                            <a href="noticias.php" class="btn btn-outline-secondary">Cancelar</a>
                        </div>
                    </div>
                </form>
            </div></div>
            <?php else: ?>
            <div class="card" style="overflow:hidden;"><div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead style="background:var(--azul);color:#fff;"><tr><th class="px-3 py-3">#</th><th class="py-3">Título</th><th class="py-3 d-none d-md-table-cell">Categoria</th><th class="py-3 d-none d-md-table-cell text-center">Status</th><th class="py-3 d-none d-lg-table-cell">Data</th><th class="py-3 text-center">Ações</th></tr></thead>
                    <tbody>
                        <?php if ($lista):
                            foreach ($lista as $n): ?>
                        <tr>
                            <td class="px-3 py-2 text-muted" style="font-size:.82rem;"><?= $n[
                                "id"
                            ] ?></td>
                            <td class="py-2"><div class="fw-600" style="font-size:.88rem;"><?= h(
                                truncar($n["titulo"], 55),
                            ) ?></div><?php if (
    $n["destaque"]
): ?><span class="badge bg-warning text-dark" style="font-size:.68rem;">★ Destaque</span><?php endif; ?></td>
                            <td class="py-2 d-none d-md-table-cell"><?= labelCategoria(
                                $n["categoria"],
                            ) ?></td>
                            <td class="text-center py-2 d-none d-md-table-cell"><?= $n[
                                "publicada"
                            ]
                                ? '<span class="badge bg-success">Publicada</span>'
                                : '<span class="badge bg-secondary">Rascunho</span>' ?></td>
                            <td class="py-2 d-none d-lg-table-cell" style="font-size:.82rem;color:var(--cinza);"><?= dataFormatada(
                                $n["publicado_em"],
                            ) ?></td>
                            <td class="text-center py-2">
                                <a href="../noticia.php?slug=<?= h(
                                    $n["slug"],
                                ) ?>" target="_blank" class="btn btn-xs btn-outline-success me-1" style="padding:3px 8px;font-size:.72rem;"><i class="bi bi-eye"></i></a>
                                <a href="noticias.php?editar=<?= $n[
                                    "id"
                                ] ?>" class="btn btn-xs btn-outline-primary me-1" style="padding:3px 8px;font-size:.72rem;"><i class="bi bi-pencil"></i></a>
                                <form method="post" style="display:inline;">
                    <?= inputCsrf() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= $n[
    "id"
] ?>"><button type="submit" class="btn btn-xs btn-outline-danger" style="padding:3px 8px;font-size:.72rem;" data-confirm="Excluir '<?= h(
    addslashes($n["titulo"]),
) ?>'?"><i class="bi bi-trash"></i></button></form>
                            </td>
                        </tr>
                        <?php endforeach;
                        else:
                             ?>
                        <tr><td colspan="6" class="text-center py-5 text-muted"><i class="bi bi-newspaper" style="font-size:2rem;"></i><p class="mt-2 mb-0">Nenhuma notícia cadastrada.</p><a href="noticias.php?acao=nova" class="btn btn-primary btn-sm mt-3"><i class="bi bi-plus"></i> Criar primeira notícia</a></td></tr>
                        <?php
                        endif; ?>
                    </tbody>
                </table>
            </div></div>
            <?php if ($totalPags > 1): ?>
            <nav class="mt-3 d-flex justify-content-center"><ul class="pagination pagination-sm gap-1">
                <?php for (
                    $i = 1;
                    $i <= $totalPags;
                    $i++
                ): ?><li class="page-item <?= $i === $pagina
    ? "active"
    : "" ?>"><a class="page-link rounded" href="noticias.php?p=<?= $i ?>"><?= $i ?></a></li><?php endfor; ?>
            </ul></nav>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<script src="<?= url("vendor/bootstrap/bootstrap.bundle.min.js") ?>"></script>
<script src="../js/main.js?v=<?= filemtime(__DIR__ . "/../js/main.js") ?>"></script>
</body>
</html>
