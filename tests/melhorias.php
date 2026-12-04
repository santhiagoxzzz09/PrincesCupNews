<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
// Verificações da revisão de novembro/2026: imagens, limite de login e parâmetros da URL.
$_GET = ['q' => ['x'], 'id' => '3'];
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/functions.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/limite-login.php';
$ok = 0;
function verificar(bool $condicao, string $caso): void {
    global $ok;
    if (!$condicao) throw new RuntimeException('FALHOU: '.$caso);
    $ok++; echo "OK: $caso\n";
}
verificar($_GET['q'] === '' && $_GET['id'] === '3', 'Parâmetro em lista na URL vira texto vazio; texto é preservado');

// --- Redução de imagens
$pasta = sys_get_temp_dir().'/pcn_teste_'.bin2hex(random_bytes(4)).'/';
mkdir($pasta);
try {
    $grande = imagecreatetruecolor(4000, 3000);
    imagefill($grande, 0, 0, imagecolorallocate($grande, 20, 90, 40));
    imagejpeg($grande, $pasta.'foto.jpg', 92);
    reduzirImagem($pasta.'foto.jpg', 'image/jpeg');
    [$l, $a] = getimagesize($pasta.'foto.jpg');
    verificar($l === 1600 && $a === 1200, 'JPEG 4000x3000 é reduzido para 1600x1200');

    $png = imagecreatetruecolor(2400, 2400);
    imagealphablending($png, false); imagesavealpha($png, true);
    imagefill($png, 0, 0, imagecolorallocatealpha($png, 0, 0, 0, 127));
    imagepng($png, $pasta.'escudo.png');
    reduzirImagem($pasta.'escudo.png', 'image/png');
    [$l, $a] = getimagesize($pasta.'escudo.png');
    $lido = imagecreatefrompng($pasta.'escudo.png');
    $alfa = (imagecolorat($lido, 5, 5) >> 24) & 0x7F;
    verificar($l === 1600 && $a === 1600 && $alfa === 127, 'PNG é reduzido e mantém o fundo transparente');

    $pequena = imagecreatetruecolor(800, 600);
    imagejpeg($pequena, $pasta.'pequena.jpg', 90);
    $antes = md5_file($pasta.'pequena.jpg');
    reduzirImagem($pasta.'pequena.jpg', 'image/jpeg');
    verificar($antes === md5_file($pasta.'pequena.jpg'), 'Imagem pequena não é alterada');

    file_put_contents($pasta.'anim.gif', base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'));
    $antes = md5_file($pasta.'anim.gif');
    reduzirImagem($pasta.'anim.gif', 'image/gif');
    verificar($antes === md5_file($pasta.'anim.gif'), 'GIF não é alterado');
    verificar(!glob($pasta.'*.tmp'), 'Nenhum arquivo temporário fica na pasta');
} finally {
    array_map('unlink', glob($pasta.'*'));
    rmdir($pasta);
}

// --- Limite de tentativas de login
$pdo = getDB();
$_SERVER['REMOTE_ADDR'] = '203.0.113.77';
$email = 'limite-'.bin2hex(random_bytes(4)).'@teste.local';
$chaves = array_map(fn($o) => hash('sha256', $o), array_keys(chavesLimiteLogin('usuario', $email)));
try {
    verificar(minutosBloqueioLogin($pdo, 'usuario', $email) === 0, 'Conta sem erros não está bloqueada');
    for ($i = 1; $i < LOGIN_MAX_POR_CONTA; $i++) registrarFalhaLogin($pdo, 'usuario', $email);
    verificar(minutosBloqueioLogin($pdo, 'usuario', $email) === 0, 'Quatro erros ainda permitem tentar');
    registrarFalhaLogin($pdo, 'usuario', $email);
    $espera = minutosBloqueioLogin($pdo, 'usuario', $email);
    verificar($espera >= 14 && $espera <= 15, 'Quinto erro bloqueia por 15 minutos');
    verificar(minutosBloqueioLogin($pdo, 'usuario', strtoupper($email)) > 0, 'Maiúsculas no e-mail não burlam o bloqueio');
    verificar(minutosBloqueioLogin($pdo, 'admin', $email) === 0, 'Bloqueio do leitor não afeta o login de administrador');
    $pdo->prepare('UPDATE limites_recuperacao SET inicio=DATE_SUB(NOW(),INTERVAL 16 MINUTE) WHERE chave=?')->execute([$chaves[0]]);
    verificar(minutosBloqueioLogin($pdo, 'usuario', $email) === 0, 'Bloqueio termina depois de 15 minutos');
    registrarFalhaLogin($pdo, 'usuario', $email);
    $n = $pdo->prepare('SELECT tentativas FROM limites_recuperacao WHERE chave=?'); $n->execute([$chaves[0]]);
    verificar((int) $n->fetchColumn() === 1, 'Depois da janela, a contagem recomeça em 1');
    for ($i = 0; $i < LOGIN_MAX_POR_CONTA; $i++) registrarFalhaLogin($pdo, 'usuario', $email);
    limparFalhasLogin($pdo, 'usuario', $email);
    verificar(minutosBloqueioLogin($pdo, 'usuario', $email) === 0, 'Login correto zera a contagem da conta');
} finally {
    foreach ($chaves as $c) $pdo->prepare('DELETE FROM limites_recuperacao WHERE chave=?')->execute([$c]);
}
// --- Limite de uso genérico (comentários e cadastro)
$origem = 'teste-limite:'.bin2hex(random_bytes(4));
try {
    $dentro = true;
    for ($i = 0; $i < 3; $i++) $dentro = dentroDoLimite($pdo, $origem, 3);
    verificar($dentro === true, 'Três ações dentro do limite de três são aceitas');
    verificar(dentroDoLimite($pdo, $origem, 3) === false, 'A quarta ação na mesma janela é recusada');
    $pdo->prepare('UPDATE limites_recuperacao SET inicio=DATE_SUB(NOW(),INTERVAL 16 MINUTE) WHERE chave=?')->execute([hash('sha256', $origem)]);
    verificar(dentroDoLimite($pdo, $origem, 3) === true, 'Depois de 15 minutos o limite é liberado');
} finally {
    $pdo->prepare('DELETE FROM limites_recuperacao WHERE chave=?')->execute([hash('sha256', $origem)]);
}
verificar(str_contains(nonce(), 'nonce="') && strlen(PCN_NONCE) >= 22, 'Cada requisição gera um código para os scripts embutidos');
echo "$ok verificações de melhorias concluídas.\n";
