<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
// Executa todos os testes da pasta, um por vez, e resume o resultado: php tests/rodar-todos.php
$falhas = 0;
foreach (glob(__DIR__ . '/*.php') as $arquivo) {
    if (basename($arquivo) === basename(__FILE__)) continue;
    $saida = []; $codigo = 0;
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($arquivo) . ' 2>&1', $saida, $codigo);
    $ultima = trim((string) end($saida));
    $ok = $codigo === 0 && !preg_grep('/FALHOU|Fatal error|Uncaught|Warning:/', $saida);
    if (!$ok) $falhas++;
    printf("%s  %-22s %s\n", $ok ? 'OK    ' : 'FALHOU', basename($arquivo), $ultima);
}
echo $falhas ? "\n$falhas arquivo(s) de teste com falha.\n" : "\nTodos os testes passaram.\n";
exit($falhas ? 1 : 0);
