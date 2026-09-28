<?php
require_once __DIR__ . '/../vendor/phpmailer/src/Exception.php';
require_once __DIR__ . '/../vendor/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../vendor/phpmailer/src/SMTP.php';
function configEmail(): array
{
    $config = ['enabled'=>false,'app_url'=>'','host'=>'','port'=>587,'security'=>'tls','username'=>'','password'=>'','from'=>'','from_name'=>'Princes Cup News'];
    $arquivo = __DIR__ . '/email-config.local.php';
    if (is_file($arquivo)) $config = array_replace($config, require $arquivo);
    foreach (['enabled','app_url','host','port','security','username','password','from','from_name'] as $chave) {
        $valor = getenv('PCN_MAIL_' . strtoupper($chave));
        if ($valor !== false) $config[$chave] = $valor;
    }
    $config['enabled'] = filter_var($config['enabled'], FILTER_VALIDATE_BOOLEAN);
    return $config;
}
function emailConfigurado(): bool
{
    $c = configEmail(); $url = parse_url($c['app_url']);
    return $c['enabled'] && $c['host'] !== '' && filter_var($c['from'], FILTER_VALIDATE_EMAIL) &&
        in_array($c['security'], ['tls','ssl'], true) && $url && isset($url['host']) &&
        !isset($url['user']) && !isset($url['query']) && !isset($url['fragment']) &&
        (($url['scheme'] ?? '') === 'https' || (($url['scheme'] ?? '') === 'http' && in_array($url['host'], ['localhost','127.0.0.1','[::1]'], true)));
}
function enviarEmailRecuperacao(string $email, string $nome, string $token, string $tipo): void
{
    if (!emailConfigurado()) throw new RuntimeException('Envio de e-mail não configurado.');
    $c = configEmail();
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP(); $mail->Host = $c['host']; $mail->Port = (int) $c['port'];
    $mail->SMTPAuth = $c['username'] !== ''; $mail->Username = $c['username']; $mail->Password = $c['password'];
    $mail->SMTPSecure = $c['security']; $mail->Timeout = 8; $mail->getSMTPInstance()->Timelimit = 12; $mail->SMTPDebug = 0;
    // CA privada opcional para ambiente de testes/empresa; a validação TLS permanece ativa.
    if (!empty($c['ca_file'])) $mail->SMTPOptions = ['ssl'=>['cafile'=>$c['ca_file'],'verify_peer'=>true,'verify_peer_name'=>true]];
    $mail->CharSet = 'UTF-8'; $mail->setFrom($c['from'], $c['from_name']); $mail->addAddress($email, $nome);
    $link = rtrim($c['app_url'], '/') . '/redefinir-senha.php?token=' . rawurlencode($token);
    $mail->Subject = 'Redefina sua senha — Princes Cup News';
    $mail->Body = "Olá, $nome!\n\nRecebemos um pedido para redefinir a senha da sua conta de " . ($tipo === 'admin' ? 'administrador' : 'leitor') . ".\n\nAbra este link em até 30 minutos:\n$link\n\nEle só pode ser usado uma vez. Se você não solicitou a troca, ignore esta mensagem. Sua senha continua a mesma.\n\nPrinces Cup News";
    $mail->send();
}
