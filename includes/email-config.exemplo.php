<?php
/** Copie para email-config.local.php. Nunca compartilhe o arquivo com suas credenciais. */
return [
    'enabled' => false, // Altere para true depois de preencher os dados abaixo.
    'app_url' => 'http://localhost/PrincesCupNews', // URL fixa, sem barra final. HTTPS no servidor público.
    'host' => 'smtp.seuprovedor.com',
    'port' => 587,
    'security' => 'tls', // tls para STARTTLS (normalmente 587); ssl para TLS implícito (normalmente 465).
    'username' => 'seu-email@dominio.com',
    'password' => '', // Use a credencial SMTP/senha de aplicativo fornecida pelo provedor.
    'from' => 'seu-email@dominio.com',
    'from_name' => 'Princes Cup News',
];
