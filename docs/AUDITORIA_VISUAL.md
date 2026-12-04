# Auditoria visual — Princes Cup News

**Data:** 16/11/2026 · **Método:** taste-skill 2.5.1 (`design-taste-frontend`) aplicada a um portal já existente.

A taste-skill foi escrita para construir sites institucionais do zero com o kit dela. Aqui ela foi usada como régua: as regras que valem para qualquer site (bordas iguais, um sistema só, resposta ao ponteiro, nada surgindo ao rolar, contraste, toque) foram medidas em navegador real e corrigidas. As regras que não cabem num portal de notícias (uma seção por tela, efeitos de shader, heróis sorteados pelo kit) ficaram de fora de propósito.

## Como foi medido

22 páginas (visitante, leitor e administrador), em 1440×900 e 390×844, com Chrome sem interface. Para cada página: bordas esquerda e direita dos blocos, raios de botões, cartões e campos, escala de títulos, animações em execução, e resposta ao ponteiro de até 14 elementos clicáveis por página.

## Achados e o que foi feito

| # | Achado | Antes | Depois |
|---|---|---|---|
| 1 | **Bordas desiguais.** O título da capa começava em 60 px e todo o resto do site em 72 px; a página Sobre também saía da linha. | 2 linhas de borda | 1 linha (72 px) |
| 2 | **Raios de botão demais.** 4, 5, 6, 7, 8, 9 e 10 px conviviam. | 41 botões fora da escala | 19, todos casos previstos (botão da busca dentro da pílula, campo com botão colado, abas do login) |
| 3 | **Raios de cartão demais.** 0, 8, 9, 14, 18 e 20 px. | 6 valores | 14 px em cartões e painéis, 18 px só nas peças de destaque (manchete, placar, cartão de login) |
| 4 | **Títulos de seção em 4 tamanhos** (24, 28,8, 32 e 38,4 px). | 4 tamanhos | 1 (32 px no computador) |
| 5 | **Dois jeitos de link "ver tudo"**: um condensado de 12 px e outro em maiúsculas de 11 px. | 2 estilos | 1 estilo (13 px, mesma cor, seta que anda) |
| 6 | **Manchete da capa não preenchia o cartão**: sobrava uma faixa vazia à direita da foto. | foto com 747 de 846 px | foto ocupa o cartão inteiro, 16:9 |
| 7 | **Cartão sozinho na última linha** na capa (5 notícias em 2 colunas), em Notícias (7 em 3) e em Jogos (4 partidas em 3 colunas). | 3 páginas com sobra | o último vira faixa horizontal; Jogos passa a 2 × 2 |
| 8 | **Clicáveis sem resposta ao ponteiro**: trilha "Início", link da próxima partida, escudo no placar, cartão de time, "Ver elenco", nomes nas estatísticas. | 21 sem resposta | 6, todos abas já selecionadas ou botão desativado |
| 9 | **Movimento sem padrão**: cartões subiam distâncias diferentes, fotos com 0,5 s, botões sem estado de clique. | vários tempos | cartão sobe 2 px, foto aproxima 1,03, botão sobe 1 px e afunda 1 px no clique; 150 ms para entrar, 120 ms para sair |
| 10 | **Página Times sem trilha de navegação**, diferente das outras. | sem trilha | "Início / Times" |
| 11 | **Abas de ordenação dos times no celular** com o texto encostado à esquerda. | desalinhado | centrado em terços iguais |
| 12 | **Lista de resultados e tabela de classificação com cantos retos** ao lado de cartões arredondados. | 0 px | 14 px |

## O que já estava certo

- Nenhum elemento aparece ou desliza ao rolar a página; só o herói da capa entra uma vez ao carregar.
- Nenhuma cor violeta ou lilás no desenho do site (só nos escudos dos times, que são deles).
- Sem rolagem horizontal e sem erro de PHP em nenhuma página, antes e depois.
- Link "Pular para o conteúdo", foco visível e alvos de toque de 44 px no celular (da revisão anterior).

## Respeito a quem pede menos movimento

Com a preferência "reduzir movimento" do sistema ligada, nada se desloca: o ponteiro ainda muda cor, sombra e sublinhado, mas cartões, fotos e botões ficam parados. Conferido em navegador.

## O que ficou de fora

- **Contraste 4,4:1 em três pontos do painel administrativo** (iniciais do jogador sobre dourado, botão desativado, rodapé do login). Ficam logo abaixo de 4,5:1; não foram alterados nesta rodada.
- **Fotos das notícias**: três notícias de exemplo ainda usam a imagem padrão. A regra da skill é ter fotografia real em cada cartão; isso depende do cadastro de vocês.
- **Regras exclusivas de site institucional** (uma seção por tela, momentos sorteados, efeitos): não se aplicam a um portal.

## Onde está o código

Tudo em `css/melhorias.css`, no bloco "Revisão visual (taste-skill 2.5)". Uma única mudança de PHP: a trilha em `equipes.php`.
