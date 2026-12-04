<?php
/** Configuração compartilhada. Variáveis de ambiente prevalecem sobre os padrões locais. */
date_default_timezone_set("America/Sao_Paulo");
define("APP_SEASON", getenv("APP_SEASON") ?: "2026");
define("APP_CITY", getenv("APP_CITY") ?: "Criciúma, Santa Catarina");
// Parâmetros da URL são sempre texto: "?q[]=1" virava erro 500 nas páginas.
foreach ($_GET as $chaveGet => $valorGet) {
    if (!is_string($valorGet)) {
        $_GET[$chaveGet] = "";
    }
}
unset($chaveGet, $valorGet);
/** Código aleatório por requisição que autoriza os <script<?= nonce() ?>> embutidos nas páginas (ver nonce() em functions.php). */
define("PCN_NONCE", base64_encode(random_bytes(16)));
// Cabeçalhos de segurança (valem mesmo sem mod_headers no Apache).
if (PHP_SAPI !== "cli" && !headers_sent()) {
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: SAMEORIGIN");
    header("Referrer-Policy: strict-origin-when-cross-origin");
    header("Permissions-Policy: camera=(), microphone=(), geolocation=()");
    // Política de conteúdo: só carrega arquivos do próprio site; script embutido precisa do código da requisição.
    header(
        "Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-" . PCN_NONCE . "'; style-src 'self' 'unsafe-inline'; " .
        "img-src 'self' data: blob:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'"
    );
}
if (PHP_SAPI !== "cli" && session_status() === PHP_SESSION_NONE) {
    ini_set("session.use_strict_mode", "1");
    session_set_cookie_params([
        "httponly" => true,
        "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
        "samesite" => "Lax",
    ]);
    session_start();
}
