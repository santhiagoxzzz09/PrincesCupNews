<?php
require_once "../includes/db.php";
require_once "../includes/functions.php";
require_once "../includes/auth.php";
require_once "includes/layout.php";
requireAdmin();
$pdo = getDB();
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigirCsrf();
    try {
        recalcularClassificacao($pdo);
        redirecionar(
            "classificacao.php",
            "Classificação recalculada a partir das partidas finalizadas.",
        );
    } catch (Throwable $e) {
        error_log($e->getMessage());
        redirecionar(
            "classificacao.php",
            "Não foi possível recalcular. A tabela anterior foi preservada.",
            "danger",
        );
    }
}
$classificacao = $pdo
    ->query(
        "SELECT c.*,t.nome,t.sigla,t.escudo FROM classificacao c JOIN times t ON t.id=c.time_id ORDER BY c.pontos DESC,c.saldo_gols DESC,c.gols_pro DESC,c.time_id ASC",
    )
    ->fetchAll();
adminInicio("Classificação");
?>
<div class="card mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h2 class="h5">Tabela automática</h2>
            <p class="mb-0">Corrija os placares em Jogos. A classificação será atualizada ao salvar.</p>
            <small class="text-muted">Ordem: pontos, saldo, gols marcados e ordem de cadastro em empate completo.</small>
        </div>
        <form method="post">
            <?= inputCsrf() ?>
            <button class="btn btn-primary" type="submit">Recalcular tabela</button>
        </form>
    </div>
</div>
<div class="card table-responsive">
    <table class="table align-middle mb-0">
        <thead><tr><th>Pos.</th><th>Equipe</th><th>J</th><th>V</th><th>E</th><th>D</th><th>GP</th><th>GC</th><th>SG</th><th>Pts</th></tr></thead>
        <tbody>
        <?php foreach ($classificacao as $i => $c): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= escudoTime($c["escudo"], $c["sigla"]) ?> <?= h(
     $c["nome"],
 ) ?></td>
                <?php foreach (
                    [
                        "jogos",
                        "vitorias",
                        "empates",
                        "derrotas",
                        "gols_pro",
                        "gols_contra",
                        "saldo_gols",
                        "pontos",
                    ]
                    as $campo
                ): ?>
                    <td><?= (int) $c[$campo] ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        <?php if (
            !$classificacao
        ): ?><tr><td colspan="10">Cadastre equipes para iniciar a tabela.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php adminFim(); ?>
