<?php
/**
 * PRINCES CUP NEWS — includes/estrutura.php
 * Garante que bancos criados em versões antigas tenham as colunas novas
 * (relógio da partida e minuto dos gols/assistências/cartões).
 * Só ADICIONA colunas que faltam; nunca apaga nem altera dados.
 * Roda uma vez por sessão do navegador (custo desprezível).
 */
function garantirEstruturaBanco(PDO $pdo): void
{
    $colunas = [
        'jogos' => ['inicio_em' => 'DATETIME DEFAULT NULL', 'fim_em' => 'DATETIME DEFAULT NULL', 'intervalo_em' => 'DATETIME DEFAULT NULL', 'segundo_tempo_em' => 'DATETIME DEFAULT NULL'],
        'artilheiros' => ['minuto' => 'TINYINT UNSIGNED DEFAULT NULL'],
        'assistencias' => ['minuto' => 'TINYINT UNSIGNED DEFAULT NULL'],
        'cartoes' => ['minuto' => 'TINYINT UNSIGNED DEFAULT NULL'],
    ];
    $existentes = [];
    $st = $pdo->query("SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('jogos','artilheiros','assistencias','cartoes')");
    foreach ($st->fetchAll() as $c) $existentes[$c['TABLE_NAME']][$c['COLUMN_NAME']] = true;
    foreach ($colunas as $tabela => $lista) {
        if (empty($existentes[$tabela])) continue; // tabela ainda não instalada
        foreach ($lista as $coluna => $definicao) {
            if (!isset($existentes[$tabela][$coluna])) {
                $pdo->exec("ALTER TABLE `$tabela` ADD COLUMN `$coluna` $definicao");
            }
        }
    }
}
