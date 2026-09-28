<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'includes/recuperacao.php';
require_once 'includes/auth-layout.php';
$pdo = getDB();
$tipo = ($_POST['tipo'] ?? $_GET['tipo'] ?? '') === 'admin' ? 'admin' : 'usuario';
$erro = ''; $sucesso = false;
$disponivel = recuperacaoDisponivel($pdo) && emailConfigurado();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    if (!$disponivel) $erro = 'A recuperação por e-mail está temporariamente indisponível. Entre em contato com a organização do portal.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) $erro = 'Informe um e-mail válido.';
    else {
        $inicio = microtime(true);
        solicitarRecuperacao($pdo, $email, $tipo, $_SERVER['REMOTE_ADDR'] ?? '');
        // Reduz diferenças de tempo em respostas rápidas. O envio SMTP é síncrono.
        $restante = 1.0 - (microtime(true) - $inicio);
        if ($restante > 0) usleep((int) ($restante * 1000000));
        $sucesso = true;
    }
}
authInicio('Esqueci minha senha', 'Receba um link para escolher uma nova senha.');
?>
<?php if ($sucesso): ?><div class="alert alert-success" role="status">Se existir uma conta ativa com esse e-mail e tipo de acesso, você receberá um link válido por 30 minutos. Confira também o spam. Pedidos repetidos podem exigir uma espera de 15 minutos.</div><p class="community-muted small">Se a mensagem não chegar, tente novamente mais tarde ou entre em contato com a organização.</p>
<?php else: ?>
<?php if ($erro): ?><div class="alert alert-danger" role="alert"><?= h($erro) ?></div><?php endif; ?>
<?php if (!$disponivel): ?><div class="alert alert-warning" role="status">A recuperação por e-mail está temporariamente indisponível. Entre em contato com a organização do portal.</div>
<?php else: ?><form method="post" action="esqueci-senha.php"><?= inputCsrf() ?><div class="mb-3"><label for="tipo-recuperacao" class="form-label">Tipo de conta</label><select class="form-select" name="tipo" id="tipo-recuperacao"><option value="usuario" <?= $tipo === 'usuario' ? 'selected' : '' ?>>Usuário</option><option value="admin" <?= $tipo === 'admin' ? 'selected' : '' ?>>Administrador</option></select></div><div class="mb-4"><label for="email-recuperacao" class="form-label">E-mail cadastrado</label><input class="form-control" type="email" name="email" id="email-recuperacao" autocomplete="email" maxlength="150" required value="<?= h($email ?? '') ?>"></div><button class="btn btn-primary w-100" type="submit">Enviar link de recuperação</button></form><?php endif; endif; ?>
<?php authFim($tipo); ?>
