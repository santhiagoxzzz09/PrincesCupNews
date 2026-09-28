<?php
/** Gerenciamento local de contas administrativas; nunca disponível via navegador. */
if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit();
}
require_once __DIR__ . "/../includes/db.php";
function perguntar(string $rotulo): string {
    fwrite(STDOUT, $rotulo);
    return rtrim(fgets(STDIN), "\r\n");
}

$email = trim(perguntar("E-mail do administrador: "));
$nome = trim(perguntar("Nome: "));
$nivel = trim(perguntar("Nível (super/editor/moderador): "));
fwrite(STDOUT, "Senha nova (a digitação fica visível neste terminal local): ");
$senha = rtrim(fgets(STDIN), "\r\n");
if (
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    !$nome ||
    mb_strlen($nome) > 100 ||
    mb_strlen($senha) < 8 ||
    !in_array($nivel, ["super", "editor", "moderador"], true)
) {
    fwrite(
        STDERR,
        "Dados inválidos. Use e-mail válido, nome até 100 caracteres e senha com 8 ou mais caracteres.\n",
    );
    exit(1);
}
$pdo = getDB();
$pdo->prepare(
    "INSERT INTO administradores(nome,email,senha,nivel,ativo) VALUES(?,?,?,?,1) ON DUPLICATE KEY UPDATE nome=VALUES(nome),senha=VALUES(senha),nivel=VALUES(nivel),ativo=1",
)->execute([
    $nome,
    $email,
    password_hash($senha, PASSWORD_BCRYPT, ["cost" => 12]),
    $nivel,
]);
echo "Administrador salvo.\n";
