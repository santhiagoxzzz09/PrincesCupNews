# Princes Cup News — edição revisada

## 26/11/2026 — Novo visual dos cadastros de Times, Jogadores e Jogos

- Os três formulários do painel foram reorganizados em seções com título e explicação curta (ex.: Identificação, Cores do uniforme, Escudo).
- Ao lado do formulário há uma **prévia ao vivo**: o cartão do time (com as cores e o escudo), o cartão do jogador (número, foto, posição e time) e o confronto (escudos, rodada, data e local), que mudam enquanto você digita.
- Times: sigla sugerida a partir do nome; seletor de cores com amostra grande e código da cor; escudo por clique ou arrastando a imagem, com aviso se passar de 1 MB.
- Jogadores: posição escolhida em botões; foto por clique ou arrastando (até 2 MB); idade calculada na prévia.
- Jogos: casa × visitante lado a lado, sem permitir o mesmo time dos dois lados; situação (Agendado, Adiado, Cancelado) em botões; em partida já iniciada os times ficam travados.
- Os botões Cancelar e Salvar ficam sempre visíveis no fim da tela. No celular, a prévia vai para o fim do formulário.
- Arquivos: `admin/times.php`, `admin/jogadores.php`, `admin/jogos.php`, `js/admin-formularios.js` (novo), `css/melhorias.css`, `includes/functions.php`. Nenhuma mudança no banco nem nos nomes dos campos.

## 25/11/2026 — Aviso removido da edição de jogo

- Painel > Jogos > Editar: saiu o aviso "Os resultados são registrados separadamente na tela de gols e assistências".

## 25/11/2026 — Menu "Cartões" no painel

- O item "Estatísticas" do menu lateral passou a se chamar **Cartões**, com um ícone de cartão, e foi para o grupo **Campeonato** (depois de Classificação). O grupo "Análise" deixou de existir.
- O título da página e o atalho do painel inicial também passaram a dizer "Cartões". O endereço continua `admin/estatisticas.php`.

## 25/11/2026 — Campo "Slug" removido do cadastro de notícias

- Painel > Notícias: o campo "Slug" não aparece mais no formulário. Ele continua sendo gerado sozinho a partir do título quando a notícia é salva (e ganha um número no final se já existir outro igual).

## 25/11/2026 — Menu do painel mais enxuto

- Saíram do menu lateral os itens **Registrar gols** e **Configurar e-mail**.
- A súmula agora é aberta pela página **Jogos**: botão "Iniciar partida" (jogo agendado) ou "Registrar gols" (jogo ao vivo). Na súmula, o item "Jogos" fica marcado no menu.
- As páginas continuam existindo (`admin/sumula.php` e `admin/email.php`); só não aparecem mais no menu. A recuperação de senha segue usando a configuração de e-mail já salva.

## 25/11/2026 — Minuto do gol automático e fim do aviso de senha

- Súmula: com a partida ao vivo (1º tempo, intervalo ou 2º tempo), não existe mais o campo "Em que minuto?". O minuto é calculado pelo servidor na hora em que o gol é confirmado, pelo relógio da partida (24min10s de jogo → 25′; no intervalo, o minuto em que o 1º tempo acabou). O modal mostra o minuto que será gravado.
- Em partida já encerrada (corrigir autores depois do jogo), o campo de minuto continua aparecendo, porque não há relógio correndo.
- Painel: removido o aviso amarelo "Esta conta ainda usa a senha de demonstração".
- `tests/intervalo.php` passou a conferir também o minuto automático (19 verificações).

## 25/11/2026 — Compartilhar no Twitter e no Instagram

- Página da notícia: novos botões **Twitter** (abre o post já com o título e o link) e **Instagram**.
- O Instagram não aceita compartilhamento direto por link na web. Por isso, no celular o botão abre a janela de compartilhar do aparelho (onde o Instagram aparece); no computador ele copia o link da notícia e abre o Instagram para colar nos Stories ou no Direct.

## 25/11/2026 — Intervalo da partida

