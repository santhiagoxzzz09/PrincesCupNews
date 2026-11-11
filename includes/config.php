<?php
/** Configuração compartilhada. Variáveis de ambiente prevalecem sobre os padrões locais. */
date_default_timezone_set("America/Sao_Paulo");
define("APP_SEASON", getenv("APP_SEASON") ?: "2026");
define("APP_CITY", getenv("APP_CITY") ?: "Criciúma, Santa Catarina");
if (PHP_SAPI !== "cli" && session_status() === PHP_SESSION_NONE) {
    ini_set("session.use_strict_mode", "1");
    session_set_cookie_params([
        "httponly" => true,
        "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
        "samesite" => "Lax",
    ]);
    session_start();
}
