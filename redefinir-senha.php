<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'includes/recuperacao.php';
require_once 'includes/auth-layout.php';
header('Cache-Control: no-store, private'); header('Referrer-Policy: no-referrer');
$pdo = getDB(); $erro = ''; $sucesso = false;
$disponivel = recuperacaoDisponivel($pdo);
if (isset($_GET['token'])) {
    $tokenEntrada = is_string($_GET['token']) ? $_GET['token'] : '';
    unset($_SESSION['token_redefinicao']);
    if ($disponivel && buscarRecuperacao($pdo, $tokenEntrada)) {
        session_regenerate_id(true); $_SESSION['token_redefinicao'] = $tokenEntrada;
    }
    header('Location: ' . url('redefinir-senha.php')); exit;
}
$token = $_SESSION['token_redefinicao'] ?? '';
$recuperacao = $disponivel ? buscarRecuperacao($pdo, $token) : null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $senha = is_string($_POST['senha'] ?? null) ? $_POST['senha'] : '';
    $confirmacao = is_string($_POST['confirmacao'] ?? null) ? $_POST['confirmacao'] : '';
    if (!$recuperacao) $erro = 'Este link é inválido, expirou ou já foi utilizado. Solicite um novo.';
    elseif ($senha !== $confirmacao) $erro = 'As senhas não coincidem.';
    else {
        try {
            $sucesso = redefinirSenha($pdo, $token, $senha);
            if (!$sucesso) $erro = 'Este link não está mais disponível. Solicite um novo.';
            else {
                // Exige novo login e encerra também a sessão deste navegador.
                $_SESSION = []; session_regenerate_id(true);
            }
        } catch (InvalidArgumentException $e) { $erro = $e->getMessage(); }
    }
}
authInicio('Escolha uma nova senha', 'Use uma senha que você ainda não utiliza em outros sites.');
?>
<?php if ($sucesso): ?><div class="alert alert-success" role="status">Senha atualizada. Faça login com sua nova senha. As sessões anteriores foram encerradas.</div>
<?php else: ?>
<?php if ($erro): ?><div class="alert alert-danger" role="alert"><?= h($erro) ?></div><?php endif; ?>
<?php if (!$recuperacao): ?><div class="alert alert-warning">O link é inválido, expirou ou já foi utilizado.</div><a class="btn btn-primary w-100" href="esqueci-senha.php">Solicitar novo link</a>
<?php else: ?><form method="post" action="redefinir-senha.php"><?= inputCsrf() ?><div class="mb-3"><label for="nova-senha" class="form-label">Nova senha</label><input type="password" class="form-control" id="nova-senha" name="senha" autocomplete="new-password" minlength="8" maxlength="72" aria-describedby="senha-ajuda" required><small id="senha-ajuda" class="community-muted">Pelo menos 8 caracteres.</small></div><div class="mb-4"><label for="confirmacao-senha" class="form-label">Confirmar nova senha</label><input type="password" class="form-control" id="confirmacao-senha" name="confirmacao" autocomplete="new-password" minlength="8" maxlength="72" required></div><button class="btn btn-primary w-100" type="submit">Salvar nova senha</button></form><?php endif; endif; ?>
<?php authFim($recuperacao['tipo'] ?? 'usuario'); ?>
