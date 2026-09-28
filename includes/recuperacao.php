<?php
require_once __DIR__ . '/email.php';
function recuperacaoDisponivel(PDO $pdo): bool
{
    return (int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('recuperacoes_senha','limites_recuperacao')")->fetchColumn() === 2;
}
function permitirPedidoRecuperacao(PDO $pdo, string $email, string $tipo, string $ip): bool
{
    $pdo->beginTransaction();
    try {
        $permitido = true;
        foreach (['ip:' . $ip => 20, 'email:' . $tipo . ':' . mb_strtolower($email) => 3] as $origem => $limite) {
            $chave = hash('sha256', $origem);
            $pdo->prepare('INSERT IGNORE INTO limites_recuperacao(chave) VALUES (?)')->execute([$chave]);
            $st = $pdo->prepare('SELECT tentativas,(inicio <= DATE_SUB(NOW(),INTERVAL 15 MINUTE)) expirou FROM limites_recuperacao WHERE chave=? FOR UPDATE');
            $st->execute([$chave]); $linha = $st->fetch();
            $tentativas = $linha['expirou'] ? 0 : (int) $linha['tentativas'];
            if ($tentativas >= $limite) $permitido = false;
            $pdo->prepare('UPDATE limites_recuperacao SET tentativas=?,inicio=IF(?,NOW(),inicio) WHERE chave=?')->execute([min($tentativas + 1, 1000), (int) $linha['expirou'], $chave]);
        }
        $pdo->commit();
        $pdo->exec('DELETE FROM limites_recuperacao WHERE inicio < DATE_SUB(NOW(),INTERVAL 1 DAY)');
        $pdo->exec('DELETE FROM recuperacoes_senha WHERE expira_em < DATE_SUB(NOW(),INTERVAL 1 DAY)');
        return $permitido;
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
}
function solicitarRecuperacao(PDO $pdo, string $email, string $tipo, string $ip): void
{
    if (!in_array($tipo, ['usuario','admin'], true)) throw new InvalidArgumentException('Tipo inválido.');
    if (!permitirPedidoRecuperacao($pdo, $email, $tipo, $ip)) return;
    $tabela = $tipo === 'admin' ? 'administradores' : 'usuarios';
    $st = $pdo->prepare("SELECT id,nome,email,senha FROM $tabela WHERE email=? AND ativo=1");
    $st->execute([$email]); $conta = $st->fetch();
    if (!$conta) return;
    $token = bin2hex(random_bytes(32));
    $pdo->prepare('INSERT INTO recuperacoes_senha(tipo,conta_id,token_hash,hash_senha,expira_em) VALUES (?,?,?,?,DATE_ADD(NOW(),INTERVAL 30 MINUTE))')->execute([$tipo,$conta['id'],hash('sha256',$token),hash('sha256',$conta['senha'])]);
    $id = (int) $pdo->lastInsertId();
    try {
        enviarEmailRecuperacao($conta['email'], $conta['nome'], $token, $tipo);
        $pdo->prepare('UPDATE recuperacoes_senha SET usado_em=NOW() WHERE tipo=? AND conta_id=? AND id<? AND usado_em IS NULL')->execute([$tipo,$conta['id'],$id]);
    } catch (Throwable $e) {
        $pdo->prepare('DELETE FROM recuperacoes_senha WHERE id=?')->execute([$id]);
        // Não registra destinatário, token ou credenciais SMTP nos logs.
        error_log('PCN: falha no envio de recuperação. Verifique a configuração SMTP e a conexão TLS.');
    }
}
function buscarRecuperacao(PDO $pdo, string $token): ?array
{
    if (!preg_match('/\A[a-f0-9]{64}\z/D', $token)) return null;
    $st = $pdo->prepare('SELECT * FROM recuperacoes_senha WHERE token_hash=? AND usado_em IS NULL AND expira_em>NOW()');
    $st->execute([hash('sha256',$token)]); $r = $st->fetch();
    if (!$r) return null;
    $tabela = $r['tipo'] === 'admin' ? 'administradores' : 'usuarios';
    $st = $pdo->prepare("SELECT senha FROM $tabela WHERE id=? AND ativo=1"); $st->execute([$r['conta_id']]); $hash = $st->fetchColumn();
    return $hash && hash_equals($r['hash_senha'], hash('sha256',$hash)) ? $r : null;
}
function redefinirSenha(PDO $pdo, string $token, string $senha): bool
{
    if (mb_strlen($senha) < 8 || strlen($senha) > 72) throw new InvalidArgumentException('Use pelo menos 8 caracteres. Se a senha for muito longa, escolha uma menor.');
    if (!preg_match('/\A[a-f0-9]{64}\z/D', $token)) return false;
    $novoHash = password_hash($senha, PASSWORD_BCRYPT, ['cost'=>12]);
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT * FROM recuperacoes_senha WHERE token_hash=? AND usado_em IS NULL AND expira_em>NOW() FOR UPDATE');
        $st->execute([hash('sha256',$token)]); $r = $st->fetch();
        if (!$r) { $pdo->rollBack(); return false; }
        $tabela = $r['tipo'] === 'admin' ? 'administradores' : 'usuarios';
        $st = $pdo->prepare("SELECT senha FROM $tabela WHERE id=? AND ativo=1 FOR UPDATE"); $st->execute([$r['conta_id']]); $hash = $st->fetchColumn();
        if (!$hash || !hash_equals($r['hash_senha'], hash('sha256',$hash))) { $pdo->rollBack(); return false; }
        $pdo->prepare("UPDATE $tabela SET senha=? WHERE id=?")->execute([$novoHash,$r['conta_id']]);
        $pdo->prepare('UPDATE recuperacoes_senha SET usado_em=NOW() WHERE tipo=? AND conta_id=? AND usado_em IS NULL')->execute([$r['tipo'],$r['conta_id']]);
        $pdo->commit(); return true;
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
}
