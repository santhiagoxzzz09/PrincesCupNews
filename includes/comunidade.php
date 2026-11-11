<?php
require_once __DIR__ . '/auth.php';

function comunidadeDisponivel(PDO $pdo): bool
{
    static $disponivel;
    if ($disponivel === null) {
        $disponivel = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('comentarios','favoritos')")->fetchColumn() === 2;
    }
    return $disponivel;
}

function timeFavorito(PDO $pdo, int $usuarioId): ?array
{
    $st = $pdo->prepare('SELECT t.*, c.posicao, c.pontos FROM favoritos f JOIN times t ON t.id=f.time_id LEFT JOIN classificacao c ON c.time_id=t.id WHERE f.usuario_id=? AND t.ativo=1');
    $st->execute([$usuarioId]);
    return $st->fetch() ?: null;
}

function salvarFavorito(PDO $pdo, int $usuarioId, int $timeId): void
{
    if ($timeId === 0) {
        $pdo->prepare('DELETE FROM favoritos WHERE usuario_id=?')->execute([$usuarioId]);
        return;
    }
    $st = $pdo->prepare('SELECT id FROM times WHERE id=? AND ativo=1');
    $st->execute([$timeId]);
    if (!$st->fetchColumn()) throw new InvalidArgumentException('Escolha uma equipe disponível.');
    $pdo->prepare('INSERT INTO favoritos (usuario_id,time_id) VALUES (?,?) ON DUPLICATE KEY UPDATE time_id=VALUES(time_id)')->execute([$usuarioId, $timeId]);
}

function enviarComentario(PDO $pdo, int $usuarioId, int $noticiaId, string $conteudo): bool
{
    $conteudo = trim($conteudo);
    if (mb_strlen($conteudo) < 3 || mb_strlen($conteudo) > 1000) throw new InvalidArgumentException('Escreva um comentário de 3 a 1.000 caracteres.');
    $moderacao = censurarComentario($conteudo);
    $conteudo = $moderacao['conteudo'];
    if (mb_strlen($conteudo) < 3) throw new InvalidArgumentException('O comentário precisa ter pelo menos 3 caracteres após a censura.');
    $st = $pdo->prepare('SELECT id FROM noticias WHERE id=? AND publicada=1');
    $st->execute([$noticiaId]);
    if (!$st->fetchColumn()) throw new InvalidArgumentException('Esta notícia não está disponível para comentários.');
    $st = $pdo->prepare('SELECT COUNT(*) FROM comentarios WHERE usuario_id=? AND criado_em > DATE_SUB(NOW(), INTERVAL 30 SECOND)');
    $st->execute([$usuarioId]);
    if ($st->fetchColumn()) throw new InvalidArgumentException('Aguarde 30 segundos antes de enviar outro comentário.');
    $pdo->prepare("INSERT INTO comentarios (noticia_id,usuario_id,conteudo,status) VALUES (?,?,?,'aprovado')")->execute([$noticiaId, $usuarioId, $conteudo]);
    return $moderacao['censurado'];
}

function censurarComentario(string $conteudo): array
{
    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (!is_file($autoload)) {
        throw new RuntimeException('Dependências ausentes. Execute composer install para habilitar a moderação automática.');
    }
    require_once $autoload;
    if (!class_exists(\Snipe\BanBuilder\CensorWords::class)) {
        throw new RuntimeException('Snipe/BanBuilder não está instalado. Execute composer install.');
    }

    $filtro = new \Snipe\BanBuilder\CensorWords();
    $filtro->badwords = [];
    $filtro->addFromArray([
        'babaca',
        'babaça',
        'boceta',
        'bocetas',
        'bosta',
        'bostas',
        'buceta',
        'bucetas',
        'cacete',
        'cacetes',
        'caralho',
        'caralhos',
        'cuzão',
        'cuzao',
        'desgraçado',
        'desgracado',
        'desgraçada',
        'desgracada',
        'fdp',
        'foda',
        'foder',
        'fodeu',
        'fodido',
        'fodida',
        'imbecil',
        'idiota',
        'merda',
        'merdas',
        'otário',
        'otario',
        'porra',
        'porras',
        'pqp',
        'puta',
        'putas',
        'puto',
        'putos',
    ]);
    $resultado = $filtro->censorString($conteudo, true);
    return [
        'conteudo' => $resultado['clean'],
        'censurado' => $resultado['matched'] !== [],
    ];
}