- Súmula (Registrar gols): novo botão **Iniciar intervalo** durante o 1º tempo e **Iniciar 2º tempo** durante o intervalo. Os gols continuam podendo ser registrados no intervalo.
- O relógio para no intervalo e, no 2º tempo, continua a partir do minuto em que o 1º tempo acabou (o tempo parado não conta), como no futebol: se o intervalo começou aos 25′, o 2º tempo começa no 26′.
- Página do jogo: mostra **Intervalo** no lugar do relógio e no selo de status, o placar aparece como "Placar do 1º tempo" e o lance a lance ganha a marca **Intervalo** com o placar daquele momento. No 2º tempo, o selo mostra "Ao vivo · 2º tempo".
- Banco: duas colunas novas em `jogos` (`intervalo_em` e `segundo_tempo_em`). Em bancos já importados elas são criadas sozinhas no primeiro acesso (ou com `php tools/atualizar.php`).
- Novo teste: `tests/intervalo.php` (16 verificações).

## 25/11/2026 — Jogadores diferentes em cada time

- Os jogadores de demonstração tinham sempre os mesmos nomes e números em todos os times (Pedro, Gabriel, Matheus, João, Diego e Gustavo, com os números 20 a 25). Por isso a tela de registrar gols parecia mostrar sempre os mesmos jogadores.
- Agora cada time tem um elenco próprio, com nomes, apelidos, números e posições diferentes (`banco/princes_cup.sql`).
- Para quem já importou o banco antes: rode `banco/atualizar_jogadores_demo.sql` no phpMyAdmin. Ele só renomeia os jogadores de exemplo; os gols e as assistências já lançados continuam ligados aos mesmos jogadores.

## 17/11/2026 — Assistências

Gol de pênalti, de falta ou contra não aceita mais assistência no painel administrativo, nem no registro rápido nem na edição em lote.

## 16/11/2026 — Ajustes pedidos pelo grupo

Foto do jogador volta a aparecer no painel admin; o usuário pode trocar o próprio e-mail (com a senha atual); a paginação de Notícias usa o mesmo botão de Jogos; Jogos mostra 1º, 2º, 3º jogo da rodada; o lance a lance destaca cada gol com o placar parcial.

## 16/11/2026 — Revisão visual

O site passou por uma auditoria visual com a taste-skill: alinhamento, cantos, títulos, links e resposta ao mouse agora seguem um padrão único. Detalhes em `docs/AUDITORIA_VISUAL.md`.

## 16/11/2026 — Relógio da partida

O minuto do jogo agora fica centrado dentro do selo dourado no placar (página do jogo).

## Página de times — 16/11/2026

- Ao ordenar por **Mais gols**, o número grande de cada cartão mostra os gols do time; em "Classificação" e "A–Z" volta a mostrar os pontos.
- Nome de time comprido (como "Estrelas da Quadra") quebrava em duas linhas e subia para cima da faixa colorida; agora começa sempre abaixo da faixa.
- "1 pt" e "1 gol" no singular.

## Revisão pelas diretrizes da Apple (HIG) — 16/11/2026

Relatório em `docs/REVISAO_HIG.md`.

- **Texto:** nenhum rótulo abaixo de 11 px (havia 181 ocorrências entre 8,5 e 10,9 px).
- **Toque no celular:** menu, botão "Menu", campos e botões com 44 px; links pequenos de lista com área de toque ampliada.
- **Rótulos:** 39 textos em "Estilo Título" passaram para o padrão do português ("Fazer login", "Criar conta", "Nova notícia").
- **Marca:** notícia sem foto usa um ícone neutro em vez de repetir o logotipo.
- **Movimento:** cartões não sobem mais ao passar o mouse; fica só a sombra.

## Estatísticas mais limpa — 16/11/2026

- Removidos os três atalhos do topo da página ("Gol por jogador", "Assistências" e "Cartões").
- Removida a linha preta embaixo dos títulos de seção (cartões e desempenho dos times).
- Novo desenho dos cartões amarelo e vermelho ao lado dos títulos, com brilho e sombra (antes estavam sem cor).

## Auditoria completa e correções — 15/11/2026

Relatório completo em `docs/AUDITORIA.md`. Executado nesta rodada:

