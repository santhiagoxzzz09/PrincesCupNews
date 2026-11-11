<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../includes/comunidade.php';

$casos = [
    ['Nosso time jogou uma merda ontem.', true, 'Censura palavrão português'],
    ['Esse time é p0rr4 mesmo.', true, 'Censura tentativa comum de contorno'],
    ['Cuidado com o jogo, foi maravilhoso.', false, 'Preserva palavras sem ofensa'],
];
foreach ($casos as [$texto, $deveCensurar, $descricao]) {
    $resultado = censurarComentario($texto);
    if ($resultado['censurado'] !== $deveCensurar) {
        throw new RuntimeException('FALHOU: ' . $descricao);
    }
    if ($deveCensurar && !str_contains($resultado['conteudo'], '*****')) {
        throw new RuntimeException('FALHOU: ' . $descricao . ' sem máscara');
    }
    if (!$deveCensurar && $resultado['conteudo'] !== $texto) {
        throw new RuntimeException('FALHOU: ' . $descricao . ' alterou o texto');
    }
    echo 'OK: ' . $descricao . PHP_EOL;
}
