<?php
/**
 * PRINCES CUP NEWS — esqueci-senha.php
 * A pessoa informa o e-mail cadastrado e recebe um link de redefinição (PHPMailer).
 */
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'includes/recuperacao.php';
require_once 'includes/auth-layout.php';

$pdo = getDB();
$tipo = ($_GET['tipo'] ?? $_POST['tipo'] ?? '') === 'admin' ? 'admin' : 'usuario'; // só define o "Voltar ao login"
$erro = '';
$sucesso = false;
$email = '';
$disponivel = recuperacaoDisponivel($pdo) && emailConfigurado();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    if (!$disponivel) {
        $erro = 'A recuperação por e-mail está temporariamente indisponível. Fale com a organização do campeonato.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $erro = 'Digite um e-mail válido, por exemplo nome@gmail.com.';
    } else {
        $inicio = microtime(true);
        solicitarRecuperacao($pdo, $email, $_SERVER['REMOTE_ADDR'] ?? '');
        // Tempo mínimo de resposta: não revela se o e-mail existe pela demora do envio.
        $restante = 1.5 - (microtime(true) - $inicio);
        if ($restante > 0) usleep((int) ($restante * 1000000));
        $sucesso = true;
    }
}

authInicio('Esqueceu a senha?', 'Digite o e-mail da sua conta. Enviaremos um link para você criar uma nova senha.', 'bi-key');
?>
<?php if ($sucesso): ?>
    <div class="auth-feedback auth-feedback-ok" role="status">
        <span class="auth-feedback-icon"><i class="bi bi-envelope-check" aria-hidden="true"></i></span>
        <div>
            <strong>Confira seu e-mail</strong>
            <p>Se <b><?= h(mascararEmail($email)) ?></b> estiver cadastrado, você receberá um link para criar uma nova senha. Ele vale por <?= RECUPERACAO_VALIDADE_MIN ?> minutos.</p>
        </div>
    </div>
    <ul class="auth-dicas">
        <li><i class="bi bi-inbox" aria-hidden="true"></i> Não chegou? Veja também a caixa de spam e promoções.</li>
        <li><i class="bi bi-hourglass-split" aria-hidden="true"></i> Pedidos repetidos podem exigir uma espera de 15 minutos.</li>
    </ul>
    <a class="btn btn-outline-primary w-100" href="esqueci-senha.php?tipo=<?= h($tipo) ?>"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Enviar para outro e-mail</a>
<?php else: ?>
    <?php if ($erro): ?><div class="alert alert-danger" role="alert"><i class="bi bi-exclamation-circle" aria-hidden="true"></i> <?= h($erro) ?></div><?php endif; ?>
    <?php if (!$disponivel): ?>
        <div class="alert alert-warning" role="status"><i class="bi bi-tools" aria-hidden="true"></i> O envio de e-mails ainda não foi configurado. Um administrador pode ativar em <b>Painel administrativo → Configurar e-mail</b>.</div>
    <?php else: ?>
        <form method="post" action="esqueci-senha.php" novalidate class="auth-form" data-loading-form>
            <?= inputCsrf() ?>
            <input type="hidden" name="tipo" value="<?= h($tipo) ?>">
            <div class="mb-4">
                <label for="email-recuperacao" class="form-label">E-mail cadastrado</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope" aria-hidden="true"></i></span>
                    <input class="form-control" type="email" name="email" id="email-recuperacao" autocomplete="email" maxlength="150" placeholder="seu@email.com" required autofocus value="<?= h($email) ?>">
                </div>
                <small class="form-text">Use o mesmo e-mail com que você entra no portal.</small>
            </div>
            <button class="btn btn-primary w-100" type="submit"><i class="bi bi-send" aria-hidden="true"></i> <span>Enviar link de recuperação</span></button>
        </form>
    <?php endif; ?>
<?php endif; ?>
<?php authFim($tipo); ?>
