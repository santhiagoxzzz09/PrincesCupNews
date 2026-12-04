<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/comunidade.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Utilize o formulário da página.');
}
$retorno = retornoSeguro($_POST['retorno'] ?? null);
requireLogin($retorno);
exigirCsrf();
$pdo = getDB();
if (!comunidadeDisponivel($pdo)) {
    http_response_code(503);
    exit('Os recursos de participação estão temporariamente indisponíveis. Tente novamente mais tarde.');
}
try {
    switch ($_POST['acao'] ?? '') {
        case 'favorito':
            salvarFavorito($pdo, (int) $_SESSION['usuario_id'], (int) ($_POST['time_id'] ?? -1));
            redirecionar($retorno, 'Sua preferência de equipe foi atualizada.');
            break;
        case 'comentar':
            $noticiaId = (int) ($_POST['noticia_id'] ?? 0);
            $conteudo = is_string($_POST['conteudo'] ?? null) ? $_POST['conteudo'] : '';
            // Um único rascunho, limitado em tamanho, preserva o texto após erros.
            $_SESSION['rascunho_comentario'] = ['noticia_id' => $noticiaId, 'conteudo' => mb_substr($conteudo, 0, 1000)];
            require_once __DIR__ . '/includes/limite-login.php';
            if (!dentroDoLimite($pdo, 'comentario:' . (int) $_SESSION['usuario_id'], 10)) {
                throw new InvalidArgumentException('Você enviou muitos comentários em pouco tempo. Aguarde alguns minutos e tente de novo.');
            }
            $censurado = enviarComentario($pdo, (int) $_SESSION['usuario_id'], $noticiaId, $conteudo);
            unset($_SESSION['rascunho_comentario']);
            redirecionar(
                $retorno,
                $censurado
                    ? 'Comentário publicado. Os termos ofensivos foram substituídos por asteriscos.'
                    : 'Comentário publicado com sucesso.',
            );
            break;
        case 'excluir_comentario':
            $st = $pdo->prepare('DELETE FROM comentarios WHERE id=? AND usuario_id=?');
            $st->execute([(int) ($_POST['comentario_id'] ?? 0), (int) $_SESSION['usuario_id']]);
            if (!$st->rowCount()) throw new InvalidArgumentException('Comentário não encontrado na sua conta.');
            redirecionar($retorno, 'Seu comentário foi excluído.');
            break;
        default:
            http_response_code(400);
            exit('Ação inválida.');
    }
} catch (InvalidArgumentException $e) {
    redirecionar($retorno, $e->getMessage(), 'danger');
} catch (Throwable $e) {
    error_log($e->getMessage());
    redirecionar($retorno, 'Não foi possível publicar o comentário. Tente novamente mais tarde.', 'danger');
}
