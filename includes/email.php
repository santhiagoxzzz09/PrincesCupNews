<?php
/**
 * PRINCES CUP NEWS — includes/email.php
 * Envio de e-mails com PHPMailer (SMTP), Resend (API) ou modo de teste em arquivo.
 * Configuração: includes/email-config.local.php (veja docs/CONFIGURAR_EMAIL.md).
 */
require_once __DIR__ . '/../vendor/phpmailer/src/Exception.php';
require_once __DIR__ . '/../vendor/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../vendor/phpmailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

function configEmail(): array
{
    static $cache = null;
    if ($cache !== null) return $cache;
    $config = ['enabled'=>false,'provider'=>'smtp','api_key'=>'','app_url'=>'','host'=>'','port'=>587,'security'=>'tls','username'=>'','password'=>'','from'=>'','from_name'=>'Princes Cup News','ca_file'=>''];
    $arquivo = __DIR__ . '/email-config.local.php';
    if (is_file($arquivo)) $config = array_replace($config, require $arquivo);
    foreach (['enabled','provider','api_key','app_url','host','port','security','username','password','from','from_name'] as $chave) {
        $valor = getenv('PCN_MAIL_' . strtoupper($chave));
        if ($valor !== false) $config[$chave] = $valor;
    }
    $config['enabled'] = filter_var($config['enabled'], FILTER_VALIDATE_BOOLEAN);
    $config['provider'] = strtolower(trim((string) $config['provider']));
    return $cache = $config;
}

function emailConfigurado(): bool
{
    $c = configEmail(); $url = parse_url((string) $c['app_url']);
    $urlValida = $url && isset($url['host']) &&
        !isset($url['user']) && !isset($url['query']) && !isset($url['fragment']) &&
        (($url['scheme'] ?? '') === 'https' || (($url['scheme'] ?? '') === 'http' && in_array($url['host'], ['localhost','127.0.0.1','[::1]'], true)));
    if (!$c['enabled'] || !filter_var($c['from'], FILTER_VALIDATE_EMAIL) || !$urlValida) return false;
    if ($c['provider'] === 'arquivo') return true;
    if ($c['provider'] === 'resend') return function_exists('curl_init') && trim((string) $c['api_key']) !== '';
    $placeholder = str_contains((string) $c['username'], 'SEU-EMAIL') || str_contains((string) $c['password'], 'SENHA-DE-APP');
    return $c['provider'] === 'smtp' && $c['host'] !== '' && !$placeholder && in_array($c['security'], ['tls','ssl'], true);
}

/** URL absoluta do link de redefinição. A base vem da configuração, nunca do cabeçalho Host. */
function linkRecuperacao(string $token): string
{
    return rtrim(configEmail()['app_url'], '/') . '/redefinir-senha.php?token=' . rawurlencode($token);
}

