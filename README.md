# Princes Cup News — edição revisada

Portal de notícias e gestão de campeonato em PHP e MySQL/MariaDB. A identidade verde-escura e dourada foi preservada, com página inicial mais compacta e destaque para o próximo confronto.

## Novidades desta edição

- **Início personalizado:** leitor com time favorito vê equipe, posição, último resultado e próximo jogo. Quem ainda não escolheu recebe um convite.
- **Minha atividade:** histórico dos próprios comentários, contagens, filtros, paginação e exclusão pelo autor. Acesso pelo menu do avatar e pela página inicial.
- **Ficha da partida:** abra “Ver partida” na agenda, nos resultados, na equipe ou no bloco personalizado. Placar, local, rodada, gols, assistências e cartões são reunidos em uma página.
- **Recuperação de senha:** links únicos de 30 minutos para leitores e administradores. É necessário configurar seu provedor SMTP; veja `docs/CONFIGURAR_EMAIL.md`.
- **Revisão visual:** novos componentes em verde e dourado, estados sem conteúdo, links de partidas acessíveis no celular, foco de teclado, redução de animações e espaçamento consistente.

**Atualização:** copie os arquivos, execute `ATUALIZAR_PROJETO.bat` com o MySQL iniciado e faça login novamente. A rotina aplica as atualizações de comunidade e recuperação sem apagar cadastros. Alternativa pelo phpMyAdmin: selecione o banco existente e importe `banco/atualizar_comunidade.sql` e `banco/atualizar_recuperacao.sql`. Não importe `banco/princes_cup.sql` sobre o banco existente.

## Participação dos leitores: comentários e time favorito

Visitantes continuam lendo notícias, resultados e estatísticas. Contas de leitor permitem enviar comentários, acompanhar a moderação dos próprios envios, excluir seus comentários e escolher um time favorito. O perfil reúne posição, pontuação e próximo jogo agendado da equipe. O favorito é salvo no banco e permanece após sair e entrar novamente.

Comentários novos ficam **pendentes**. No painel, abra **Comentários** para aprovar, não aprovar ou devolver à fila. Superadministradores, editores e moderadores podem fazer essa gestão. Apenas comentários aprovados de contas ativas aparecem publicamente em notícias publicadas. Administradores usam o painel; para comentar como leitor, é preciso uma conta de usuário.

Ao abrir o login ou cadastro pela notícia ou equipe, o destino é preservado. Após o login, o usuário volta ao conteúdo que estava vendo. Cada pessoa escolhe uma equipe; ao selecionar outra, substitui a anterior. A opção “Sem time favorito” remove a preferência. Se a equipe for desativada, deixa de aparecer no perfil.

**Para atualizar um banco existente:** copie os arquivos e, com o MySQL iniciado, execute **ATUALIZAR_PROJETO.bat**. Alternativa: selecione seu banco no phpMyAdmin e importe **somente `banco/atualizar_comunidade.sql`**. Esse arquivo cria duas tabelas (`comentarios` e `favoritos`) sem apagar cadastros. Pode ser executado novamente. Não importe o SQL de instalação completa sobre um banco existente.

Antes da atualização do banco, as páginas continuam funcionando e informam que a participação estará disponível em breve. O painel de comentários mostra como concluir a instalação.

## Correção do login e novo avatar

Esta edição corrige o hash incorreto da conta de demonstração do banco original. A correção ocorre automaticamente ao tentar entrar como administrador, sem reimportar o banco. Ela só altera o hash específico que veio defeituoso no SQL antigo; senhas personalizadas, contas bloqueadas e níveis de acesso são preservados.

1. Copie os arquivos atualizados para a pasta do projeto, substituindo os antigos. Preserve suas imagens e configurações de conexão.
2. Abra `http://localhost/PrincesCupNews/login.php?tipo=admin`.
3. Para a conta original de demonstração, use `admin@princescup.com` e `admin123`.
4. Se você já mudou a senha, use a sua senha atual. Caso tenha esquecido ou não exista administrador, abra `CONFIGURAR_ADMIN.bat` na pasta do projeto e informe os dados para criar ou atualizar a conta localmente. Apache/MySQL devem estar configurados e o MySQL iniciado.

A correção do login, isoladamente, não exige importar SQL. Os novos comentários e favoritos exigem a atualização descrita acima. A seleção Administrador permanece selecionada após uma tentativa incorreta e funciona mesmo sem JavaScript.

O cabeçalho agora mostra a foto do perfil em um avatar circular. Sem foto, mostra um ícone de pessoa; o administrador tem um ícone de escudo. Clique no avatar para abrir o menu. O leitor encontra Meu perfil, Alterar foto e Sair; o administrador encontra Painel administrativo e Sair. O nome fica dentro do menu.

## Antes de começar

Escolha **instalação nova** ou **atualização**. Se já existe um banco com seus cadastros, não importe o SQL de demonstração. Exporte um backup pelo phpMyAdmin e guarde uma cópia da pasta original fora de `htdocs`.

## Instalação nova no XAMPP

1. Extraia a pasta `PrincesCupNews` para `C:\xampp\htdocs\PrincesCupNews`.
2. Inicie Apache e MySQL no XAMPP.
3. Abra `http://localhost/phpmyadmin` e importe `banco/princes_cup.sql`. O banco `princes_cup` ainda não deve existir. O script cria o banco; não contém `DROP DATABASE`.
4. Acesse `http://localhost/PrincesCupNews`.
5. No login, selecione **Administrador**. E-mail: `admin@princescup.com`. Senha de demonstração: `admin123`.

A instalação inclui 8 equipes, 48 atletas, 8 notícias, 8 partidas, 17 gols atribuídos aos atletas, assistências e cartões. Parte dos nomes, elencos e escudos é fictícia e serve à demonstração. Os quatro próximos jogos são agendados três e quatro dias após a importação.

