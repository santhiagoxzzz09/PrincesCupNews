<?php
require_once "../includes/db.php";
require_once "../includes/functions.php";
require_once "../includes/auth.php";
require_once "includes/layout.php";
requireAdmin();
$pdo = getDB();
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigirCsrf();
    $id = (int) ($_POST["id"] ?? 0);
    $acao = $_POST["acao"] ?? "";
    if ($id && $acao === "status") {
        $pdo->prepare(
            "UPDATE usuarios SET ativo=IF(ativo=1,0,1) WHERE id=?",
        )->execute([$id]);
        redirecionar("usuarios.php", "Status do usuário atualizado.");
    }
    if ($id && $acao === "excluir") {
        $pdo->prepare("DELETE FROM usuarios WHERE id=?")->execute([$id]);
        redirecionar("usuarios.php", "Usuário removido.");
    }
}
$q = trim($_GET["q"] ?? "");
$pagina = max(1, (int) ($_GET["p"] ?? 1));
$offset = ($pagina - 1) * 20;
$where = $q !== "" ? "WHERE nome LIKE ? OR email LIKE ?" : "";
$params = $q !== "" ? ["%$q%", "%$q%"] : [];
$st = $pdo->prepare("SELECT COUNT(*) FROM usuarios $where");
$st->execute($params);
$total = (int) $st->fetchColumn();
$st = $pdo->prepare(
    "SELECT id,nome,email,ativo,criado_em FROM usuarios $where ORDER BY criado_em DESC,id DESC LIMIT 20 OFFSET $offset",
);
$st->execute($params);
$usuarios = $st->fetchAll();
adminInicio("Usuários cadastrados");
?>
<form class="d-flex gap-2 mb-4" method="get" role="search">
    <input class="form-control" name="q" value="<?= h(
        $q,
    ) ?>" placeholder="Nome ou e-mail" aria-label="Buscar usuário">
    <button class="btn btn-primary" type="submit">Buscar</button>
</form>
<div class="card table-responsive">
<table class="table table-hover align-middle mb-0 admin-users-table">
    <thead><tr><th>Usuário</th><th>Cadastro</th><th>Status</th><th>Ações</th></tr></thead>
    <tbody>
    <?php foreach ($usuarios as $u): ?>
        <tr>
            <td><strong><?= h(
                $u["nome"],
            ) ?></strong><small class="d-block"><?= h(
    $u["email"],
) ?></small></td>
            <td><?= dataFormatada($u["criado_em"]) ?></td>
            <td><?= $u["ativo"] ? "Ativo" : "Bloqueado" ?></td>
            <td class="admin-user-actions">
                <form method="post" class="d-inline">
                    <?= inputCsrf() ?>
                    <input type="hidden" name="id" value="<?= (int) $u[
                        "id"
                    ] ?>">
                    <input type="hidden" name="acao" value="status">
                    <button class="btn btn-outline-secondary admin-user-action"><?= $u[
                        "ativo"
                    ]
                        ? "Bloquear"
                        : "Ativar" ?></button>
                </form>
                <form method="post" class="d-inline">
                    <?= inputCsrf() ?>
                    <input type="hidden" name="id" value="<?= (int) $u[
                        "id"
                    ] ?>">
                    <input type="hidden" name="acao" value="excluir">
                    <button class="btn btn-outline-danger admin-user-action admin-user-action--delete" data-confirm="Excluir este usuário?">Excluir</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (
        !$usuarios
    ): ?><tr><td colspan="4" class="text-center py-4">Nenhum usuário encontrado.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<nav class="d-flex gap-3 mt-3" aria-label="Paginação">
    <?php if ($pagina > 1): ?><a href="?<?= h(
    http_build_query(["q" => $q, "p" => $pagina - 1]),
) ?>">Anterior</a><?php endif; ?>
    <span><?= $total ?> usuário(s)</span>
    <?php if ($offset + 20 < $total): ?><a href="?<?= h(
    http_build_query(["q" => $q, "p" => $pagina + 1]),
) ?>">Próxima</a><?php endif; ?>
</nav>
<?php adminFim(); ?>
