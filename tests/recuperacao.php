<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/recuperacao.php';
$p=getDB();$ok=0;$id=0;
function conferirReset(bool $v,string $s):void{global $ok;if(!$v)throw new RuntimeException('FALHOU: '.$s);echo "OK: $s\n";$ok++;}
function tokenTeste(PDO $p,int $id,string $hash,string $expira='+30 minutes'):string {
 $token=bin2hex(random_bytes(32));$p->prepare("INSERT INTO recuperacoes_senha(tipo,conta_id,token_hash,hash_senha,expira_em) VALUES('usuario',?,?,?,?)")->execute([$id,hash('sha256',$token),hash('sha256',$hash),date('Y-m-d H:i:s',strtotime($expira))]);return $token;
}
try {
 $hash=password_hash('AntigaTeste2026',PASSWORD_BCRYPT);
 $p->prepare('INSERT INTO usuarios(nome,email,senha) VALUES(?,?,?)')->execute(['Teste recuperação','reset-'.bin2hex(random_bytes(6)).'@example.com',$hash]);$id=(int)$p->lastInsertId();
 $t=tokenTeste($p,$id,$hash);
 conferirReset(buscarRecuperacao($p,$t)!==null,'Token válido reconhecido');
 conferirReset(buscarRecuperacao($p,str_repeat('f',64))===null,'Token inexistente recusado');
 conferirReset(buscarRecuperacao($p,'../qualquer')===null,'Formato inválido recusado');
 $expired=tokenTeste($p,$id,$hash,'-1 minute');conferirReset(!redefinirSenha($p,$expired,'NovaSenha2026'),'Token expirado não troca senha');
 try{redefinirSenha($p,$t,'curta');conferirReset(false,'Senha curta recusada');}catch(InvalidArgumentException $e){conferirReset(true,'Senha curta recusada');}
 try{redefinirSenha($p,$t,str_repeat('a',73));conferirReset(false,'Senha além do limite recusada');}catch(InvalidArgumentException $e){conferirReset(true,'Senha além do limite recusada');}
 $p->exec("UPDATE usuarios SET ativo=0 WHERE id=$id");conferirReset(!redefinirSenha($p,$t,'NovaSenha2026'),'Conta inativa não recupera acesso');$p->exec("UPDATE usuarios SET ativo=1 WHERE id=$id");
 $t2=tokenTeste($p,$id,$hash);conferirReset(redefinirSenha($p,$t,'NovaSenha2026'),'Troca válida concluída');
 $novo=$p->query("SELECT senha FROM usuarios WHERE id=$id")->fetchColumn();conferirReset(password_verify('NovaSenha2026',$novo)&&!password_verify('AntigaTeste2026',$novo),'Nova senha substitui a anterior');
 conferirReset(!redefinirSenha($p,$t,'OutraSenha2026'),'Mesmo token não pode ser reutilizado');
 conferirReset(buscarRecuperacao($p,$t2)===null,'Troca invalida outros tokens da conta');
 $t3=tokenTeste($p,$id,$hash);conferirReset(buscarRecuperacao($p,$t3)===null,'Token vinculado à senha anterior é recusado');
 echo "$ok verificações de recuperação concluídas.\n";
}finally{if($id){$p->prepare("DELETE FROM recuperacoes_senha WHERE tipo='usuario' AND conta_id=?")->execute([$id]);$p->prepare('DELETE FROM usuarios WHERE id=?')->execute([$id]);}}
