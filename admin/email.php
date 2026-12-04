<?php
/**
 * PRINCES CUP NEWS — admin/email.php
 * Tela para configurar o e-mail que o PHPMailer usa na recuperação de senha.
 * Só administradores "super" acessam (regra de podeAdministrar()).
 */
require_once __DIR__ . '/../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_once '../includes/email.php';
require_once 'includes/layout.php';
requireAdmin();

$c = configEmail();
$erro = '';
$testeOk = '';

$modoAtual = $c['provider'] === 'arquivo' ? 'teste' : (($c['provider'] === 'smtp' && $c['host'] === 'smtp.gmail.com') ? 'gmail' : ($c['provider'] === 'smtp' ? 'smtp' : 'smtp'));
$placeholder = str_contains((string) $c['username'], 'SEU-EMAIL') || str_contains((string) $c['password'], 'SENHA-DE-APP');
$temSenha = !$placeholder && $c['password'] !== '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirCsrf();
    $acao = $_POST['acao'] ?? 'salvar';
    $modo = in_array($_POST['modo'] ?? '', ['gmail', 'smtp', 'teste'], true) ? $_POST['modo'] : 'gmail';
    $email = trim((string) ($_POST['email'] ?? ''));
    $senha = preg_replace('/\s+/', '', (string) ($_POST['senha'] ?? '')); // senha de app costuma vir com espaços
    $nome = trim(preg_replace('/[\r\n]+/', ' ', (string) ($_POST['nome'] ?? 'Princes Cup News')));
    $site = rtrim(trim((string) ($_POST['site'] ?? '')), '/');

    try {
        if ($acao === 'salvar') {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Digite um e-mail válido para ser o remetente.');
            $u = parse_url($site);
            if (!$u || !isset($u['host']) || !in_array($u['scheme'] ?? '', ['http', 'https'], true)) throw new InvalidArgumentException('Endereço do site inválido. Exemplo: http://localhost/PrincesCupNews');
            if (($u['scheme'] ?? '') === 'http' && !in_array($u['host'], ['localhost', '127.0.0.1'], true)) throw new InvalidArgumentException('Fora do seu computador o endereço precisa começar com https://');
            $nova = ['enabled' => true, 'app_url' => $site, 'from' => $email, 'from_name' => $nome !== '' ? mb_substr($nome, 0, 60) : 'Princes Cup News'];
            if ($modo === 'teste') {
                $nova['provider'] = 'arquivo';
            } else {
                $nova['provider'] = 'smtp';
                $nova['username'] = $email;
                if ($modo === 'gmail') {
                    $nova += ['host' => 'smtp.gmail.com', 'port' => 587, 'security' => 'tls'];
                } else {
                    $host = trim((string) ($_POST['host'] ?? ''));
                    if (!preg_match('/\A[a-z0-9.-]+\z/i', $host)) throw new InvalidArgumentException('Informe o servidor SMTP, por exemplo smtp.seuprovedor.com.br');
                    $nova += ['host' => $host, 'port' => max(1, min(65535, (int) ($_POST['porta'] ?? 587))), 'security' => ($_POST['seguranca'] ?? 'tls') === 'ssl' ? 'ssl' : 'tls'];
                }
                if ($senha !== '') $nova['password'] = $senha;
                elseif (!$temSenha) throw new InvalidArgumentException($modo === 'gmail' ? 'Cole a senha de app de 16 letras gerada no Google.' : 'Informe a senha do e-mail.');
            }
            salvarConfigEmail($nova);
            confirmar('email.php', 'Configuração salva. Agora clique em "Enviar e-mail de teste" para conferir.');
        }
        if ($acao === 'testar') {
            $destino = trim((string) ($_POST['destino'] ?? ''));
            if (!filter_var($destino, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Digite o e-mail que vai receber o teste.');
            $html = emailRecuperacaoHtml($_SESSION['admin_nome'] ?? 'Administrador', rtrim($c['app_url'], '/') . '/login.php', 'admin', 30);
            $html = str_replace(['Redefinição de senha', 'Criar nova senha'], ['Teste de envio funcionando', 'Abrir o portal'], $html);
            enviarEmail($destino, $_SESSION['admin_nome'] ?? '', 'Teste de e-mail — Princes Cup News', $html, "Teste de envio do Princes Cup News. Se você recebeu, a recuperação de senha está pronta.");
            $testeOk = $c['provider'] === 'arquivo'
                ? 'Modo teste: o e-mail foi salvo na pasta emails-teste/ do projeto (abra o arquivo .html no navegador).'
                : 'E-mail enviado para ' . $destino . '. Confira a caixa de entrada e o spam. A recuperação de senha já está funcionando.';
        }
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    } catch (Throwable $e) {
        $erro = explicarErroEmail($e);
    }
}

$configurado = emailConfigurado();
adminInicio('Configurar e-mail');
?>
<div class="em-page">
  <header class="em-head">
    <span class="em-icon"><i class="bi bi-envelope-at"></i></span>
    <div>
      <h2>E-mail da recuperação de senha</h2>
      <p>É deste e-mail que sai o link "Esqueci minha senha". O envio usa o PHPMailer.</p>
    </div>
    <span class="em-status <?= $configurado ? 'ok' : 'off' ?>"><i class="bi <?= $configurado ? 'bi-check-circle-fill' : 'bi-x-circle-fill' ?>"></i> <?= $configurado ? ($c['provider'] === 'arquivo' ? 'Ativo (modo teste)' : 'Ativo') : 'Não configurado' ?></span>
  </header>

  <?= mostrarConfirmacao() ?>
  <?php if ($erro): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> <?= h($erro) ?></div><?php endif; ?>
  <?php if ($testeOk): ?><div class="alert alert-success"><i class="bi bi-send-check"></i> <?= h($testeOk) ?></div><?php endif; ?>

  <div class="em-grid">
    <form method="post" class="em-card" id="formEmail" novalidate>
      <?= inputCsrf() ?><input type="hidden" name="acao" value="salvar">
      <h3><span>1</span> Como enviar</h3>
      <div class="em-modos">
        <label><input type="radio" name="modo" value="gmail" <?= $modoAtual === 'gmail' ? 'checked' : '' ?>><span><i class="bi bi-google"></i><b>Gmail</b><small>Recomendado</small></span></label>
        <label><input type="radio" name="modo" value="smtp" <?= $modoAtual === 'smtp' ? 'checked' : '' ?>><span><i class="bi bi-hdd-network"></i><b>Outro SMTP</b><small>Hospedagem/empresa</small></span></label>
        <label><input type="radio" name="modo" value="teste" <?= $modoAtual === 'teste' ? 'checked' : '' ?>><span><i class="bi bi-file-earmark-code"></i><b>Modo teste</b><small>Sem internet</small></span></label>
      </div>

      <h3><span>2</span> Dados do remetente</h3>
      <div class="mb-3">
        <label class="form-label" for="em-email">E-mail que vai enviar</label>
        <input class="form-control" type="email" id="em-email" name="email" required placeholder="seuemail@gmail.com" value="<?= h($placeholder ? '' : (string) $c['from']) ?>">
      </div>
      <div class="mb-3" data-modo="gmail smtp">
        <label class="form-label" for="em-senha"><span data-modo="gmail">Senha de app (16 letras)</span><span data-modo="smtp">Senha do e-mail</span></label>
        <div class="input-group">
          <input class="form-control" type="password" id="em-senha" name="senha" autocomplete="new-password" placeholder="<?= $temSenha ? '•••• já salva — deixe em branco para manter' : 'abcd efgh ijkl mnop' ?>">
          <button class="input-group-text" type="button" id="em-ver" aria-label="Mostrar senha"><i class="bi bi-eye"></i></button>
        </div>
        <small class="form-text" data-modo="gmail">Não é a senha normal do Gmail. Veja o passo a passo ao lado.</small>
      </div>
      <div class="row g-2 mb-3" data-modo="smtp">
        <div class="col-sm-6"><label class="form-label" for="em-host">Servidor SMTP</label><input class="form-control" id="em-host" name="host" placeholder="smtp.seuprovedor.com.br" value="<?= h($c['host'] !== 'smtp.gmail.com' ? (string) $c['host'] : '') ?>"></div>
        <div class="col-6 col-sm-3"><label class="form-label" for="em-porta">Porta</label><input class="form-control" id="em-porta" name="porta" type="number" value="<?= (int) $c['port'] ?: 587 ?>"></div>
        <div class="col-6 col-sm-3"><label class="form-label" for="em-seg">Segurança</label><select class="form-select" id="em-seg" name="seguranca"><option value="tls" <?= $c['security'] !== 'ssl' ? 'selected' : '' ?>>TLS (587)</option><option value="ssl" <?= $c['security'] === 'ssl' ? 'selected' : '' ?>>SSL (465)</option></select></div>
      </div>
      <div class="mb-3">
        <label class="form-label" for="em-nome">Nome que aparece para quem recebe</label>
        <input class="form-control" id="em-nome" name="nome" maxlength="60" value="<?= h((string) $c['from_name']) ?>">
      </div>
      <div class="mb-4">
        <label class="form-label" for="em-site">Endereço do site (vai dentro do link)</label>
        <input class="form-control" id="em-site" name="site" value="<?= h((string) ($c['app_url'] ?: 'http://localhost/PrincesCupNews')) ?>">
        <small class="form-text">No XAMPP: http://localhost/PrincesCupNews</small>
      </div>
      <button class="btn btn-primary btn-lg w-100"><i class="bi bi-floppy"></i> Salvar configuração</button>
    </form>

    <div class="em-side">
      <form method="post" class="em-card">
        <?= inputCsrf() ?><input type="hidden" name="acao" value="testar">
        <h3><span>3</span> Testar o envio</h3>
        <p class="text-muted small">Envia uma mensagem de exemplo usando a configuração salva.</p>
        <div class="input-group">
          <input class="form-control" type="email" name="destino" aria-label="E-mail de destino do teste" required placeholder="para@exemplo.com" value="<?= h((string) ($_POST['destino'] ?? '')) ?>" <?= $configurado ? '' : 'disabled' ?>>
          <button class="btn btn-outline-primary" <?= $configurado ? '' : 'disabled' ?>><i class="bi bi-send"></i> Enviar teste</button>
        </div>
        <?php if (!$configurado): ?><small class="form-text">Salve a configuração primeiro.</small><?php endif; ?>
      </form>

      <div class="em-card em-guia" data-modo="gmail">
        <h3><i class="bi bi-google"></i> Senha de app do Gmail</h3>
        <ol>
          <li>Entre na sua Conta Google e ative a <b>verificação em duas etapas</b>.</li>
          <li>Abra <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener">myaccount.google.com/apppasswords</a>.</li>
          <li>Dê um nome (ex.: <i>Princes Cup</i>) e clique em <b>Criar</b>.</li>
          <li>Copie as 16 letras e cole no campo "Senha de app".</li>
        </ol>
        <p class="small text-muted mb-0">No XAMPP, a linha <code>extension=openssl</code> do <code>php.ini</code> precisa estar ativa (sem <code>;</code> na frente).</p>
      </div>
      <div class="em-card em-guia" data-modo="teste">
        <h3><i class="bi bi-file-earmark-code"></i> Como funciona o modo teste</h3>
        <p class="small mb-0">Nada é enviado pela internet. Cada e-mail vira um arquivo <code>.html</code> na pasta <code>emails-teste/</code> do projeto. Abra o arquivo no navegador e clique no botão do e-mail. Ideal para apresentar sem depender de Wi-Fi.</p>
      </div>
    </div>
  </div>
</div>
<style>
.em-page{max-width:1100px}
.em-head{display:flex;align-items:center;gap:16px;margin-bottom:20px;flex-wrap:wrap}
.em-head h2{margin:0;font-size:1.9rem!important;color:var(--pc-real-950)}
.em-head p{margin:2px 0 0;color:var(--pc-texto-2)}
.em-icon{width:52px;height:52px;border-radius:14px;display:grid;place-items:center;background:rgba(214,181,72,.15);color:var(--pc-ouro-escuro);font-size:1.4rem}
.em-status{margin-left:auto;display:inline-flex;gap:6px;align-items:center;padding:7px 14px;border-radius:999px;font-weight:700;font-size:.86rem}
.em-status.ok{background:#e9f7ef;color:#135c33}.em-status.off{background:#fdeeed;color:#8f231d}
.em-grid{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(0,1fr);gap:20px;align-items:start}
.em-side{display:grid;gap:20px}
.em-card{background:var(--pc-superficie);border:1px solid var(--pc-borda);border-radius:var(--pc-raio);box-shadow:var(--pc-sombra);padding:22px}
.em-card h3{font-family:var(--fonte-titulo)!important;font-size:1.35rem;display:flex;gap:9px;align-items:center;margin:0 0 14px;color:var(--pc-real-950)}
.em-card h3>span{width:26px;height:26px;border-radius:50%;display:grid;place-items:center;background:var(--pc-real-900);color:var(--pc-ouro);font-family:var(--fonte-texto);font-size:.8rem}
.em-card h3+*{margin-top:0}.em-card form h3:not(:first-of-type),.em-card>h3:nth-of-type(2){margin-top:22px}
.em-modos{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:22px}
.em-modos label{cursor:pointer;margin:0;position:relative}
.em-modos input{position:absolute;opacity:0}
.em-modos span{display:grid;justify-items:center;gap:2px;padding:14px 8px;border:1.5px solid #b9bcae;border-radius:12px;text-align:center}
.em-modos i{font-size:1.3rem;color:var(--pc-real-700)}
.em-modos small{color:var(--pc-texto-3);font-size:.74rem}
.em-modos input:checked+span{border-color:var(--pc-real-900);background:var(--pc-real-900);color:#fff}
.em-modos input:checked+span i{color:var(--pc-ouro)}.em-modos input:checked+span small{color:#c9c6b3}
.em-modos input:focus-visible+span{outline:3px solid var(--pc-ouro);outline-offset:2px}
.em-guia ol{padding-left:1.2rem;display:grid;gap:8px;font-size:.92rem}
[data-modo][hidden]{display:none!important}
@media(max-width:991px){.em-grid{grid-template-columns:1fr}}
@media(max-width:480px){.em-modos{grid-template-columns:1fr}.em-modos span{grid-template-columns:auto 1fr;justify-items:start;text-align:left;column-gap:10px}.em-modos i{grid-row:span 2}}
</style>
<script<?= nonce() ?>>
(() => {
  const radios = document.querySelectorAll('input[name=modo]');
  const aplicar = () => {
    const modo = document.querySelector('input[name=modo]:checked')?.value || 'gmail';
    document.querySelectorAll('[data-modo]').forEach(el => { el.hidden = !el.dataset.modo.split(' ').includes(modo); });
  };
  radios.forEach(r => r.addEventListener('change', aplicar)); aplicar();
  document.getElementById('em-ver')?.addEventListener('click', (e) => {
    const s = document.getElementById('em-senha'); s.type = s.type === 'password' ? 'text' : 'password';
    e.currentTarget.querySelector('i').className = s.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
  });
})();
</script>
<?php adminFim(); ?>
