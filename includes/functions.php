<?php
require_once __DIR__ . "/config.php";
require_once __DIR__ . "/competition.php";
function appBase(): string
{
    $script = str_replace("\\", "/", $_SERVER["SCRIPT_NAME"] ?? "");
    $dir = rtrim(dirname($script), "/.");
    if (str_ends_with($dir, "/admin")) {
        $dir = substr($dir, 0, -6);
    }
    return $dir === "/" ? "" : $dir;
}
function url(string $path = ""): string
{
    return appBase() . "/" . ltrim($path, "/");
}
function h(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}
function gerarSlug(string $texto): string
{
    $texto = mb_strtolower($texto, "UTF-8");
    $mapa = [
        "á" => "a",
        "à" => "a",
        "â" => "a",
        "ã" => "a",
        "é" => "e",
        "è" => "e",
        "ê" => "e",
        "í" => "i",
        "ó" => "o",
        "ô" => "o",
        "õ" => "o",
        "ú" => "u",
        "û" => "u",
        "ç" => "c",
        "ñ" => "n",
    ];
    $texto = strtr($texto, $mapa);
    $texto = preg_replace("/[^a-z0-9\s-]/", "", $texto);
    return preg_replace("/[\s-]+/", "-", trim($texto));
}
function dataFormatada(string $data, bool $comHora = false): string
{
    $ts = strtotime($data);
    return $comHora ? date("d/m/Y H:i", $ts) : date("d/m/Y", $ts);
}
function dataRelativa(string $data): string
{
    $diff = time() - strtotime($data);
    if ($diff < 60) {
        return "Agora mesmo";
    }
    if ($diff < 3600) {
        return intdiv($diff, 60) . " min atrás";
    }
    if ($diff < 86400) {
        return intdiv($diff, 3600) . "h atrás";
    }
    if ($diff < 604800) {
        return intdiv($diff, 86400) . " dias atrás";
    }
    return dataFormatada($data);
}
function uploadImagem(array $file, string $destino, int $maxKB = 2048): string
{
    $permitidos = ["image/jpeg", "image/png", "image/webp", "image/gif"];
    $ext_map = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp",
        "image/gif" => "gif",
    ];
    if ($file["error"] !== UPLOAD_ERR_OK) {
        throw new Exception("Erro no upload.");
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file["tmp_name"]);
    if (!in_array($mime, $permitidos, true)) {
        throw new Exception("Formato inválido. Use JPG, PNG, GIF ou WEBP.");
    }
    if ($file["size"] > $maxKB * 1024) {
        throw new Exception("Imagem muito grande. Máximo: {$maxKB}KB.");
    }
    if (!is_dir($destino) || !is_writable($destino)) {
        throw new Exception("Pasta de imagens sem permissão de escrita.");
    }
    $ext = $ext_map[$mime];
    $nome = uniqid("img_", true) . "." . $ext;
    if (!move_uploaded_file($file["tmp_name"], $destino . $nome)) {
        throw new Exception("Falha ao salvar a imagem.");
    }
    return $nome;
}
function truncar(string $texto, int $chars = 120): string
{
    $texto = strip_tags($texto);
    return mb_strlen($texto) <= $chars
        ? $texto
        : mb_substr($texto, 0, $chars) . "…";
}
function labelCategoria(string $cat): string
{
    $cats = [
        "geral" => ["Geral", "secondary"],
        "resultado" => ["Resultado", "success"],
        "entrevista" => ["Entrevista", "primary"],
        "transferencia" => ["Transferência", "warning"],
        "curiosidade" => ["Curiosidade", "info"],
    ];
    $c = $cats[$cat] ?? ["Geral", "secondary"];
    $catCss = array_key_exists($cat, $cats) ? $cat : "geral";
    return "<span class=\"badge bg-{$c[1]} news-category-badge news-category-badge--{$catCss}\">{$c[0]}</span>";
}
function redirecionar(
    string $url,
    string $msg = "",
    string $tipo = "success",
): void {
    if ($msg) {
        $_SESSION["flash_msg"] = $msg;
        $_SESSION["flash_tipo"] = $tipo;
    }
    header("Location: $url");
    exit();
}
function flashMsg(): string
{
    if (!empty($_SESSION["flash_msg"])) {
        $msg = h($_SESSION["flash_msg"]);
        $tipo = h($_SESSION["flash_tipo"] ?? "success");
        unset($_SESSION["flash_msg"], $_SESSION["flash_tipo"]);
        if ($tipo === "success") {
            return "";
        }
        return "<div class=\"alert alert-{$tipo} alert-dismissible fade show\" role=\"alert\">{$msg}<button type=\"button\" class=\"btn-close\" data-bs-dismiss=\"alert\"></button></div>";
    }
    return "";
}
function isAdmin(): bool
{
    return isset($_SESSION["admin_id"]) && !empty($_SESSION["admin_id"]);
}
function isLogado(): bool
{
    return isset($_SESSION["usuario_id"]) && !empty($_SESSION["usuario_id"]);
}
function escudoTime(?string $arquivo, string $sigla = "?"): string
{
    if ($arquivo && file_exists(__DIR__ . "/../img/escudos/" . $arquivo)) {
        return '<img src="' .
            url("img/escudos/" . rawurlencode($arquivo)) .
            '" alt="' .
            h($sigla) .
            '" class="escudo-sm" loading="lazy">';
    }
    $sigla = h($sigla);
    return "<span class=\"escudo-placeholder\" title=\"{$sigla}\">{$sigla}</span>";
}