## Atualização do seu projeto existente

1. Exporte o banco atual no phpMyAdmin e faça uma cópia dos arquivos fora da pasta pública.
2. Copie os arquivos desta edição sobre a pasta do projeto. Preserve suas imagens na pasta `img` e ajuste os dados de conexão se forem diferentes dos padrões do XAMPP.
3. **Não importe `banco/princes_cup.sql` sobre o banco existente.**
4. Com o MySQL iniciado, abra `ATUALIZAR_PROJETO.bat`. Como alternativa, no terminal do Windows, execute:

```bat
cd C:\xampp\htdocs\PrincesCupNews
C:\xampp\php\php.exe tools\atualizar.php
```

A rotina cria as tabelas de comentários, favoritos e recuperação de senha, recalcula a classificação e remove o antigo `recuperar-admin.php`, se existir. Não apaga equipes, notícias, usuários, jogos ou imagens. Registros estatísticos sem partida finalizada são preservados, mas deixam de entrar nos rankings públicos; a rotina informa quantos precisam de revisão. Cadastros e datas antigos não são substituídos pelos exemplos novos.

A classificação passa a ser derivada exclusivamente dos resultados: ajustes manuais antigos na tabela serão substituídos pelo recálculo. Corrija o placar da partida para corrigir a tabela.

Se não puder executar PHP pelo terminal, remova `recuperar-admin.php` manualmente e use **Painel → Classificação → Recalcular tabela**. Se o login antigo não funcionar, use a rotina administrativa abaixo.

## Criar administrador ou trocar a senha

A recuperação por página pública foi removida. Execute localmente:

```bat
C:\xampp\php\php.exe tools\administrador.php
```

Informe e-mail, nome, nível e senha de pelo menos 8 caracteres. Para alterar uma conta existente, use o mesmo e-mail. A digitação da senha é visível no terminal local. Use uma senha própria antes de disponibilizar o projeto fora da demonstração.

| Nível | Acesso |
| --- | --- |
| super | Todas as áreas, inclusive usuários |
| editor | Painel inicial e notícias |
| moderador | Painel inicial, equipes, jogadores, jogos, classificação e estatísticas |

## Regras do campeonato

- Vitória: 3 pontos; empate: 1 ponto; derrota: 0.
- Desempate: pontos, saldo de gols e gols marcados. Empate completo usa a ordem de cadastro das equipes para uma exibição estável. Adeque esse último critério ao regulamento real antes do uso oficial.
- Somente partidas finalizadas, com os dois placares, entram na classificação.
- Só atletas de uma das equipes podem receber eventos naquela partida.
- Gols registrados não podem ultrapassar o placar. Gol contra conta para o adversário e não entra na artilharia do autor.
- O total de gols do campeonato vem dos placares. A artilharia depende dos autores cadastrados; números menores podem indicar que falta atribuir gols.
- Excluir uma partida remove seus gols, assistências e cartões na mesma transação e recalcula a classificação.
- Para trocar equipes ou reabrir um jogo que já tem eventos, primeiro remova seus eventos.
- Desativar um jogador preserva o histórico. Transferências mantêm o time registrado nos eventos anteriores.

## Requisitos e configuração

- PHP 8.0 ou superior com PDO MySQL, mbstring, fileinfo e DOM/XML.
- MySQL 5.7+ ou MariaDB 10.4+; testes desta edição realizados com PHP 8.3 e MariaDB 10.11.
- Apache/XAMPP. As pastas de imagens devem permitir escrita pelo PHP.
- Bootstrap e ícones estão incluídos em `vendor`; não é necessária internet para estilos, scripts e ícones.

Padrões em `includes/db.php`: host `localhost`, banco `princes_cup`, usuário `root`, senha vazia. Variáveis de ambiente `DB_HOST`, `DB_NAME`, `DB_USER` e `DB_PASS` substituem esses valores. A temporada e a cidade podem ser configuradas por `APP_SEASON` e `APP_CITY`; algumas descrições editoriais de demonstração ainda citam 2026. Fuso: São Paulo, UTC−03.

As regras `.htaccess` protegem diretórios internos no Apache. Em outro servidor, configure regras equivalentes. Para uma publicação real, use credenciais próprias de banco e administrador, HTTPS e configure backups.

## Testes e documentação

```bat
C:\xampp\php\php.exe tests\regras.php
```

Os testes executam alterações em uma transação e fazem rollback; por cautela, use uma cópia de desenvolvimento. IDs automáticos podem avançar. Consulte `docs/GUIA_TCC.md`, `docs/TESTES.md` e `docs/ROTEIRO_APRESENTACAO.md`.

## Estrutura

- `includes/competition.php`: validações de jogos e estatísticas; transações.
- `includes/functions.php`: classificação, upload, HTML editorial e utilidades.
- `includes/auth.php`: sessão, permissões e CSRF.
- `admin/`: painel; `admin/includes/layout.php`: estrutura compartilhada das telas revisadas.
- `css/style.css`: estilos base; `css/pro.css`: identidade e ajustes responsivos.
- `banco/princes_cup.sql`: instalação inicial com exemplos.
- `tools/`: manutenção disponível apenas no terminal.
- `tests/`: testes das regras.
- `docs/`: documentação técnica, validação e roteiro.

## Limites desta versão

A marcação “em andamento” é atualizada pelo administrador e não representa transmissão automática em tempo real. O sistema modela uma competição, sem separação de várias temporadas no banco. Penalidades disciplinares em pontos e chaveamento eliminatório não estão implementados. O cadastro de leitor oferece perfil e troca de senha; não inclui comentários, favoritos ou recuperação de senha por e-mail.
