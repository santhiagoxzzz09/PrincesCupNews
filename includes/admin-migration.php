<?php
/**
 * Corrige exclusivamente o hash defeituoso da conta de demonstração distribuída
 * no SQL original. Não cria contas, não reativa administradores e não modifica
 * uma senha que o proprietário já tenha trocado. O login continua exigindo
 * password_verify normalmente após a migração.
 */
function migrarHashAdminDemonstracao(PDO $pdo): bool
{
    $email = 'admin@princescup.com';
    $hashOriginal = '$2y$12$xWGF1VQyFY3rCXvOMXRoKOGwi4h0XKvDzR7mfPxT.I9lSKWEqJlbS';
    $st = $pdo->prepare('SELECT id FROM administradores WHERE email=? AND BINARY senha=?');
    $st->execute([$email, $hashOriginal]);
    $id = $st->fetchColumn();
    if (!$id) return false;

    // A cláusula da senha impede sobrescrever uma alteração simultânea.
    $st = $pdo->prepare('UPDATE administradores SET senha=? WHERE id=? AND email=? AND BINARY senha=?');
    $st->execute([
        password_hash('admin123', PASSWORD_BCRYPT, ['cost' => 12]),
        $id,
        $email,
        $hashOriginal,
    ]);
    return $st->rowCount() === 1;
}
