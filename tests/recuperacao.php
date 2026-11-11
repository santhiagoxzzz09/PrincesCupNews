<?php
/** Testes da recuperação de senha por link. Uso: php tests/recuperacao.php */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/recuperacao.php';
$p = getDB(); $ok = 0; $id = 0;
function conferirReset(bool $v, string $s): void { global $ok; if (!$v) throw new RuntimeException('FALHOU: ' . $s); echo "OK: $s\n"; $ok++; }
function tokenTeste(PDO $p, int $id, string $hash, string $expira = '+30 minutes'): string {
    [$token, $tokenHash] = gerarTokenRecuperacao();
    $p->prepare("INSERT INTO recuperacoes_senha(tipo,conta_id,token_hash,hash_senha,expira_em) VALUES('usuario',?,?,?,?)")
      ->execute([$id, $tokenHash, hash('sha256', $hash), date('Y-m-d H:i:s', strtotime($expira))]);
    return $token;
}
try {
    $hash = password_hash('AntigaTeste2026', PASSWORD_BCRYPT);
    $email = 'reset-' . bin2hex(random_bytes(6)) . '@example.com';
    $p->prepare('INSERT INTO usuarios(nome,email,senha) VALUES(?,?,?)')->execute(['Teste recuperação', $email, $hash]);
    $id = (int) $p->lastInsertId();
    $token = tokenTeste($p, $id, $hash);
    conferirReset(strlen($token) === 64 && tokenComFormatoValido($token), 'Token tem 64 caracteres hexadecimais');
    conferirReset(buscarRecuperacaoPorToken($p, $token) !== null, 'Link válido reconhecido');
    conferirReset(buscarRecuperacaoPorToken($p, 'abc') === null, 'Formato inválido recusado');
    conferirReset(buscarRecuperacaoPorToken($p, str_repeat('0', 64)) === null, 'Token inexistente recusado');
    $guardado = $p->query("SELECT token_hash FROM recuperacoes_senha WHERE conta_id=$id LIMIT 1")->fetchColumn();
    conferirReset($guardado !== $token && hash_equals($guardado, hash('sha256', $token)), 'Banco guarda só o hash do token');
    $expirado = tokenTeste($p, $id, $hash, '-1 minute');
    conferirReset(redefinirSenhaPorToken($p, $expirado, 'NovaSenha2026') === null, 'Link expirado não troca senha');
    try { redefinirSenhaPorToken($p, $token, 'curta'); conferirReset(false, 'Senha curta recusada'); } catch (InvalidArgumentException $e) { conferirReset(true, 'Senha curta recusada'); }
    try { redefinirSenhaPorToken($p, $token, str_repeat('a', 73)); conferirReset(false, 'Senha longa recusada'); } catch (InvalidArgumentException $e) { conferirReset(true, 'Senha além do limite recusada'); }
    $p->exec("UPDATE usuarios SET ativo=0 WHERE id=$id");
    conferirReset(redefinirSenhaPorToken($p, $token, 'NovaSenha2026') === null, 'Conta inativa não recupera acesso');
    $p->exec("UPDATE usuarios SET ativo=1 WHERE id=$id");
    $extra = tokenTeste($p, $id, $hash);
    conferirReset(redefinirSenhaPorToken($p, $token, 'NovaSenha2026') === 'usuario', 'Troca válida concluída');
    $novo = $p->query("SELECT senha FROM usuarios WHERE id=$id")->fetchColumn();
    conferirReset(password_verify('NovaSenha2026', $novo) && !password_verify('AntigaTeste2026', $novo), 'Nova senha substitui a anterior');
    conferirReset(redefinirSenhaPorToken($p, $token, 'OutraSenha2026') === null, 'Mesmo link não pode ser reutilizado');
    conferirReset(buscarRecuperacaoPorToken($p, $extra) === null, 'Troca invalida os outros links da conta');
    $antigo = tokenTeste($p, $id, $hash);
    conferirReset(buscarRecuperacaoPorToken($p, $antigo) === null, 'Link vinculado à senha anterior é recusado');
    conferirReset(mascararEmail('felipe@gmail.com') === 'fe••••@gmail.com', 'E-mail exibido mascarado');
    echo "$ok verificações de recuperação concluídas.\n";
} finally {
    if ($id) {
        $p->prepare("DELETE FROM recuperacoes_senha WHERE tipo='usuario' AND conta_id=?")->execute([$id]);
        $p->prepare('DELETE FROM usuarios WHERE id=?')->execute([$id]);
    }
}
