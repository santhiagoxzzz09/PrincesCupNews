<?php
function authInicio(string $titulo, string $descricao): void
{
    header('Cache-Control: no-store, private');
    header('Referrer-Policy: no-referrer');
    ?><!doctype html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="referrer" content="no-referrer"><title><?= h($titulo) ?> | Princes Cup News</title><link rel="stylesheet" href="<?= url('vendor/bootstrap/bootstrap.min.css') ?>"><link rel="stylesheet" href="<?= url('vendor/bootstrap-icons/bootstrap-icons.css') ?>"><link rel="stylesheet" href="<?= url('css/style.css') ?>"><link rel="stylesheet" href="<?= url('css/pro.css') ?>"></head><body class="auth-page login-page"><main class="auth-card login-card recovery-card"><div class="auth-logo"><a href="<?= url('index.php') ?>" class="login-brand"><img src="<?= url('img/escudos/logo.jpg') ?>" alt="" class="login-brand-mark"><span class="login-brand-copy"><strong>PRINCES CUP</strong><small>NEWS · SUA CONTA</small></span></a></div><span class="login-eyebrow">Acesso à conta</span><h1 class="auth-title"><?= h($titulo) ?></h1><p class="auth-sub"><?= h($descricao) ?></p><?php
}
function authFim(string $tipo = 'usuario'): void
{
    ?><p class="text-center mt-4 mb-0"><a href="<?= url($tipo === 'admin' ? 'login.php?tipo=admin' : 'login.php') ?>">Voltar ao login</a></p></main></body></html><?php
}
