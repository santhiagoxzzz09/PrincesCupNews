<?php
/**
 * PRINCES CUP NEWS — includes/recuperacao.php
 * Recuperação de senha por LINK enviado ao e-mail cadastrado (PHPMailer).
 *
 * Fluxo:
 *  1. A pessoa informa o e-mail em esqueci-senha.php.
 *  2. Se houver conta ativa (leitor e/ou administrador) com esse e-mail, geramos um
 *     token aleatório de 64 caracteres e enviamos o link redefinir-senha.php?token=...
 *  3. No banco fica apenas o SHA-256 do token (nunca o token puro), com validade de
 *     RECUPERACAO_VALIDADE_MIN minutos e vínculo com a senha atual da conta.
 *  4. O link só pode ser usado uma vez; trocar a senha invalida todos os outros links.
 *
 * Usa as tabelas existentes recuperacoes_senha e limites_recuperacao (banco/atualizar_recuperacao.sql).
 */
require_once __DIR__ . '/email.php';

const RECUPERACAO_VALIDADE_MIN = 30;

function recuperacaoDisponivel(PDO $pdo): bool
{
    return (int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('recuperacoes_senha','limites_recuperacao')")->fetchColumn() === 2;
}

/** Tabela de cada tipo de conta. Lista fechada: o nome nunca vem do usuário. */
function tabelaConta(string $tipo): string
{
    return match ($tipo) {
        'admin' => 'administradores',
        'usuario' => 'usuarios',
        default => throw new InvalidArgumentException('Tipo de conta inválido.'),
    };
}

/**
 * Limitador simples por janela de 15 minutos.
 * $regras = ['identificador' => limite, ...]. Retorna false se algum limite estourou.
 */
function registrarTentativa(PDO $pdo, array $regras): bool
{
    $pdo->beginTransaction();
    try {
        $permitido = true;
        foreach ($regras as $origem => $limite) {
            $chave = hash('sha256', $origem);
            $pdo->prepare('INSERT IGNORE INTO limites_recuperacao(chave) VALUES (?)')->execute([$chave]);
            $st = $pdo->prepare('SELECT tentativas,(inicio <= DATE_SUB(NOW(),INTERVAL 15 MINUTE)) expirou FROM limites_recuperacao WHERE chave=? FOR UPDATE');
            $st->execute([$chave]);
            $linha = $st->fetch();
            $tentativas = $linha['expirou'] ? 0 : (int) $linha['tentativas'];
            if ($tentativas >= $limite) $permitido = false;
            $pdo->prepare('UPDATE limites_recuperacao SET tentativas=?,inicio=IF(?,NOW(),inicio) WHERE chave=?')
                ->execute([min($tentativas + 1, 1000), (int) $linha['expirou'], $chave]);
        }
        $pdo->commit();
        return $permitido;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function limparRecuperacoesAntigas(PDO $pdo): void
{
    $pdo->exec('DELETE FROM limites_recuperacao WHERE inicio < DATE_SUB(NOW(),INTERVAL 1 DAY)');
    $pdo->exec('DELETE FROM recuperacoes_senha WHERE expira_em < DATE_SUB(NOW(),INTERVAL 1 DAY)');
}

/** Gera o token puro (vai no link) e o hash que fica no banco. */
function gerarTokenRecuperacao(): array
{
    $token = bin2hex(random_bytes(32)); // 64 caracteres hexadecimais
    return [$token, hash('sha256', $token)];
}

function tokenComFormatoValido(string $token): bool
{
    return (bool) preg_match('/\A[a-f0-9]{64}\z/D', $token);
}

/**
 * Procura contas ativas com o e-mail informado e envia um link para cada uma.
 * Não informa ao visitante se o e-mail existe (evita descobrir contas cadastradas).
 */
function solicitarRecuperacao(PDO $pdo, string $email, string $ip): void
{
    $email = trim($email);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return;
    $permitido = registrarTentativa($pdo, [
        'ip:' . $ip => 20,
        'email:' . mb_strtolower($email) => 3,
    ]);
    limparRecuperacoesAntigas($pdo);
    if (!$permitido) return;

    foreach (['usuario', 'admin'] as $tipo) {
        $st = $pdo->prepare('SELECT id,nome,email,senha FROM ' . tabelaConta($tipo) . ' WHERE email=? AND ativo=1');
        $st->execute([$email]);
        $conta = $st->fetch();
        if ($conta) enviarLinkParaConta($pdo, $conta, $tipo);
    }
}

function enviarLinkParaConta(PDO $pdo, array $conta, string $tipo): void
{
    [$token, $tokenHash] = gerarTokenRecuperacao();
    $pdo->prepare('INSERT INTO recuperacoes_senha(tipo,conta_id,token_hash,hash_senha,expira_em) VALUES (?,?,?,?,DATE_ADD(NOW(),INTERVAL ' . RECUPERACAO_VALIDADE_MIN . ' MINUTE))')
        ->execute([$tipo, $conta['id'], $tokenHash, hash('sha256', $conta['senha'])]);
    $id = (int) $pdo->lastInsertId();
    try {
        enviarEmailRecuperacao($conta['email'], $conta['nome'], linkRecuperacao($token), $tipo, RECUPERACAO_VALIDADE_MIN);
        // Um novo link invalida os anteriores da mesma conta.
        $pdo->prepare('UPDATE recuperacoes_senha SET usado_em=NOW() WHERE tipo=? AND conta_id=? AND id<? AND usado_em IS NULL')
            ->execute([$tipo, $conta['id'], $id]);
    } catch (Throwable $e) {
        $pdo->prepare('DELETE FROM recuperacoes_senha WHERE id=?')->execute([$id]);
        // Não registra destinatário, token nem credenciais SMTP no log.
        error_log('PCN: falha no envio do link de recuperação (' . get_class($e) . '). Verifique includes/email-config.local.php.');
    }
}

/**
 * Valida o token do link. Retorna dados mínimos da recuperação ou null.
 * Recusa: formato inválido, token inexistente, expirado, já usado, conta inativa
 * ou senha já alterada depois do pedido.
 */
function buscarRecuperacaoPorToken(PDO $pdo, string $token, bool $bloquear = false): ?array
{
    if (!tokenComFormatoValido($token)) return null;
    $st = $pdo->prepare('SELECT * FROM recuperacoes_senha WHERE token_hash=? AND usado_em IS NULL AND expira_em>NOW()' . ($bloquear ? ' FOR UPDATE' : ''));
    $st->execute([hash('sha256', $token)]);
    $rec = $st->fetch();
    if (!$rec) return null;
    $st = $pdo->prepare('SELECT id,nome,email,senha FROM ' . tabelaConta($rec['tipo']) . ' WHERE id=? AND ativo=1' . ($bloquear ? ' FOR UPDATE' : ''));
    $st->execute([$rec['conta_id']]);
    $conta = $st->fetch();
    if (!$conta || !hash_equals($rec['hash_senha'], hash('sha256', $conta['senha']))) return null;
    return ['id' => (int) $rec['id'], 'tipo' => $rec['tipo'], 'conta_id' => (int) $conta['id'], 'nome' => $conta['nome'], 'email' => $conta['email'], 'expira_em' => $rec['expira_em']];
}

/** Limita aberturas/envios do formulário de nova senha por IP. */
function permitirUsoToken(PDO $pdo, string $ip): bool
{
    return registrarTentativa($pdo, ['token-ip:' . $ip => 30]);
}

/** Troca a senha usando o token do link. Retorna o tipo da conta ('usuario'/'admin') ou null. */
function redefinirSenhaPorToken(PDO $pdo, string $token, string $senha): ?string
{
    if (mb_strlen($senha) < 8 || strlen($senha) > 72) {
        throw new InvalidArgumentException('Use pelo menos 8 caracteres. Se a senha for muito longa, escolha uma menor.');
    }
    if (!tokenComFormatoValido($token)) return null;
    $novoHash = password_hash($senha, PASSWORD_BCRYPT, ['cost' => 12]);
    $pdo->beginTransaction();
    try {
        $rec = buscarRecuperacaoPorToken($pdo, $token, true);
        if (!$rec) { $pdo->rollBack(); return null; }
        $pdo->prepare('UPDATE ' . tabelaConta($rec['tipo']) . ' SET senha=? WHERE id=?')->execute([$novoHash, $rec['conta_id']]);
        $pdo->prepare('UPDATE recuperacoes_senha SET usado_em=NOW() WHERE tipo=? AND conta_id=? AND usado_em IS NULL')
            ->execute([$rec['tipo'], $rec['conta_id']]);
        $pdo->commit();
        return $rec['tipo'];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

/** Mostra o e-mail parcialmente: fe***@gmail.com */
function mascararEmail(string $email): string
{
    [$local, $dominio] = array_pad(explode('@', $email, 2), 2, '');
    $visivel = mb_substr($local, 0, min(2, mb_strlen($local)));
    return $visivel . str_repeat('•', max(3, mb_strlen($local) - 2)) . '@' . $dominio;
}
