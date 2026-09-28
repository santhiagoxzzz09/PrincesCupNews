<?php
/** Executar somente em cópia local de desenvolvimento. Tudo é revertido. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/admin-migration.php';
$pdo = getDB();
$antigo = '$2y$12$xWGF1VQyFY3rCXvOMXRoKOGwi4h0XKvDzR7mfPxT.I9lSKWEqJlbS';
$verificacoes = 0;
function conferir(bool $valor, string $descricao): void {
    global $verificacoes;
    if (!$valor) throw new RuntimeException('Falhou: '.$descricao);
    $verificacoes++;
    echo 'OK: '.$descricao.PHP_EOL;
}
$pdo->beginTransaction();
try {
    $pdo->prepare("INSERT INTO administradores(nome,email,senha,nivel,ativo) VALUES('Teste legado','admin@princescup.com',?,'super',1) ON DUPLICATE KEY UPDATE senha=VALUES(senha),ativo=1")->execute([$antigo]);
    conferir(!password_verify('admin123',$antigo),'Reproduz o erro do SQL original');
    conferir(migrarHashAdminDemonstracao($pdo),'Migra somente o hash original conhecido');
    $hash = $pdo->query("SELECT senha FROM administradores WHERE email='admin@princescup.com'")->fetchColumn();
    conferir(password_verify('admin123',$hash),'Senha de demonstração passa na verificação normal');
    conferir(!password_verify('senha-incorreta',$hash),'Senha errada continua rejeitada');
    conferir(!migrarHashAdminDemonstracao($pdo),'Segunda execução não altera a senha');
    $particular = password_hash('SenhaParticularTeste2026',PASSWORD_BCRYPT);
    $pdo->prepare("UPDATE administradores SET senha=? WHERE email='admin@princescup.com'")->execute([$particular]);
    conferir(!migrarHashAdminDemonstracao($pdo),'Preserva senha personalizada');
    $atual = $pdo->query("SELECT senha FROM administradores WHERE email='admin@princescup.com'")->fetchColumn();
    conferir($atual === $particular && !password_verify('admin123',$atual),'Senha padrão não substitui senha personalizada');
    $pdo->prepare("UPDATE administradores SET senha=?,ativo=0 WHERE email='admin@princescup.com'")->execute([$antigo]);
    migrarHashAdminDemonstracao($pdo);
    conferir((int)$pdo->query("SELECT ativo FROM administradores WHERE email='admin@princescup.com'")->fetchColumn()===0,'Não reativa conta bloqueada');
    $pdo->prepare("INSERT INTO administradores(nome,email,senha,nivel) VALUES('Outra conta','qa-legado-outra@example.com',?,'editor')")->execute([$antigo]);
    migrarHashAdminDemonstracao($pdo);
    conferir($pdo->query("SELECT senha FROM administradores WHERE email='qa-legado-outra@example.com'")->fetchColumn()===$antigo,'Não altera contas de outros e-mails');
    echo "$verificacoes verificações concluídas.\n";
} finally {
    if ($pdo->inTransaction()) $pdo->rollBack();
}
