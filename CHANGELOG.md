# Alterações desta edição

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

## 17/11/2026 — Sem assistência em gol de pênalti, de falta ou contra

- **Registrar gol (painel)**: ao escolher Pênalti, Falta ou Gol contra, o passo "Quem deu a assistência?" simplesmente some. O servidor recusa o envio mesmo se alguém forçar uma assistência (`sumulaAdicionarGol`).
- **Edição em lote**: o limite de assistências de cada time passou a ser *placar − gols contra do adversário − pênaltis − faltas*, no navegador (`js/sumula.js`) e no servidor (`sumulaSalvar`).
- **Lance a lance e súmula**: assistência só é ligada a gol de jogada normal (`sumulaLances` e `includes/partida-painel.php`).
- Arquivos: `includes/sumula.php`, `admin/sumula.php`, `js/lances.js`, `js/sumula.js`, `includes/partida-painel.php`.

## 16/11/2026 — Foto no admin, troca de e-mail, paginação, ordem dos jogos e gols

- **Admin › Jogadores**: a foto enviada não aparecia no painel porque o painel procurava em `img/` e o arquivo é salvo em `img/jogadores/`. Nova função `caminhoFotoJogador()` (em `includes/functions.php`) procura nas duas pastas; a lista e o formulário usam ela.
- **Perfil**: o usuário pode trocar o e-mail. Ao mudar o campo aparece "Senha atual", obrigatória para confirmar. O site recusa e-mail inválido ou já usado por outra conta (`emailJaUsado()`). O login seguinte é feito com o novo e-mail.
- **Notícias**: os botões de página agora são as mesmas pílulas das rodadas em Jogos e resultados ("Anterior", "Página 1", "Próxima").
- **Jogos e resultados**: cada cartão mostra "1º jogo", "2º jogo"… da rodada, na ordem de data e hora.
- **Lance a lance**: o gol virou um cartão escuro em destaque com o placar parcial (1–0, 2–0…), o tipo (de pênalti, de falta) e o passe; o minuto do gol fica dourado. Em jogo ao vivo, o gol mais recente chega com um destaque curto (desligado com "reduzir movimento").
- CSP: `img-src` aceita `blob:` para a prévia da foto no perfil.
- Arquivos: `admin/jogadores.php`, `perfil.php`, `noticias.php`, `jogos.php`, `includes/partida-painel.php`, `includes/functions.php`, `includes/config.php`, `css/melhorias.css`.

## 16/11/2026 — Revisão visual com a taste-skill

Auditoria visual medida em navegador (22 páginas, computador e celular) e correções. Relatório em `docs/AUDITORIA_VISUAL.md`.

- **Bordas iguais**: título da capa e página Sobre na mesma linha de 72 px do resto do site.
- **Um sistema só**: botões e campos com raio de 10 px, cartões com 14 px, peças de destaque com 18 px; títulos de seção em um tamanho; um único estilo para os links "ver tudo".
- **Capa**: a foto da manchete ocupa o cartão inteiro.
- **Sem cartão sobrando**: o último cartão ímpar vira faixa horizontal (capa e Notícias); Jogos mostra as partidas em 2 × 2.
- **Resposta ao ponteiro**: cartão sobe 2 px, foto aproxima 1,03, botão sobe 1 px e afunda no clique, links ganham sublinhado; tudo parado com "reduzir movimento" ligado.
- **Times**: trilha "Início / Times" e abas de ordenação centradas no celular.
- Arquivos: `css/melhorias.css`, `equipes.php`, `docs/AUDITORIA_VISUAL.md`.

## 16/11/2026 — Relógio da partida centrado

- `css/melhorias.css`: o selo do minuto no placar (`.mt-clock.match-detail-clock`) virou uma caixa de 56 px com o texto centrado nos dois eixos. Antes, duas regras antigas se somavam (fonte de 1,6rem dentro de uma pílula pensada para 0,85rem) e o número ficava deslocado para a esquerda e para baixo. Há uma compensação óptica para o traço fino do `′`. Conferido com 2 e 3 dígitos, em jogo ao vivo e finalizado, no computador e no celular.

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

## Cadastro simplificado de gols e assistências — 05/10/2026

- Retomada da versão anterior ao scout e ao placar automático.
- Súmula ao vivo: o administrador inicia uma partida agendada, registra gols e assistências enquanto ela acontece e encerra o jogo na mesma tela.
- Ficha pública e lista de jogos atualizam placar, eventos e status automaticamente a cada 5 segundos.
- A classificação só é recalculada ao encerrar a partida.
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


## Personalização, atividade, partidas e recuperação — 27/09/2026

- Aplicadas as cinco melhorias da nova etapa.
- Recuperação com PHPMailer/SMTP, tokens únicos, limites de pedidos e revogação de sessões.
- Migração aditiva para recuperação e instruções completas de configuração.
- Revisão de componentes, foco de teclado, estados vazios e telas de celular.

## Comentários e favorito — 27/09/2026

- Comentários com login obrigatório, aprovação administrativa e exclusão pelo autor.
- Um time favorito por usuário, com posição e próximo jogo no perfil.
- Retorno seguro ao conteúdo depois de login/cadastro.
- Atualização aditiva e repetível do banco, com atalho ATUALIZAR_PROJETO.bat.
- Ajuste da largura da notícia no celular.


## Correção de login e perfil

- Migração automática restrita ao hash defeituoso da conta demo do SQL original.
- Senhas personalizadas e administradores inativos preservados.
- Seleção de tipo de login enviada pelo próprio formulário, sem depender de JavaScript.
- Tipo Administrador preservado após erro e pré-selecionado nos links de acesso administrativo.
- Avatar com foto ou ícone e menu de perfil no cabeçalho.
- Atalho CONFIGURAR_ADMIN.bat para manutenção local da conta.

## Revisão anterior

- Banner inicial menor, com próximo confronto vindo do banco.
- Identidade verde/dourada preservada, tipografia ajustada e contraste do menu/rodapé corrigido.
- Bootstrap e ícones locais para demonstração offline.
- Regras de partidas e eventos concentradas em uma camada compartilhada.
- Placar validado; participante e limite de gols conferidos no servidor.
- Gol contra separado da artilharia individual.
- Totais gerais calculados pelos resultados finalizados.
- Estatísticas sem partida finalizada excluídas dos rankings públicos.
- Exclusão de partida e seus eventos dentro da mesma transação.
- Classificação unificada; retirada a edição manual concorrente.
- Permissões de super, editor e moderador aplicadas no painel.
- Removidos a recuperação administrativa pelo navegador e os dados de demonstração da tela de login.
- Ferramenta local para criar/recuperar administrador.
- Sanitização do HTML das notícias na gravação e na exibição.
- Tokens CSRF emitidos pelo servidor nos formulários administrativos.
- Configuração central de sessão e fuso horário.
- Nomes de arquivos existentes obtidos do banco, sem confiar nos campos ocultos de formulário.
- Desativação de atleta preserva seu histórico.
- Formulários reabertos com dados e mensagem após erro de validação.
- Código reformatado e estrutura compartilhada para classificação e usuários administrativos.
- SQL inicial sem exclusão do banco; rotina de atualização que preserva cadastros.
- Exemplos com 8 equipes, 48 jogadores e atribuição dos 17 gols dos placares.
- Documentação técnica, roteiro de apresentação e relatório de testes.