- **Aviso de senha padrão** no painel enquanto a conta usar `admin123`.
- **Política de segurança de conteúdo (CSP)** em todas as páginas; scripts embutidos usam `<script<?= nonce() ?>>`.
- **Limite de uso:** 10 comentários por usuário e 5 cadastros por endereço a cada 15 minutos.
- **Imagens:** a foto de notícia de 1,2 MB passou para 0,2 MB; logotipo e um escudo também foram reduzidos. A página inicial caiu de 1,8 MB para 0,56 MB de imagens.
- **Busca e compartilhamento:** descrição própria por página, endereço canônico, dados estruturados na notícia, `noindex` em login, perfil e painel, e `robots.txt`.
- **Acessibilidade:** página atual indicada no menu, títulos do rodapé sem pular nível, cabeçalhos de coluna na classificação.
- **Notícia inexistente** mostra a página 404 em vez de voltar para a lista.
- **"Copiar link"** confirma no próprio botão, sem janela de alerta.
- **Testes:** `php tests/rodar-todos.php` roda todos de uma vez.

## Acabamento de design — 15/11/2026

- **Ícones:** a bola de futebol agora é um ícone próprio (`.pc-ico-bola`); antes era usado o logotipo da marca "dribbble". Os símbolos de texto usados como ícone (✓, ★, ⚽) foram trocados por ícones do mesmo conjunto.
- **Menos ruído:** rótulos pequenos repetidos acima dos títulos ("Conta", "O projeto", "Sua experiência"...) foram removidos; ficaram só os que informam algo (próximo jogo, temporada).
- **Avisos e destaques:** contorno inteiro no lugar da faixa lateral grossa.
- **Notícia:** texto em coluna de leitura mais estreita e fonte um pouco maior.
- **Estados:** botão desabilitado legível, foco de teclado sempre visível, campos com realce dourado ao digitar.
- **Navegador no tema:** barra de rolagem, cursor de texto e caixas de seleção nas cores do site.
- **Celular:** botões e links principais com área de toque de pelo menos 44 px.
- **Movimento:** entrada suave do topo da página inicial (desligada para quem pede menos animação no sistema) e leve elevação dos cartões ao passar o mouse.
- **Perfil:** o seletor de time favorito deixou de ser um cartão dentro de outro cartão.

## Estrutura de fundo e revisão de design — 15/11/2026

- **Fundo com a mesma estrutura em todas as páginas:** topo escuro com listras douradas (cabeçalho e título), conteúdo em fundo claro com as mesmas listras bem suaves, rodapé escuro. São duas trocas de tom por página, sempre nos mesmos lugares.
- **Página inicial:** o topo escuro vem primeiro e a faixa "Meu time favorito" abre o conteúdo; antes ela ficava acima do topo e a página trocava de cor quatro vezes.
- **Cartões** um pouco mais claros, para se destacarem melhor do fundo.
- **Abas e filtros ativos** (rodadas, categorias de notícia, comentários) em dourado.
- **Classificação:** a tabela cortava a última coluna em telas de 1366 px; agora cabe inteira.
- **Contraste:** textos cinza e dourados foram escurecidos (vários estavam abaixo do mínimo recomendado de leitura); verde dos botões e selos de status ajustados.
- **Time favorito:** a faixa verde-vivo do seletor foi trocada pelas cores do tema.
- Tudo está em `css/melhorias.css`.

## Revisão geral: correções, segurança e desempenho — 15/11/2026

