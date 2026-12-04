<?php
/** Atualização sem apagar equipes, notícias, usuários, jogos ou imagens. */
if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit();
}
require_once __DIR__ . "/../includes/db.php";
require_once __DIR__ . "/../includes/functions.php";
require_once __DIR__ . "/../includes/admin-migration.php";
$pdo = getDB();
$colunasNovas = [
    "jogos" => [
        "inicio_em" => "DATETIME DEFAULT NULL",
        "fim_em" => "DATETIME DEFAULT NULL",
        "intervalo_em" => "DATETIME DEFAULT NULL",
        "segundo_tempo_em" => "DATETIME DEFAULT NULL",
    ],
    "artilheiros" => ["minuto" => "TINYINT UNSIGNED DEFAULT NULL"],
    "assistencias" => ["minuto" => "TINYINT UNSIGNED DEFAULT NULL"],
];
foreach ($colunasNovas as $tabela => $colunas) {
    foreach ($colunas as $coluna => $definicao) {
        $check = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?",
        );
        $check->execute([$tabela, $coluna]);
        if (!(int) $check->fetchColumn()) {
            $pdo->exec("ALTER TABLE `$tabela` ADD COLUMN `$coluna` $definicao");
        }
    }
}
echo "Relógio das partidas, intervalo e minutos dos eventos preparados.\n";
$sqlComunidade = file_get_contents(__DIR__ . "/../banco/atualizar_comunidade.sql");
foreach (explode(";", $sqlComunidade) as $comando) {
    if (trim($comando) !== "") $pdo->exec($comando);
}
echo "Comentários e favoritos habilitados.\n";
foreach (explode(";", file_get_contents(__DIR__ . "/../banco/atualizar_recuperacao.sql")) as $comando) {
    if (trim($comando) !== "") $pdo->exec($comando);
}
echo "Recuperação de senha preparada. Configure o SMTP conforme docs/CONFIGURAR_EMAIL.md.\n";
if (migrarHashAdminDemonstracao($pdo)) echo "Hash original de demonstração corrigido.\n";
recalcularClassificacao($pdo);
echo "Classificação recalculada. Cadastros preservados.\n";
foreach (["artilheiros", "assistencias", "cartoes"] as $tabela) {
    $st = $pdo->query(
        "SELECT COUNT(*) FROM {$tabela} s LEFT JOIN jogos j ON j.id=s.jogo_id WHERE j.id IS NULL OR j.status<>'finalizado'",
    );
    echo $tabela .
        ": " .
        $st->fetchColumn() .
        " registro(s) sem partida finalizada. Preservados, mas excluídos dos rankings públicos.\n";
}
echo "Esta atualização não substitui seus dados pelos exemplos do SQL.\n";

$recuperacao = __DIR__ . "/../recuperar-admin.php";
if (is_file($recuperacao)) {
    if (!unlink($recuperacao)) { fwrite(STDERR, "Remova recuperar-admin.php manualmente antes de publicar.\n"); exit(1); }
    echo "Recuperação administrativa pelo navegador removida.\n";
}
