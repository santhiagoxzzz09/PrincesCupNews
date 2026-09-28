<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/comunidade.php';
$pdo = getDB();
$ok = 0;
function verificarComunidade(bool $condicao, string $nome): void {
    global $ok;
    if (!$condicao) throw new RuntimeException('FALHOU: ' . $nome);
    echo 'OK: ' . $nome . "\n"; $ok++;
}
function rejeitarComunidade(callable $acao, string $nome): void {
    try { $acao(); } catch (InvalidArgumentException $e) { verificarComunidade(true, $nome); return; }
    verificarComunidade(false, $nome);
}
$pdo->beginTransaction();
try {
    $pdo->prepare('INSERT INTO usuarios (nome,email,senha) VALUES (?,?,?)')->execute(['Teste comunidade', 'comunidade-' . bin2hex(random_bytes(8)) . '@example.com', password_hash('Teste12345', PASSWORD_BCRYPT)]);
    $usuario = (int) $pdo->lastInsertId();
    $times = [];
    foreach (['Equipe teste A','Equipe teste B'] as $nome) {
        $pdo->prepare('INSERT INTO times(nome,sigla) VALUES (?,?)')->execute([$nome,'TST']);
        $times[] = (int) $pdo->lastInsertId();
    }
    salvarFavorito($pdo, $usuario, $times[0]);
    verificarComunidade((int) timeFavorito($pdo, $usuario)['id'] === $times[0], 'Favorito persistido');
    salvarFavorito($pdo, $usuario, $times[1]);
    salvarFavorito($pdo, $usuario, $times[1]);
    verificarComunidade((int) $pdo->query("SELECT COUNT(*) FROM favoritos WHERE usuario_id=$usuario")->fetchColumn() === 1 && (int) timeFavorito($pdo, $usuario)['id'] === $times[1], 'Troca e repetição mantêm um único favorito');
    $pdo->exec('UPDATE times SET ativo=0 WHERE id=' . $times[1]);
    verificarComunidade(timeFavorito($pdo, $usuario) === null, 'Equipe inativa não aparece no perfil');
    rejeitarComunidade(fn()=>salvarFavorito($pdo, $usuario, $times[1]), 'Não permite escolher equipe inativa');
    rejeitarComunidade(fn()=>salvarFavorito($pdo, $usuario, -1), 'Rejeita equipe inexistente');
    salvarFavorito($pdo, $usuario, 0);
    verificarComunidade(timeFavorito($pdo, $usuario) === null, 'Remove favorito');
    $admin = (int) $pdo->query('SELECT id FROM administradores LIMIT 1')->fetchColumn();
    $pdo->prepare('INSERT INTO noticias(titulo,slug,conteudo,admin_id,publicada) VALUES (?,?,?,?,1)')->execute(['Teste comunidade','teste-comunidade-' . bin2hex(random_bytes(8)),'Conteúdo',$admin]);
    $noticia = (int) $pdo->lastInsertId();
    rejeitarComunidade(fn()=>enviarComentario($pdo, $usuario, $noticia, '  '), 'Rejeita comentário vazio');
    rejeitarComunidade(fn()=>enviarComentario($pdo, $usuario, $noticia, str_repeat('á',1001)), 'Limita tamanho em caracteres');
    $pdo->exec("UPDATE noticias SET publicada=0 WHERE id=$noticia");
    rejeitarComunidade(fn()=>enviarComentario($pdo, $usuario, $noticia, 'Texto válido'), 'Impede comentário em notícia não publicada');
    $pdo->exec("UPDATE noticias SET publicada=1 WHERE id=$noticia");
    enviarComentario($pdo, $usuario, $noticia, 'Gostei do jogo!');
    verificarComunidade($pdo->query("SELECT status FROM comentarios WHERE usuario_id=$usuario")->fetchColumn() === 'pendente', 'Novo comentário exige aprovação');
    rejeitarComunidade(fn()=>enviarComentario($pdo, $usuario, $noticia, 'Outro comentário'), 'Limita envios consecutivos');
    foreach (['https://example.com','//example.com','/admin/index.php','admin/index.php','../login.php',"perfil.php\r\nX-Test: yes",'perfil.php\\evil', ['perfil.php']] as $destino) {
        verificarComunidade(retornoSeguro($destino) === 'perfil.php', 'Retorno externo ou inválido bloqueado');
    }
    verificarComunidade(retornoSeguro('noticia.php?slug=final-da-copa#comentarios') === 'noticia.php?slug=final-da-copa#comentarios', 'Mantém notícia e seção após login');
    foreach (['editor','moderador','super'] as $nivel) {
        $_SESSION['admin_nivel'] = $nivel;
        verificarComunidade(podeAdministrar('comentarios.php'), 'Moderação autorizada para ' . $nivel);
    }
    unset($_SESSION['admin_nivel']);
    verificarComunidade(!podeAdministrar('comentarios.php'), 'Leitor não recebe permissão administrativa');
    $pdo->exec("DELETE FROM usuarios WHERE id=$usuario");
    verificarComunidade((int) $pdo->query("SELECT COUNT(*) FROM comentarios WHERE usuario_id=$usuario")->fetchColumn() === 0, 'Exclusão da conta remove seus comentários');
    echo "\n$ok verificações de comunidade concluídas.\n";
} finally { if ($pdo->inTransaction()) $pdo->rollBack(); }
