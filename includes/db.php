<?php
require_once __DIR__ . "/config.php";
define("DB_HOST", getenv("DB_HOST") ?: "localhost");
define("DB_NAME", getenv("DB_NAME") ?: "princes_cup");
define("DB_USER", getenv("DB_USER") ?: "root");
define("DB_PASS", getenv("DB_PASS") ?: "");
define("DB_CHARSET", "utf8mb4");

function getDB(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            "mysql:host=%s;dbname=%s;charset=%s",
            DB_HOST,
            DB_NAME,
            DB_CHARSET,
        );
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            $pdo->exec("SET time_zone = '-03:00'");
            // Banco antigo? Adiciona as colunas novas automaticamente (uma vez por sessão).
            if (PHP_SAPI !== "cli" && empty($_SESSION["pcn_estrutura_v2"])) {
                require_once __DIR__ . "/estrutura.php";
                try {
                    garantirEstruturaBanco($pdo);
                    $_SESSION["pcn_estrutura_v2"] = true;
                } catch (PDOException $e) {
                    error_log("PCN: não foi possível atualizar a estrutura do banco: " . $e->getMessage());
                }
            }
        } catch (PDOException $e) {
            error_log("Erro de conexão: " . $e->getMessage());
            die('<div style="font-family:sans-serif;padding:40px;text-align:center;">
                    <h2 style="color:#dc3545;">Erro de Conexão</h2>
                    <p>Não foi possível conectar ao banco de dados.<br>
                    Verifique se o MySQL está ativo no XAMPP e se o banco <strong>princes_cup</strong> foi criado.</p>
                 </div>');
        }
    }
    return $pdo;
}