- **Cadastro já entra logado:** ao criar a conta, o leitor entra no portal automaticamente e é levado à página que queria abrir, sem passar pela tela de login (`cadastro.php`).
- **Correção de erro 500:** endereços com parâmetro em lista (`?q[]=1`, `?slug[]=a`) derrubavam qualquer página com cabeçalho. Agora todo parâmetro da URL é tratado como texto (`includes/config.php`).
- **Limite de tentativas no login:** 5 senhas erradas para a mesma conta (ou 30 do mesmo endereço) em 15 minutos bloqueiam novas tentativas, para leitor e administrador. Usa a tabela `limites_recuperacao` que já existia (`includes/limite-login.php`). Sem alteração no banco.
- **Sair da conta protegido:** o link do menu leva o token da sessão; um link externo para `logout.php` passa a pedir confirmação em vez de deslogar direto.
- **Cabeçalhos de segurança** em todas as páginas (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`).
- **Imagens mais leves:** fotos enviadas no painel ou no perfil com mais de 1600 px são reduzidas automaticamente, mantendo o formato e a transparência (`reduzirImagem` em `includes/functions.php`).
- **Cache e compactação:** `.htaccess` com compactação e cache de CSS, JS, fontes e imagens; todos os CSS e JS agora levam `?v=data`, então alterações aparecem sem Ctrl+F5.
- **Leituras da notícia:** contam uma vez por visita; atualizar a página não infla o número.
- **Compartilhamento:** cada notícia tem descrição e imagem próprias (Open Graph) ao ser enviada por WhatsApp ou redes sociais; ícone do site na aba do navegador.
- **Página 404** própria (`404.php`), com atalhos para o início, notícias e jogos. Se a pasta não se chamar `PrincesCupNews`, ajuste a linha `ErrorDocument` do `.htaccess`.
- **Acessibilidade:** título principal (`h1`) em login, cadastro, ficha da partida e painel; botões só com ícone do painel ganham nome e dica (Editar, Excluir, Ver); campos sem rótulo e escudos sem descrição corrigidos; preenchimento automático de e-mail e senha.
- **Celular:** na classificação, "Aproveitamento" não quebra mais no meio da palavra.
- **Página inicial:** notícia sem imagem mostra o escudo, igual à página de notícias.
- **Rodapé:** curso corrigido para Técnico em Informática — CEDUP Abílio Paulo.
- Novos testes em `tests/melhorias.php` (14 verificações). Ajustes visuais novos ficam em `css/melhorias.css`.

**Atualização:** substitua os arquivos preservando `img/` e `includes/email-config.local.php`. Não é preciso mexer no banco.

## Notícias e perfil do jogador — 10/11/2026

- **noticias.php:** removida a busca duplicada (a do cabeçalho continua valendo). Filtro por categoria em botões com a quantidade de cada uma; notícia principal em destaque grande; cartões com imagem, resumo e leituras; coluna "Mais lidas"; aviso "Resultados para…" com botão para limpar a busca.
- **jogador.php:** topo nas cores do time com número da camisa; gols, assistências, participações em gol e cartões, com a posição no ranking de artilharia e de passes; lista dos jogos em que o atleta participou; ficha com idade; companheiros de time.

## Ficha da partida, página do time e comparador de times — 10/11/2026

- **Correção:** janela "Gol do time" desalinhada ao marcar gol do visitante (a `<legend>` do Bootstrap flutuava e espremia a lista de jogadores).
- **jogo.php:** placar em destaque com os autores dos gols sob cada time; linha do tempo central (mandante à esquerda, visitante à direita) com gols, passes e cartões; resumo comparativo. Continua atualizando sozinho a cada 5 segundos.
- **time.php:** topo nas cores do próprio time, campanha (pontos, V-E-D, gols, saldo, aproveitamento), últimos resultados, artilheiro e garçom, elenco por setor e agenda separada em próximos jogos e resultados.
- **equipes.php — Mano a mano:** cartões nas cores de cada time com a sequência recente; busca e ordenação (classificação, A–Z, mais gols); marque dois times e veja o duelo com barras, o veredito e o confronto direto.

## Súmula simples, e-mail pelo painel e correção do minuto — 10/11/2026

- **Correção:** aviso `Undefined array key "minuto"` em `includes/sumula.php`. Bancos antigos não tinham a coluna `minuto`; agora o sistema adiciona as colunas que faltam sozinho ao abrir qualquer página (`includes/estrutura.php`). Não apaga nem altera dados.
- **Registrar gols lance a lance:** placar grande com botão **Gol do time**; janela com tipo do gol, autor, assistência e minuto preenchido pelo relógio; lista de gols com lixeira para desfazer; **Encerrar partida**. Etapas visíveis no topo. A tabela antiga continua em "Edição em lote". Guia: [REGISTRAR_GOLS_ASSISTENCIAS.md](docs/REGISTRAR_GOLS_ASSISTENCIAS.md).
- **Configurar e-mail pelo painel** (administrador super): Gmail, outro SMTP ou modo teste, com botão **Enviar e-mail de teste** e mensagens de erro explicadas. Não é mais preciso editar `email-config.local.php` à mão.

## Recuperação por link e novo visual — 10/11/2026

- **Esqueci minha senha por link (PHPMailer):** a pessoa digita só o e-mail cadastrado (leitor ou administrador) e recebe um e-mail em HTML com o botão **Criar nova senha**. Link válido por 30 minutos, de uso único, com medidor de força da nova senha. Configure o Gmail em `includes/email-config.local.php` conforme [CONFIGURAR_EMAIL.md](docs/CONFIGURAR_EMAIL.md). Sem alteração no banco.
- **Novo tema "azul-real e coroa":** paleta azul-real com o dourado do escudo, títulos em Barlow Condensed e texto em Inter (fontes embutidas em `css/fonts`, funcionam offline). Hero com faixas diagonais, cartões brancos, tabelas e selos V/E/D revisados.
- **Painel administrativo:** barra lateral azul-real com indicador dourado, barra superior fixa, indicadores com faixa colorida e números grandes, cabeçalhos de cartões claros.
- **Telas de conta:** recuperação de senha em tela dividida; login e cadastro com cartão branco sobre fundo azul.
- Cidade padrão corrigida para Criciúma, Santa Catarina (`includes/config.php`).
- As regras visuais novas ficam em `css/tema.css`, carregado depois de `pro.css` em todas as páginas.


Portal de notícias e gestão de campeonato em PHP e MySQL/MariaDB. A identidade verde-escura e dourada foi preservada, com página inicial mais compacta e destaque para o próximo confronto.

## Acesso de visitantes e usuários

A página inicial pode ser acessada sem conta e mostra prévias de notícias, próximos jogos e classificação. Nas páginas completas de notícias, calendário, partidas, classificação, equipes e estatísticas, o visitante recebe um aviso no próprio lugar com opções de entrar ou criar uma conta; depois do acesso, pode voltar à página solicitada. Os endpoints usados para atualizar partidas também são protegidos. O gerenciamento continua restrito às permissões administrativas existentes. Não há alteração no banco de dados.

## Cadastro simplificado de gols e assistências — 05/10/2026

- Retomada da versão anterior ao scout e ao placar automático.
- Partidas agendadas podem ser iniciadas pelo painel e recebem gols e assistências durante o jogo.
- O placar e a ficha pública são atualizados automaticamente a cada 5 segundos; o encerramento recalcula a classificação.
- Nova tela por partida em **Estatísticas**, com jogadores separados por equipe, busca por nome e contadores +/−.
- Gols e assistências de vários jogadores salvos em uma única ação, com correção na mesma tela.
- Resumo de gols identificados versus placar oficial; pênalti, falta e gol contra preservados em opções adicionais.
- Salvamento transacional, proteção contra valores inválidos e detecção de alterações feitas em outra aba.
- Sem mudança no banco. Guia: [REGISTRAR_GOLS_ASSISTENCIAS.md](docs/REGISTRAR_GOLS_ASSISTENCIAS.md).

**Voltando da versão com scout:** utilize a pasta nova do ZIP, preservando suas imagens e configurações. Não mescle os módulos antigos. Mantenha o banco existente.

## Navegação e textos mais claros — 29/09/2026

- Página inicial com atalhos que explicam o conteúdo de cada página; nomes completos dos times na agenda e no resumo de pontos.
- Menu com “Jogos e resultados”, “Times” e botão “Menu” no celular. “Meus comentários” identifica o histórico do leitor.
- Classificação com nomes completos das colunas no computador e cartões por time no celular. Regras de pontuação, resultados e cálculos explicados em linguagem simples.
- Jogos com nomes completos das rodadas e explicação dos estados da partida. Estatísticas com definição de assistência e rankings com títulos diretos.
- Perfil com atalhos para nome e foto, senha, time favorito e comentários.
- Identidade verde e dourada, cores fortes de V/E/D e funcionalidades anteriores preservadas. Sem alteração no banco de dados.

## Classificação, equipes, estatísticas e busca — 28/09/2026

- Nomes, siglas e escudos da classificação abrem a página da equipe. A seção “Sobre a equipe” apresenta nome, sigla, cidade, fundação e cores, além do elenco e dos jogos já disponíveis. Equipes inativas continuam acessíveis para consulta histórica, sem opção de favoritá-las.
- Indicadores V/E/D com fundo verde, amarelo e vermelho de maior contraste, letras maiores e legenda. Números, aproveitamento, nomes e legendas da tabela seguem o dourado dos pontos; cabeçalhos usam dourado claro sobre fundo escuro.
- Estatísticas mantêm total e ranking de assistências e passam a listar os registros por partida, com jogador, equipe, quantidade e links para a ficha do jogo. Há dez registros por página; entram assistências vinculadas a jogos finalizados.
- Ícones vetoriais locais de bola em gols e artilharia, e chuteira no título de Estatísticas e nas assistências.
- Busca do cabeçalho e celular padronizada: “X” e Buscar com a mesma cor, somente um botão de limpar, visível quando há texto. O termo é preservado ao consultar os resultados.

**Atualização sobre a edição anterior:** substitua os arquivos, preserve imagens e configurações e recarregue com Ctrl+F5. Esta edição não exige alteração no banco.

## Ajustes de Minha torcida e senha — 28/09/2026

O próximo jogo agora usa uma única busca no início e no perfil, considerando a equipe como mandante ou visitante. A prioridade é a partida agendada futura mais próxima. Se não houver partida futura, aparece o agendamento passado mais recente com o aviso “Agendamento pendente”. Um adversário inativo não oculta uma partida ainda cadastrada como agendada. Partidas finalizadas, canceladas ou adiadas não entram nesse bloco.

No perfil, a troca de senha pede somente a nova senha e a confirmação, com a conta já autenticada. Deixar ambos em branco preserva a senha. A confirmação, o tamanho mínimo e a proteção CSRF continuam sendo validados; outras sessões são invalidadas após a troca.

**Se você já instalou a edição Melhorias Completas:** basta substituir os arquivos e recarregar o navegador com Ctrl+F5. Estes dois ajustes não precisam de alteração no banco. Preserve suas imagens, os dados de conexão e `includes/email-config.local.php`, caso já tenha configurado o envio.

## Novidades desta edição

- **Início personalizado:** leitor com time favorito vê equipe, posição, último resultado e próximo jogo. Quem ainda não escolheu recebe um convite.
- **Minha atividade:** histórico dos próprios comentários, contagens, filtros, paginação e exclusão pelo autor. Acesso pelo menu do avatar e pela página inicial.
- **Ficha da partida:** abra “Ver partida” na agenda, nos resultados, na equipe ou no bloco personalizado. Placar, local, rodada, gols, assistências e cartões são reunidos em uma página; partidas iniciadas mostram o relógio e os eventos exibem seus minutos.
- **Recuperação de senha:** códigos de seis dígitos, válidos por 10 minutos, para leitores e administradores. Configure Resend API ou SMTP conforme `docs/CONFIGURAR_EMAIL.md`.
- **Revisão visual:** novos componentes em verde e dourado, estados sem conteúdo, links de partidas acessíveis no celular, foco de teclado, redução de animações e espaçamento consistente.

**Atualização:** copie os arquivos, execute `ATUALIZAR_PROJETO.bat` com o MySQL iniciado e faça login novamente. A rotina aplica as atualizações de comunidade, recuperação, relógio das partidas e minutos dos eventos sem apagar cadastros. Não importe `banco/princes_cup.sql` sobre o banco existente.

## Participação dos leitores: comentários e time favorito

Visitantes continuam lendo notícias, resultados e estatísticas. Contas de leitor permitem enviar comentários, acompanhar a moderação dos próprios envios, excluir seus comentários e escolher um time favorito. O perfil reúne posição, pontuação e próximo jogo agendado da equipe. O favorito é salvo no banco e permanece após sair e entrar novamente.

Comentários novos são **publicados automaticamente**. O filtro Snipe/BanBuilder substitui palavrões conhecidos por asteriscos antes de salvar; o leitor recebe um aviso quando isso acontece. A página administrativa de comentários foi removida. Para comentar como leitor, é preciso uma conta de usuário.

O filtro usa uma lista de termos em português mantida pelo projeto e reconhece tentativas comuns de contornar a escrita. Para instalar/atualizar as dependências PHP, execute `composer install` na pasta do projeto. No XAMPP, se o Composer informar que falta a extensão ZIP, habilite `extension=zip` em `C:\xampp\php\php.ini` e abra um novo terminal. `snipe/banbuilder` é distribuído sob licença AGPL-3.0; consulte as obrigações dessa licença antes de disponibilizar o portal em rede.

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
C:\xampp\php\php.exe tests\comunidade.php
C:\xampp\php\php.exe tests\profanidade.php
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
