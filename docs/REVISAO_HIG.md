# Revisão de design pelas diretrizes da Apple (HIG)

Data: 16/11/2026. Feita com a skill `apple-design` (github.com/dickwu/apple-design-skill), que traz as páginas das Human Interface Guidelines da Apple.

## Resumo

Avaliação geral: **Bom**. O site é uma aplicação web, então, como a própria skill orienta, valem os princípios e os fundamentos (acessibilidade, cor, tipografia, layout, texto, movimento, marca), e não as convenções específicas de iPhone e Mac. A identidade (preto, dourado, listras, Barlow Condensed nos títulos) foi mantida: a skill pede para não apagar a personalidade do produto.

Páginas consultadas: `accessibility.md`, `typography.md`, `color.md`, `layout.md`, `writing.md`, `feedback.md`, `branding.md`, `motion.md`, `buttons.md`.

## Crítico (corrigido)

| O quê | Por quê | Correção |
| --- | --- | --- |
| 181 textos abaixo de 11 px nas 13 páginas do portal (de 8,5 a 10,9 px): rótulos da classificação no celular, legendas das estatísticas, "NEWS • 2026" do logotipo. | `typography.md › Ensuring legibility`: tamanho mínimo de 11 pt. | Todos passaram para 11 px ou mais. Restam 5 ocorrências de um link de 10,1 px. |
| No celular, 151 controles com menos de 44 px de altura (itens do menu com 40, botão "Menu" com 40, campos com 42, "Ver jogo" com 33). | `accessibility.md › Mobility`: controle padrão de 44x44 pt. | Todos com 44 px. Medição depois: 0. |
| No celular, links de lista com área de toque de 15 a 27 px (nome do jogador e do time nas estatísticas, time na classificação). | `accessibility.md › Mobility`: mínimo de 28x28 pt. | Área de toque ampliada sem mudar o desenho: nome do jogador 31 px, time 29 px. O nome do time nas tabelas de desempenho ficou em 27 px. |

## Melhorias (corrigidas)

| Nível | O quê | Por quê | Correção |
| --- | --- | --- | --- |
| Médio | Rótulos em dois padrões na mesma tela: "Fazer Login", "Criar Conta", "Nova Notícia" ao lado de "Salvar alterações". | `writing.md › Best practices`: adotar uma regra de maiúsculas e aplicá-la sempre. | 39 rótulos passaram para o padrão do português, só a primeira letra maiúscula. |
| Médio | O logotipo aparecia até 6 vezes na página de notícias, como imagem reserva das notícias sem foto. | `branding.md › Best practices`: evitar exibir o logotipo por toda a interface. | Imagem reserva com ícone neutro de notícia. Ficam 2 logotipos por página (topo e rodapé). |
| Baixo | Cartões subiam 3 px ao passar o mouse (efeito incluído na rodada de acabamento). | `motion.md › Providing feedback`: evitar movimento em interações frequentes. | Removido o deslocamento; ficou só a mudança de sombra. |

## O que já estava de acordo

- Contraste de texto, medido nas rodadas anteriores (4,5:1 para texto comum).
- Nada é informado só por cor: resultados usam V, E e D, e os selos de status têm texto.
- Duas famílias de fonte, com hierarquia por tamanho e peso.
- Movimento opcional: quem ativa "reduzir movimento" no sistema não vê animação.
- Confirmações discretas: ao comentar ou escolher o time, o resultado aparece na própria tela, sem janela de alerta. A exclusão pede confirmação.
- Dourado reservado para ação principal e seleção ativa.

## Não alterado, com o motivo

- **Aparência escura automática** (`color.md`): o site não acompanha o modo claro ou escuro do sistema. Exigiria um segundo tema completo; fica como evolução.
- **Pronomes possessivos** (`writing.md`): "Meu perfil" e "Minha atividade" poderiam ser "Perfil" e "Atividade". É o padrão usual em sites em português e os nomes já estão na documentação; mantidos.
- **Convenções de iPhone e Mac** (barra de abas, barra de menus, Liquid Glass): não se aplicam a um site.
