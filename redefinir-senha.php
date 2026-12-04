<?php
/**
 * PRINCES CUP NEWS — redefinir-senha.php
 * Aberto pelo link do e-mail (redefinir-senha.php?token=...).
 * O token sai da barra de endereço logo na chegada (fica só na sessão) para não ficar no histórico.
 */
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'includes/recuperacao.php';
require_once 'includes/auth-layout.php';
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');

$pdo = getDB();
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$disponivel = recuperacaoDisponivel($pdo);

// 1) Chegada pelo link: guarda o token na sessão e limpa a URL.
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['token'])) {
    $_SESSION['recuperacao_token'] = is_string($_GET['token']) ? strtolower(trim($_GET['token'])) : '';
    header('Location: redefinir-senha.php', true, 303);
    exit;
}

$token = is_string($_SESSION['recuperacao_token'] ?? null) ? $_SESSION['recuperacao_token'] : '';
$erro = '';
$sucesso = false;
$tipoConta = 'usuario';
$recuperacao = null;
$bloqueado = false;

if ($disponivel && $token !== '') {
    if (!permitirUsoToken($pdo, $ip)) {
        $bloqueado = true;
    } else {
        $recuperacao = buscarRecuperacaoPorToken($pdo, $token);
    }
}
if ($recuperacao) $tipoConta = $recuperacao['tipo'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $recuperacao) {
    exigirCsrf();
    $senha = is_string($_POST['senha'] ?? null) ? $_POST['senha'] : '';
    $confirmacao = is_string($_POST['confirmacao'] ?? null) ? $_POST['confirmacao'] : '';
    if ($senha !== $confirmacao) {
        $erro = 'As duas senhas digitadas não são iguais.';
    } else {
        try {
            $tipoTrocado = redefinirSenhaPorToken($pdo, $token, $senha);
            if ($tipoTrocado === null) {
                $erro = 'Este link expirou ou já foi usado. Peça um novo.';
                $recuperacao = null;
            } else {
                $sucesso = true;
                $tipoConta = $tipoTrocado;
                // Encerra qualquer sessão deste navegador; outras sessões caem pela troca da senha.
                $_SESSION = [];
                session_regenerate_id(true);
            }
        } catch (InvalidArgumentException $e) {
            $erro = $e->getMessage();
        }
    }
}

if ($sucesso) {
    authInicio('Senha atualizada!', 'Pronto. Agora é só entrar com a nova senha.', 'bi-check2-circle');
    ?>
    <div class="auth-feedback auth-feedback-ok" role="status">
        <span class="auth-feedback-icon"><i class="bi bi-shield-check" aria-hidden="true"></i></span>
        <div><strong>Tudo certo</strong><p>Sua senha foi trocada e as sessões abertas em outros aparelhos foram encerradas.</p></div>
    </div>
    <a class="btn btn-primary w-100" href="<?= h(url($tipoConta === 'admin' ? 'login.php?tipo=admin' : 'login.php')) ?>"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Fazer login</a>
    <?php
    authFim($tipoConta, false);
    exit;
}

if (!$recuperacao) {
    authInicio('Link inválido ou expirado', 'Por segurança, cada link funciona uma única vez e por ' . RECUPERACAO_VALIDADE_MIN . ' minutos.', 'bi-link-45deg');
    ?>
    <div class="auth-feedback auth-feedback-erro" role="alert">
        <span class="auth-feedback-icon"><i class="bi bi-x-octagon" aria-hidden="true"></i></span>
        <div>
            <strong><?= $bloqueado ? 'Muitas tentativas' : 'Não foi possível usar este link' ?></strong>
            <p><?= $bloqueado ? 'Aguarde 15 minutos e tente novamente.' : ($erro ?: 'Ele pode ter expirado, já ter sido usado, ou um link mais novo foi enviado depois dele.') ?></p>
        </div>
    </div>
    <a class="btn btn-primary w-100" href="esqueci-senha.php"><i class="bi bi-envelope" aria-hidden="true"></i> Pedir um novo link</a>
    <?php
    authFim('usuario');
    exit;
}

