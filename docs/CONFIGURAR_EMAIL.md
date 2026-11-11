# Recuperação de senha por e-mail (PHPMailer)

A pessoa clica em **Esqueci minha senha**, digita o e-mail cadastrado e recebe um **link** para criar uma nova senha. Funciona para leitores e administradores (o sistema procura o e-mail nas duas tabelas).

## Como funciona

1. `esqueci-senha.php` recebe o e-mail. Se existir conta ativa com ele, o sistema gera um token aleatório de 64 caracteres e envia o link `redefinir-senha.php?token=...` com o **PHPMailer** (pasta `vendor/phpmailer`, versão 7.1.1).
2. No banco (`recuperacoes_senha`) fica só o **SHA-256** do token, nunca o token puro.
3. O link vale **30 minutos**, funciona **uma única vez** e deixa de valer se a senha da conta mudar. Pedir um link novo invalida os anteriores.
4. Ao abrir o link, o token sai da barra de endereço (fica só na sessão), e a pessoa escolhe a nova senha com medidor de força.
5. A mensagem na tela é sempre a mesma, exista ou não a conta, para que ninguém descubra quais e-mails estão cadastrados.

Limites: 3 pedidos por e-mail e 20 por IP a cada 15 minutos; 30 aberturas do link por IP a cada 15 minutos.

Não há tabela nova: usa `recuperacoes_senha` e `limites_recuperacao` (`banco/atualizar_recuperacao.sql`, aplicado pelo `ATUALIZAR_PROJETO.bat`).

## Configurar com Gmail (XAMPP)

1. Ative a **verificação em duas etapas** na sua Conta Google.
2. Abra https://myaccount.google.com/apppasswords e crie uma **senha de app** (16 letras).
3. Edite `includes/email-config.local.php`:
   - `username` e `from`: seu Gmail
   - `password`: a senha de app, sem espaços
   - `app_url`: `http://localhost/PrincesCupNews` (endereço usado dentro do link)
4. Garanta que a extensão **openssl** esteja ativa no `C:\xampp\php\php.ini` (`extension=openssl`) e reinicie o Apache.
5. Teste em **Esqueci minha senha**. Confira também o spam.

Enquanto os campos `SEU-EMAIL` e `SENHA-DE-APP` não forem trocados, a página avisa que o envio não está configurado.

## Testar sem enviar e-mail de verdade

Em `includes/email-config.local.php`, troque `'provider' => 'smtp'` por `'provider' => 'arquivo'`. Cada e-mail é salvo como `.html` na pasta `emails-teste/`. Abra o arquivo no navegador e clique em **Criar nova senha**. Útil para a apresentação do TCC sem depender da internet. A pasta é bloqueada para acesso pelo navegador via `.htaccess`.

## Outras opções

- **Outro SMTP** (Outlook, hospedagem): ajuste `host`, `port` e `security` (`tls` na 587, `ssl` na 465).
- **Resend (API)**: `provider` = `resend` e preencha `api_key`.
- **Hospedagem**: prefira variáveis de ambiente `PCN_MAIL_ENABLED`, `PCN_MAIL_PROVIDER`, `PCN_MAIL_APP_URL`, `PCN_MAIL_HOST`, `PCN_MAIL_PORT`, `PCN_MAIL_SECURITY`, `PCN_MAIL_USERNAME`, `PCN_MAIL_PASSWORD`, `PCN_MAIL_FROM`, `PCN_MAIL_FROM_NAME`. Elas prevalecem sobre o arquivo. Em servidor público, `app_url` precisa ser HTTPS.

## Segurança

- Nunca compartilhe `email-config.local.php` (está no `.gitignore` e bloqueado pelo `.htaccess`).
- Falhas de envio vão para o log de erros do PHP sem expor destinatário, token ou senha.
- A validação do certificado TLS permanece ativa.

## Testes

```
php tests/recuperacao.php
```

15 verificações: formato do token, hash no banco, expiração, uso único, conta inativa, senha curta/longa, invalidação dos outros links e vínculo com a senha anterior.

Referências: [PHPMailer](https://github.com/PHPMailer/PHPMailer) · [OWASP — Forgot Password](https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html)