/** Corpo HTML do e-mail (tabelas + estilos inline, compatível com Gmail/Outlook). */
function emailRecuperacaoHtml(string $nome, string $link, string $tipo, int $minutos): string
{
    $e = fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $conta = $tipo === 'admin' ? 'administrador' : 'leitor';
    return '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Redefinir senha</title></head>'
    . '<body style="margin:0;padding:0;background:#e8e9e0;font-family:Segoe UI,Arial,Helvetica,sans-serif;color:#1b1d16">'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#e8e9e0;padding:32px 12px"><tr><td align="center">'
    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 10px 30px rgba(11,12,9,.08)">'
    . '<tr><td style="background:#0b0c09;padding:26px 32px;border-bottom:4px solid #d6b548">'
    . '<div style="font-size:22px;font-weight:800;letter-spacing:2px;color:#ffffff">PRINCES <span style="color:#d6b548">CUP</span></div>'
    . '<div style="font-size:11px;letter-spacing:3px;color:#9a9887;margin-top:4px">PORTAL OFICIAL DO CAMPEONATO</div></td></tr>'
    . '<tr><td style="padding:34px 32px 10px">'
    . '<h1 style="margin:0 0 14px;font-size:24px;line-height:1.25;color:#0b0c09">Redefinição de senha</h1>'
    . '<p style="margin:0 0 14px;font-size:15px;line-height:1.6">Olá, <strong>' . $e($nome) . '</strong>!</p>'
    . '<p style="margin:0 0 22px;font-size:15px;line-height:1.6">Recebemos um pedido para criar uma nova senha para a sua conta de <strong>' . $conta . '</strong> no Princes Cup. Clique no botão abaixo para continuar:</p>'
    . '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 24px"><tr><td style="border-radius:10px;background:#d6b548">'
    . '<a href="' . $e($link) . '" style="display:inline-block;padding:14px 28px;font-size:15px;font-weight:700;color:#0b0c09;text-decoration:none;border-radius:10px">Criar nova senha</a></td></tr></table>'
    . '<p style="margin:0 0 8px;font-size:13px;line-height:1.6;color:#4a4d42">O link vale por <strong>' . $minutos . ' minutos</strong> e só pode ser usado uma vez.</p>'
    . '<p style="margin:0 0 6px;font-size:13px;line-height:1.6;color:#4a4d42">Se o botão não funcionar, copie e cole este endereço no navegador:</p>'
    . '<p style="margin:0 0 24px;font-size:12px;line-height:1.5;word-break:break-all"><a href="' . $e($link) . '" style="color:#92752b">' . $e($link) . '</a></p>'
    . '<div style="padding:14px 16px;background:#f3f3ec;border:1px solid #d9dbd1;border-radius:10px;font-size:13px;line-height:1.6;color:#4a4d42">Não pediu a troca? Ignore este e-mail. Sua senha atual continua valendo.</div>'
    . '</td></tr><tr><td style="padding:24px 32px 30px;font-size:12px;color:#9a9887">Princes Cup News · Mensagem automática, não responda.</td></tr>'
    . '</table></td></tr></table></body></html>';
}

function emailRecuperacaoTexto(string $nome, string $link, string $tipo, int $minutos): string
{
    return "Olá, $nome!\n\nRecebemos um pedido para criar uma nova senha para a sua conta de "
        . ($tipo === 'admin' ? 'administrador' : 'leitor') . " no Princes Cup.\n\n"
        . "Abra o link abaixo para escolher a nova senha (válido por $minutos minutos, uso único):\n$link\n\n"
        . "Se você não pediu a troca, ignore este e-mail. Sua senha atual continua valendo.\n\nPrinces Cup News";
}

function enviarEmailRecuperacao(string $email, string $nome, string $link, string $tipo, int $minutos = 30): void
{
    $assunto = 'Redefina sua senha — Princes Cup News';
    enviarEmail($email, $nome, $assunto, emailRecuperacaoHtml($nome, $link, $tipo, $minutos), emailRecuperacaoTexto($nome, $link, $tipo, $minutos));
}