function fotoJogador(?string $arquivo, string $nome): string
{
    $emJogadores =
        $arquivo && file_exists(__DIR__ . "/../img/jogadores/" . $arquivo);
    $emImg = $arquivo && file_exists(__DIR__ . "/../img/" . $arquivo);
    if ($emJogadores || $emImg) {
        return '<img src="' .
            url(
                ($emJogadores ? "img/jogadores/" : "img/") .
                    rawurlencode($arquivo),
            ) .
            '" alt="' .
            h($nome) .
            '" loading="lazy">';
    }
    return '<span class="player-avatar-fallback"><i class="bi bi-person-fill"></i></span>';
}

function recalcularClassificacao(PDO $pdo): void
{
    $propria = !$pdo->inTransaction();
    if ($propria) {
        $pdo->beginTransaction();
    }
    try {
        $pdo->exec(
            "INSERT IGNORE INTO classificacao (time_id,posicao) SELECT id,1 FROM times",
        );
        $pdo->exec(
            "UPDATE classificacao SET jogos=0,vitorias=0,empates=0,derrotas=0,gols_pro=0,gols_contra=0,saldo_gols=0,pontos=0,aproveitamento=0",
        );
        $jogos = $pdo
            ->query(
                "SELECT * FROM jogos WHERE status='finalizado' AND gols_casa IS NOT NULL AND gols_fora IS NOT NULL",
            )
            ->fetchAll();
        $up = $pdo->prepare(
            "UPDATE classificacao SET jogos=jogos+1,vitorias=vitorias+?,empates=empates+?,derrotas=derrotas+1*?,gols_pro=gols_pro+?,gols_contra=gols_contra+?,saldo_gols=saldo_gols+?,pontos=pontos+? WHERE time_id=?",
        );
        foreach ($jogos as $j) {
            $gc = (int) $j["gols_casa"];
            $gf = (int) $j["gols_fora"];
            $c =
                $gc > $gf
                    ? [1, 0, 0, 3]
                    : ($gc === $gf
                        ? [0, 1, 0, 1]
                        : [0, 0, 1, 0]);
            $f =
                $gf > $gc
                    ? [1, 0, 0, 3]
                    : ($gc === $gf
                        ? [0, 1, 0, 1]
                        : [0, 0, 1, 0]);
            $up->execute([
                $c[0],
                $c[1],
                $c[2],
                $gc,
                $gf,
                $gc - $gf,
                $c[3],
                $j["time_casa_id"],
            ]);
            $up->execute([
                $f[0],
                $f[1],
                $f[2],
                $gf,
                $gc,
                $gf - $gc,
                $f[3],
                $j["time_fora_id"],
            ]);
        }
        $pdo->exec(
            "UPDATE classificacao SET aproveitamento=IF(jogos>0,ROUND(pontos/(jogos*3)*100,2),0)",
        );
        $ordem = $pdo
            ->query(
                "SELECT time_id FROM classificacao ORDER BY pontos DESC,saldo_gols DESC,gols_pro DESC,time_id ASC",
            )
            ->fetchAll(PDO::FETCH_COLUMN);
        $pos = $pdo->prepare(
            "UPDATE classificacao SET posicao=? WHERE time_id=?",
        );
        foreach ($ordem as $i => $tid) {
            $pos->execute([$i + 1, $tid]);
        }
        if ($propria) {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($propria && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/** HTML editorial: somente formatação básica e links HTTP(S). */
function sanitizarNoticia(string $html): string
{
    $doc = new DOMDocument("1.0", "UTF-8");
    $anterior = libxml_use_internal_errors(true);
    $doc->loadHTML(
        '<?xml encoding="utf-8" ?><div>' . $html . "</div>",
        LIBXML_NONET,
    );
    libxml_clear_errors();
    libxml_use_internal_errors($anterior);
    $permitidos = [
        "p",
        "br",
        "strong",
        "b",
        "em",
        "i",
        "u",
        "h2",
        "h3",
        "ul",
        "ol",
        "li",
        "blockquote",
        "a",
    ];
    $limpar = function (DOMNode $pai) use (&$limpar, $doc, $permitidos) {
        foreach (iterator_to_array($pai->childNodes) as $no) {
            if ($no instanceof DOMElement) {
                $tag = strtolower($no->tagName);
                if (
                    in_array(
                        $tag,
                        [
                            "script",
                            "style",
                            "iframe",
                            "object",
                            "embed",
                            "svg",
                            "math",
                            "form",
                            "input",
                            "button",
                        ],
                        true,
                    )
                ) {
                    $pai->removeChild($no);
                    continue;
                }
                $limpar($no);
                if (!in_array($tag, $permitidos, true)) {
                    while ($no->firstChild) {
                        $pai->insertBefore($no->firstChild, $no);
                    }
                    $pai->removeChild($no);
                    continue;
                }
                $href = $tag === "a" ? trim($no->getAttribute("href")) : "";
                foreach (iterator_to_array($no->attributes) as $attr) {
                    $no->removeAttribute($attr->name);
                }
                if ($tag === "a" && preg_match("~^https?://~i", $href)) {
                    $no->setAttribute("href", $href);
                    $no->setAttribute("rel", "noopener noreferrer");
                }
            } elseif (!($no instanceof DOMText)) {
                $pai->removeChild($no);
            }
        }
    };
    $body = $doc->getElementsByTagName("body")->item(0);
    if (!$body) {
        return "";
    }
    $limpar($body);
    $saida = "";
    foreach ($body->childNodes as $no) {
        $saida .= $doc->saveHTML($no);
    }
    return $saida;
}

/** Folha de estilo do novo tema visual (carregada depois de pro.css em todas as páginas). */
function temaCss(): string
{
    $arquivo = __DIR__ . '/../css/tema.css';
    $versao = is_file($arquivo) ? filemtime($arquivo) : 1;
    $paginas = __DIR__ . '/../css/paginas.css';
    return '<link rel="stylesheet" href="' . h(url('css/tema.css?v=' . $versao)) . '">'
        . '<link rel="stylesheet" href="' . h(url('css/paginas.css?v=' . (is_file($paginas) ? filemtime($paginas) : 1))) . '">';
}

/** Confirmação visível depois de um redirecionamento (usada na súmula e na configuração de e-mail). */
function confirmar(string $url, string $mensagem): void
{
    $_SESSION['pcn_confirmacao'] = $mensagem;
    header('Location: ' . $url);
    exit();
}
function mostrarConfirmacao(): string
{
    $msg = $_SESSION['pcn_confirmacao'] ?? '';
    unset($_SESSION['pcn_confirmacao']);
    if (!is_string($msg) || $msg === '') return '';
    return '<div class="alert alert-success alert-dismissible fade show pc-confirmacao" role="status"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> ' . h($msg) . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button></div>';
}
