<?php
/**
 * PRINCES CUP NEWS — includes/limite-login.php
 * Proteção contra tentativa repetida de senha (força bruta) no login.
 * Reaproveita a tabela limites_recuperacao: 5 erros por conta ou 30 por
 * endereço em 15 minutos bloqueiam novas tentativas até a janela expirar.
 * Se a tabela ainda não existir (banco antigo), o login segue sem limite.
 */
const LOGIN_MAX_POR_CONTA = 5;
const LOGIN_MAX_POR_IP = 30;

function chavesLimiteLogin(string $tipo, string $email): array
{
    $ip = $_SERVER["REMOTE_ADDR"] ?? "desconhecido";
    return [
        "login-conta:" . $tipo . ":" . mb_strtolower(trim($email)) => LOGIN_MAX_POR_CONTA,
        "login-ip:" . $ip => LOGIN_MAX_POR_IP,
    ];
}

/** Minutos que faltam para liberar o login; 0 quando não está bloqueado. */
function minutosBloqueioLogin(PDO $pdo, string $tipo, string $email): int
{
    try {
        $espera = 0;
        $st = $pdo->prepare(
            "SELECT tentativas, TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(inicio, INTERVAL 15 MINUTE)) AS resta FROM limites_recuperacao WHERE chave=?",
        );
        foreach (chavesLimiteLogin($tipo, $email) as $origem => $limite) {
            $st->execute([hash("sha256", $origem)]);
            $linha = $st->fetch();
            if ($linha && (int) $linha["resta"] > 0 && (int) $linha["tentativas"] >= $limite) {
                $espera = max($espera, (int) ceil(((int) $linha["resta"]) / 60));
            }
        }
        return $espera;
    } catch (PDOException $e) {
        return 0;
    }
}

function registrarFalhaLogin(PDO $pdo, string $tipo, string $email): void
{
    try {
        foreach (chavesLimiteLogin($tipo, $email) as $origem => $limite) {
            $chave = hash("sha256", $origem);
            $pdo->prepare("INSERT IGNORE INTO limites_recuperacao(chave) VALUES (?)")->execute([$chave]);
            // Janela vencida recomeça a contagem; senão soma mais um erro.
            $pdo->prepare(
                "UPDATE limites_recuperacao SET tentativas=IF(inicio <= DATE_SUB(NOW(), INTERVAL 15 MINUTE), 1, LEAST(tentativas + 1, 1000)), inicio=IF(inicio <= DATE_SUB(NOW(), INTERVAL 15 MINUTE), NOW(), inicio) WHERE chave=?",
            )->execute([$chave]);
        }
    } catch (PDOException $e) {
        error_log("PCN: limite de login indisponível: " . $e->getMessage());
    }
}

/** Login correto zera a contagem daquela conta (a do endereço continua valendo). */
function limparFalhasLogin(PDO $pdo, string $tipo, string $email): void
{
    try {
        $origem = array_key_first(chavesLimiteLogin($tipo, $email));
        $pdo->prepare("DELETE FROM limites_recuperacao WHERE chave=?")->execute([hash("sha256", $origem)]);
    } catch (PDOException $e) {
        // sem tabela: nada a limpar
    }
}

/**
 * Limite de uso genérico (15 minutos) para ações que poderiam ser automatizadas, como
 * cadastro em massa ou enxurrada de comentários. Devolve false quando o limite estourou.
 * Sem a tabela de limites (banco antigo), a ação segue liberada.
 */
function dentroDoLimite(PDO $pdo, string $origem, int $maximo): bool
{
    try {
        $chave = hash("sha256", $origem);
        $pdo->prepare("INSERT IGNORE INTO limites_recuperacao(chave) VALUES (?)")->execute([$chave]);
        $pdo->prepare(
            "UPDATE limites_recuperacao SET tentativas=IF(inicio <= DATE_SUB(NOW(), INTERVAL 15 MINUTE), 1, LEAST(tentativas + 1, 1000)), inicio=IF(inicio <= DATE_SUB(NOW(), INTERVAL 15 MINUTE), NOW(), inicio) WHERE chave=?",
        )->execute([$chave]);
        $st = $pdo->prepare("SELECT tentativas FROM limites_recuperacao WHERE chave=?");
        $st->execute([$chave]);
        return (int) $st->fetchColumn() <= $maximo;
    } catch (PDOException $e) {
        return true;
    }
}
