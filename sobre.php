<?php $pageTitulo = "Sobre";
$pageDescricao = "Sobre o Princes Cup News: o portal que reúne notícias, jogos, classificação e estatísticas do campeonato.";
$pageClasse = "about-page";
require_once "includes/db.php";
require_once "includes/functions.php";
require_once "includes/auth.php";
require "includes/header.php";
?>
<section class="page-hero page-hero-pro"><div class="container"><div class="breadcrumb-pc"><a href="index.php">Início</a><span class="sep">/</span><span>Sobre</span></div><span class="page-kicker">O projeto</span><h1>Mais que um campeonato</h1><p>Informação, organização e paixão pelo futebol em uma única plataforma.</p></div></section>
<section class="section-spacing page-shell-pro about-page-shell"><div class="container"><div class="row g-4"><div class="col-lg-7"><div class="card about-panel h-100"><div class="card-body"><h2 class="fw-900">Princes Cup News</h2><p class="lead">Portal digital desenvolvido para centralizar tudo o que acontece na Princes Cup.</p><p>A plataforma facilita o acesso de atletas, torcedores e organizadores a notícias, partidas, classificação e desempenho individual. O painel administrativo permite manter todo o campeonato atualizado sem editar código.</p><h3 class="h5 fw-800 mt-4">Objetivo geral</h3><p>Desenvolver um sistema web responsivo e confiável para gerenciamento e divulgação de uma competição esportiva, aplicando banco de dados, programação web, experiência do usuário e segurança da informação.</p></div></div></div><div class="col-lg-5"><div class="card about-panel h-100"><div class="card-body"><h2 class="h4 fw-900">Tecnologias</h2><div class="tech-list"><span>HTML5</span><span>CSS3</span><span>JavaScript</span><span>PHP 8+</span><span>MySQL</span><span>Bootstrap 5</span></div><hr><h3 class="h5 fw-800">Recursos</h3><ul class="feature-list"><li>Portal responsivo</li><li>Classificação automática</li><li>Estatísticas por atleta</li><li>Gestão de jogos e equipes</li><li>Publicação de notícias</li><li>Autenticação administrativa</li></ul></div></div></div></div></div></section>
<?php require "includes/footer.php"; ?>
