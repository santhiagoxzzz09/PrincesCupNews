# Recuperação de senha por e-mail

O fluxo está implementado para leitores e administradores. O envio fica desativado até você informar uma conta SMTP válida. As credenciais dependem do seu provedor de e-mail e não acompanham o projeto.

## Configuração no XAMPP

1. Com o MySQL iniciado, execute `ATUALIZAR_PROJETO.bat`. Essa rotina adiciona as tabelas necessárias, preservando seus cadastros.
2. Copie `includes/email-config.exemplo.php` para `includes/email-config.local.php`.
3. Abra a cópia em um editor e preencha:

| Campo | O que informar |
| --- | --- |
| `enabled` | `true` depois de concluir a configuração |
| `app_url` | Endereço fixo do portal, sem barra final. Exemplo local: `http://localhost/PrincesCupNews` |
| `host` | Servidor SMTP fornecido pelo seu provedor |
| `port` | Porta SMTP, normalmente 587 para STARTTLS ou 465 para TLS implícito |
| `security` | `tls` para STARTTLS; `ssl` para TLS implícito, conforme o provedor |
| `username` | Usuário SMTP, frequentemente o e-mail completo |
| `password` | Credencial SMTP ou senha de aplicativo fornecida pelo provedor |
| `from` | E-mail remetente autorizado pelo provedor |
| `from_name` | Nome apresentado ao destinatário |

4. Confirme que a extensão OpenSSL está habilitada no PHP do XAMPP. Caso altere o `php.ini`, reinicie o Apache.
5. Abra o login, clique em **Esqueci minha senha**, escolha o tipo correto de conta e use o e-mail da sua própria conta de teste.
6. Confira a caixa de entrada e o spam. Abra o link e escolha uma nova senha. O link dura 30 minutos e só pode ser usado uma vez.

A opção `app_url` não é lida do cabeçalho enviado pelo visitante. No servidor público, use HTTPS e o domínio real. `localhost` só funciona no computador onde o portal está instalado; para testar o link em outro dispositivo, é necessário publicar o portal em um endereço HTTPS acessível.

## Credenciais e publicação

- Não compartilhe `email-config.local.php` nem inclua o arquivo em ZIPs para terceiros. Ele está no `.gitignore`, e o Apache bloqueia o acesso direto por `.htaccess`.
- Não desative a validação do certificado TLS. Em caso de erro de certificado, configure o arquivo de autoridades certificadoras no `php.ini` ou corrija o certificado do servidor SMTP.
- Em hospedagem, também é possível usar variáveis de ambiente: `PCN_MAIL_ENABLED`, `PCN_MAIL_APP_URL`, `PCN_MAIL_HOST`, `PCN_MAIL_PORT`, `PCN_MAIL_SECURITY`, `PCN_MAIL_USERNAME`, `PCN_MAIL_PASSWORD`, `PCN_MAIL_FROM` e `PCN_MAIL_FROM_NAME`. Elas prevalecem sobre o arquivo local.
- Use um remetente autorizado. Regras do provedor, autenticação do domínio e filtros de spam podem afetar a entrega.

## Se o e-mail não chegar

O formulário não informa se a conta existe. Confira o endereço e o tipo de conta, veja o spam e aguarde 15 minutos antes de repetir muitos pedidos. No servidor, confira o log de erros do PHP: falhas de envio produzem uma mensagem genérica, sem senha SMTP, destinatário ou token. Confira também host, porta, TLS e credencial do provedor.

Há um limite de três pedidos por e-mail/tipo e vinte por IP a cada quinze minutos. Um novo link enviado invalida os anteriores. Contas desativadas não recebem recuperação; a troca não reativa nem promove contas.

A recuperação administrativa local por `CONFIGURAR_ADMIN.bat` continua disponível no computador do XAMPP.

## Implementação e limites

- PHPMailer 7.1.1 está incluído em `vendor/phpmailer`, com licença LGPL. Não é preciso instalar Composer para usar o pacote.
- Tokens aleatórios de 32 bytes; somente o SHA-256 fica no banco. O token também é vinculado à senha atual, e a troca ocorre em transação.
- As sessões são vinculadas à senha atual: após a redefinição, uma sessão antiga perde acesso na próxima requisição. A instalação desta edição também pede novo login a quem estava com uma sessão da versão anterior.
- O token sai da URL após abrir o link e fica na sessão de redefinição. A página usa `no-store` e `no-referrer`. Configure o servidor público para evitar retenção de tokens em logs de acesso.
- A resposta é genérica; há um tempo mínimo para reduzir diferenças em respostas rápidas. O SMTP é síncrono: latências longas ainda podem criar diferenças de tempo. Para produção com maior tráfego, recomenda-se uma fila de envio, além de monitoramento e limites globais.
- O envio foi validado com um servidor SMTP local usando TLS e certificado verificado. A entrega por um provedor real depende da configuração acima e não foi testada com uma conta sua.

Referências técnicas: [PHPMailer](https://github.com/PHPMailer/PHPMailer/releases/tag/v7.1.1) e [OWASP — Forgot Password](https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html).
