<?php
$pageTitulo = "Meu perfil";
$pageClasse = "profile-page";
require_once __DIR__ . "/includes/config.php";
require_once "includes/db.php";
require_once "includes/functions.php";
require_once "includes/auth.php";
requireLogin();

$pdo = getDB();
$stmt = $pdo->prepare(
    "SELECT id,nome,email,senha,avatar FROM usuarios WHERE id=? AND ativo=1 LIMIT 1",
);
$stmt->execute([$_SESSION["usuario_id"]]);
$usuario = $stmt->fetch();

if (!$usuario) {
    unset($_SESSION["usuario_id"], $_SESSION["usuario_nome"]);
    redirecionar("login.php?acesso=restrito");
}

$erro = "";
$avatarNovo = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    exigirCsrf();
    $nome = trim($_POST["nome"] ?? "");
    $senhaNova = is_string($_POST["senha_nova"] ?? null) ? $_POST["senha_nova"] : "";
    $senhaConfirmacao = is_string($_POST["senha_confirmacao"] ?? null) ? $_POST["senha_confirmacao"] : "";
    $alterarSenha =
        $senhaNova !== "" || $senhaConfirmacao !== "";
    $email = trim(is_string($_POST["email"] ?? null) ? $_POST["email"] : $usuario["email"]);
    $senhaAtual = is_string($_POST["senha_atual"] ?? null) ? $_POST["senha_atual"] : "";
    $alterarEmail = mb_strtolower($email) !== mb_strtolower($usuario["email"]);

    if (mb_strlen($nome) < 3 || mb_strlen($nome) > 100) {
        $erro = "O nome deve ter entre 3 e 100 caracteres.";
    } elseif ($alterarEmail && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150)) {
        $erro = "Informe um e-mail válido.";
    } elseif ($alterarEmail && !password_verify($senhaAtual, $usuario["senha"])) {
        $erro = "Para trocar o e-mail, digite sua senha atual corretamente.";
    } elseif ($alterarEmail && emailJaUsado($pdo, $email, (int) $usuario["id"])) {
        $erro = "Este e-mail já está em uso por outra conta.";
    } elseif ($alterarSenha && mb_strlen($senhaNova) < 8) {
        $erro = "A nova senha deve ter pelo menos 8 caracteres.";
    } elseif ($alterarSenha && strlen($senhaNova) > 72) {
        $erro = "A nova senha é muito longa. Escolha uma senha menor.";
    } elseif ($alterarSenha && $senhaNova !== $senhaConfirmacao) {
        $erro = "A confirmação da nova senha não coincide.";
    } else {
        $arquivo = $_FILES["avatar"] ?? null;
        if ($arquivo && $arquivo["error"] !== UPLOAD_ERR_NO_FILE) {
            try {
                $avatarNovo = uploadImagem(
                    $arquivo,
                    __DIR__ . "/img/usuarios/",
                    2048,
                );
            } catch (Throwable $e) {
                $erro = $e->getMessage();
            }
        }

        if (!$erro) {
            $campos = ["nome=?"];
            $valores = [$nome];
            if ($avatarNovo !== null) {
                $campos[] = "avatar=?";
                $valores[] = $avatarNovo;
            }
            if ($alterarEmail) {
                $campos[] = "email=?";
                $valores[] = $email;
            }
            if ($alterarSenha) {
                $campos[] = "senha=?";
                $valores[] = password_hash($senhaNova, PASSWORD_BCRYPT, [
                    "cost" => 12,
                ]);
            }
            $valores[] = $usuario["id"];

            try {
                $update = $pdo->prepare(
                    "UPDATE usuarios SET " .
                        implode(",", $campos) .
                        " WHERE id=? AND ativo=1",
                );
                $update->execute($valores);
                $_SESSION["usuario_nome"] = $nome;
                $autenticacaoAtual = $pdo->prepare('SELECT senha FROM usuarios WHERE id=?');
                $autenticacaoAtual->execute([$_SESSION['usuario_id']]);
                $_SESSION['usuario_auth'] = hash('sha256', $autenticacaoAtual->fetchColumn());

                if (
                    $avatarNovo !== null &&
                    $usuario["avatar"] &&
                    basename($usuario["avatar"]) === $usuario["avatar"] &&
                    str_starts_with($usuario["avatar"], "img_")
                ) {
                    $avatarAntigo =
                        __DIR__ . "/img/usuarios/" . $usuario["avatar"];
                    if (is_file($avatarAntigo)) {
                        unlink($avatarAntigo);
                    }
                }

                redirecionar("perfil.php", $alterarEmail
                    ? "Perfil atualizado. No próximo acesso, entre com o novo e-mail."
                    : "Perfil atualizado com sucesso.");
            } catch (Throwable $e) {
                if ($avatarNovo !== null) {
                    $caminhoNovo = __DIR__ . "/img/usuarios/" . $avatarNovo;
                    if (is_file($caminhoNovo)) {
                        unlink($caminhoNovo);
                    }
                }
                error_log("Erro ao atualizar perfil: " . $e->getMessage());
                $erro = $e instanceof PDOException && $e->getCode() === "23000"
                    ? "Este e-mail já está em uso por outra conta."
                    : "Não foi possível salvar as alterações. Tente novamente.";
            }
        }
    }
}