/** Envio genérico (HTML + texto alternativo). Lança exceção em caso de falha. */
function enviarEmail(string $para, string $nome, string $assunto, string $html, string $texto): void
{
    if (!emailConfigurado()) throw new RuntimeException('Envio de e-mail não configurado.');
    $c = configEmail();

    // Modo de teste: grava o e-mail em emails-teste/ em vez de enviar (pasta bloqueada no Apache).
    if ($c['provider'] === 'arquivo') {
        $pasta = __DIR__ . '/../emails-teste';
        if (!is_dir($pasta)) mkdir($pasta, 0775, true);
        $nomeArquivo = $pasta . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.html';
        file_put_contents($nomeArquivo, "<!-- Para: $para | Assunto: $assunto -->\n" . $html);
        return;
    }

    if ($c['provider'] === 'resend') {
        $nomeRemetente = trim(preg_replace('/[\r\n]+/', '', (string) $c['from_name']));
        $payload = json_encode([
            'from' => $nomeRemetente !== '' ? $nomeRemetente . ' <' . $c['from'] . '>' : $c['from'],
            'to' => [$para], 'subject' => $assunto, 'html' => $html, 'text' => $texto,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $curl = curl_init('https://api.resend.com/emails');
        curl_setopt_array($curl, [
            CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 12,
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . trim((string) $c['api_key']), 'Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_POSTFIELDS => $payload,
        ]);
        $resposta = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);
        if ($resposta === false || $status < 200 || $status >= 300) throw new RuntimeException('Falha ao enviar e-mail pelo Resend.');
        return;
    }

    // PHPMailer via SMTP (Gmail, Outlook, provedor da hospedagem...)
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $c['host'];
    $mail->Port = (int) $c['port'];
    $mail->SMTPAuth = $c['username'] !== '';
    $mail->Username = $c['username'];
    $mail->Password = $c['password'];
    $mail->SMTPSecure = $c['security'] === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Timeout = 10;
    $mail->SMTPDebug = 0;
    if (!empty($c['ca_file'])) $mail->SMTPOptions = ['ssl' => ['cafile' => $c['ca_file'], 'verify_peer' => true, 'verify_peer_name' => true]];
    $mail->CharSet = PHPMailer::CHARSET_UTF8;
    $mail->setFrom($c['from'], $c['from_name']);
    $mail->addAddress($para, $nome);
    $mail->isHTML(true);
    $mail->Subject = $assunto;
    $mail->Body = $html;
    $mail->AltBody = $texto;
    $mail->send();
}

/** Grava a configuração enviada pela tela admin/email.php (só chaves conhecidas). */
function salvarConfigEmail(array $nova): void
{
    $atual = configEmail();
    $permitidas = ['enabled','provider','api_key','app_url','host','port','security','username','password','from','from_name','ca_file'];
    $final = [];
    foreach ($permitidas as $k) $final[$k] = array_key_exists($k, $nova) ? $nova[$k] : ($atual[$k] ?? '');
    $final['enabled'] = (bool) $final['enabled'];
    $final['port'] = (int) $final['port'];
    $conteudo = "<?php\n/**\n * Configuração do envio de e-mail (PHPMailer).\n * Gerado pela tela Painel > Configurar e-mail em " . date('d/m/Y H:i') . ".\n * NUNCA compartilhe este arquivo: ele contém a senha de app do e-mail.\n */\nreturn " . var_export($final, true) . ";\n";
    $arquivo = __DIR__ . '/email-config.local.php';
    if (@file_put_contents($arquivo . '.tmp', $conteudo, LOCK_EX) === false || !@rename($arquivo . '.tmp', $arquivo)) {
        throw new RuntimeException('Não foi possível gravar includes/email-config.local.php. Verifique a permissão da pasta includes.');
    }
    if (function_exists('opcache_invalidate')) opcache_invalidate($arquivo, true);
}

/** Traduz erros comuns do PHPMailer/SMTP para orientações simples (exibidas só ao administrador). */
function explicarErroEmail(Throwable $e): string
{
    $m = $e->getMessage();
    if (stripos($m, 'authenticate') !== false || stripos($m, 'Username and Password not accepted') !== false)
        return 'O servidor recusou o login. No Gmail, use a SENHA DE APP de 16 letras (não a senha normal) e confirme que a verificação em duas etapas está ativa.';
    if (stripos($m, 'certificate') !== false || stripos($m, 'SSL') !== false)
        return 'Falha no certificado de segurança (TLS). No XAMPP, confira se o php.ini aponta openssl.cafile para um arquivo cacert.pem válido.';
    if (stripos($m, 'connect') !== false)
        return 'Não foi possível conectar ao servidor de e-mail. Verifique a internet, o servidor/porta e se a linha extension=openssl está ativa no php.ini do XAMPP.';
    if (stripos($m, 'não configurado') !== false)
        return 'Preencha e salve os dados antes de testar.';
    return 'Falha no envio: ' . $m;
}