authInicio('Crie sua nova senha', 'Olá, ' . $recuperacao['nome'] . '! Escolha uma senha nova para ' . mascararEmail($recuperacao['email']) . '.', 'bi-shield-lock');
?>
<?php if ($erro): ?><div class="alert alert-danger" role="alert"><i class="bi bi-exclamation-circle" aria-hidden="true"></i> <?= h($erro) ?></div><?php endif; ?>
<form method="post" action="redefinir-senha.php" class="auth-form" data-senha-form>
    <?= inputCsrf() ?>
    <div class="mb-3">
        <label for="nova-senha" class="form-label">Nova senha</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock" aria-hidden="true"></i></span>
            <input type="password" class="form-control" id="nova-senha" name="senha" autocomplete="new-password" minlength="8" maxlength="72" aria-describedby="senha-forca" required autofocus>
            <button type="button" class="input-group-text btn-ver-senha" data-alvo="nova-senha" aria-label="Mostrar senha"><i class="bi bi-eye" aria-hidden="true"></i></button>
        </div>
        <div class="senha-forca" id="senha-forca" aria-live="polite"><span class="senha-forca-barra"><i></i></span><small>Mínimo de 8 caracteres.</small></div>
    </div>
    <div class="mb-4">
        <label for="confirmacao-senha" class="form-label">Confirme a nova senha</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock-fill" aria-hidden="true"></i></span>
            <input type="password" class="form-control" id="confirmacao-senha" name="confirmacao" autocomplete="new-password" minlength="8" maxlength="72" required>
        </div>
        <small class="form-text senha-confere" id="senha-confere" aria-live="polite"></small>
    </div>
    <button class="btn btn-primary w-100" type="submit"><i class="bi bi-check2" aria-hidden="true"></i> Salvar nova senha</button>
</form>
<script<?= nonce() ?>>
(() => {
    const s = document.getElementById('nova-senha'), c = document.getElementById('confirmacao-senha');
    const forca = document.getElementById('senha-forca'), txt = forca.querySelector('small'), confere = document.getElementById('senha-confere');
    const niveis = ['Muito fraca', 'Fraca', 'Razoável', 'Boa', 'Forte'];
    const atualizar = () => {
        const v = s.value; let p = 0;
        if (v.length >= 8) p++; if (v.length >= 12) p++;
        if (/[a-z]/.test(v) && /[A-Z]/.test(v)) p++; if (/\d/.test(v)) p++; if (/[^A-Za-z0-9]/.test(v)) p++;
        p = Math.min(p, 4);
        forca.dataset.nivel = v ? p : '';
        txt.textContent = v ? (v.length < 8 ? 'Faltam ' + (8 - v.length) + ' caracteres' : 'Força: ' + niveis[p]) : 'Mínimo de 8 caracteres.';
        if (c.value) { const ok = c.value === v; confere.textContent = ok ? 'As senhas conferem' : 'As senhas ainda não são iguais'; confere.className = 'form-text senha-confere ' + (ok ? 'ok' : 'erro'); }
        else confere.textContent = '';
    };
    s.addEventListener('input', atualizar); c.addEventListener('input', atualizar);
    document.querySelectorAll('.btn-ver-senha').forEach(b => b.addEventListener('click', () => {
        const alvo = document.getElementById(b.dataset.alvo), mostrar = alvo.type === 'password';
        alvo.type = mostrar ? 'text' : 'password'; c.type = alvo.type;
        b.querySelector('i').className = mostrar ? 'bi bi-eye-slash' : 'bi bi-eye';
        b.setAttribute('aria-label', mostrar ? 'Ocultar senha' : 'Mostrar senha');
    }));
})();
</script>
<?php authFim($tipoConta); ?>