$stmt = $pdo->prepare(
    "SELECT id,nome,email,senha,avatar FROM usuarios WHERE id=? AND ativo=1 LIMIT 1",
);
$stmt->execute([$_SESSION["usuario_id"]]);
$usuario = $stmt->fetch();
$avatarValido =
    $usuario["avatar"] &&
    basename($usuario["avatar"]) === $usuario["avatar"] &&
    is_file(__DIR__ . "/img/usuarios/" . $usuario["avatar"]);
require_once "includes/header.php";
?>
<section class="page-hero page-hero-pro">
    <div class="container">
        <div class="breadcrumb-pc"><a href="index.php">Início</a><span class="sep">/</span><span>Meu perfil</span></div>
        <span class="page-kicker">Conta</span>
        <h1>Meu perfil</h1>
        <p>Altere seu nome, foto e senha. Mais abaixo, escolha ou troque seu time favorito.</p>
    </div>
</section>

<div class="container section-spacing page-shell-pro profile-page-shell">

    <?php if (
        $erro
    ): ?><div class="alert alert-danger profile-alert"><i class="bi bi-exclamation-circle"></i> <?= h(
    $erro,
) ?></div><?php endif; ?>

    <form method="post" action="perfil.php" enctype="multipart/form-data" class="profile-form">
        <?= inputCsrf() ?>
        <section class="profile-panel profile-identity-panel">
            <div class="profile-panel-heading" id="dados-perfil"><span class="eyebrow">Dados da conta</span><h2>Informações pessoais</h2></div>
            <div class="profile-identity-layout">
                <div class="profile-avatar-column">
                    <div class="profile-avatar-preview">
                        <?php if ($avatarValido): ?>
                            <img src="<?= url(
                                "img/usuarios/" .
                                    rawurlencode($usuario["avatar"]),
                            ) ?>" alt="Foto de perfil de <?= h(
    $usuario["nome"],
) ?>">
                        <?php else: ?>
                            <span><?= h(
                                mb_strtoupper(
                                    mb_substr($usuario["nome"], 0, 1),
                                ),
                            ) ?></span>
                        <?php endif; ?>
                    </div>
                    <label class="profile-upload-button" for="avatar"><i class="bi bi-camera"></i> Alterar foto</label>
                    <input class="profile-file-input" type="file" name="avatar" id="avatar" accept="image/jpeg,image/png,image/webp,image/gif">
                    <small class="profile-help">JPG, PNG, WEBP ou GIF. Máximo 2 MB.</small>
                </div>
                <div class="profile-fields">
                    <div class="mb-3">
                        <label for="nome" class="form-label">Nome</label>
                        <input type="text" class="form-control" id="nome" name="nome" value="<?= h(
                            $_POST["nome"] ?? $usuario["nome"],
                        ) ?>" minlength="3" maxlength="100" autocomplete="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">E-mail</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?= h(
                            $_POST["email"] ?? $usuario["email"],
                        ) ?>" data-original="<?= h($usuario["email"]) ?>" maxlength="150" autocomplete="email" required>
                        <small class="profile-help">É com este e-mail que você entra no site.</small>
                    </div>
                    <div class="mb-3" id="campo-senha-atual" <?= isset($_POST["email"]) && mb_strtolower(trim($_POST["email"])) !== mb_strtolower($usuario["email"]) ? "" : "hidden" ?>>
                        <label for="senha_atual" class="form-label">Senha atual</label>
                        <input type="password" class="form-control" id="senha_atual" name="senha_atual" autocomplete="current-password">
                        <small class="profile-help">Pedimos a senha para confirmar que é você trocando o e-mail.</small>
                    </div>
                </div>
            </div>
        </section>

        <section class="profile-panel profile-password-panel" id="alterar-senha">
            <div class="profile-panel-heading"><span class="eyebrow">Segurança</span><h2>Alterar senha</h2><p>Digite a nova senha e repita para confirmar. Deixe os dois campos em branco para manter sua senha.</p></div>
            <div class="profile-password-grid">
                <div><label for="senha_nova" class="form-label">Nova senha</label><input type="password" class="form-control" id="senha_nova" name="senha_nova" minlength="8" autocomplete="new-password"><small class="profile-help">Pelo menos 8 caracteres.</small></div>
                <div><label for="senha_confirmacao" class="form-label">Confirmar nova senha</label><input type="password" class="form-control" id="senha_confirmacao" name="senha_confirmacao" minlength="8" autocomplete="new-password"></div>
            </div>
        </section>

        <div class="profile-form-actions"><a href="<?= url(
            "index.php",
        ) ?>" class="profile-cancel-link">Cancelar</a><button type="submit" class="btn profile-save-button"><i class="bi bi-check2"></i> Salvar alterações</button></div>
    </form>
    <?php include "includes/favorito-perfil.php"; ?>
</div>
<script<?= nonce() ?>>
(() => {
    const email = document.getElementById('email');
    const campo = document.getElementById('campo-senha-atual');
    const senha = document.getElementById('senha_atual');
    if (!email || !campo) return;
    const conferir = () => {
        const mudou = email.value.trim().toLowerCase() !== email.dataset.original.toLowerCase();
        campo.hidden = !mudou;
        senha.required = mudou;
        if (!mudou) senha.value = '';
    };
    email.addEventListener('input', conferir);
    conferir();
})();
document.getElementById('avatar')?.addEventListener('change', function () {
    const file = this.files?.[0];
    if (!file) return;
    const preview = document.querySelector('.profile-avatar-preview');
    const image = document.createElement('img');
    image.src = URL.createObjectURL(file);
    image.alt = 'Prévia da foto de perfil';
    preview.replaceChildren(image);
});
</script>
<?php require_once "includes/footer.php"; ?>
