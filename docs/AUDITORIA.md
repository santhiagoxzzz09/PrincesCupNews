# Auditoria e plano de ação — Princes Cup News

Data: 15/11/2026. Ambiente da auditoria: PHP 8.3 com banco compatível com MySQL, navegador Chromium em 1366 px e 390 px, perfis de visitante, leitor e administrador.

## Resumo

O site já estava bem construído: consultas preparadas em todo o código, proteção CSRF em todos os formulários, senhas com hash, upload de imagem validado e ferramentas administrativas fora do alcance do navegador. A auditoria encontrou 15 pontos de melhoria. Doze foram executados nesta rodada; três ficaram como recomendação, com o motivo.

| Área | Antes | Depois |
| --- | --- | --- |
| Peso das imagens na página inicial | 1.810 KB | 560 KB |
| Maior arquivo carregado | foto PNG de 1.268 KB | 209 KB |
| Descrições diferentes por página (13 páginas) | 2 | 11 |
| Endereço canônico | ausente | em todas as páginas |
| Política de segurança de conteúdo (CSP) | ausente | ativa, com código por requisição |
| Limite de comentários e de cadastros | sem limite | 10 comentários e 5 cadastros a cada 15 min |
| Testes automatizados | 9 arquivos | 9 arquivos, 18 verificações novas, executor único |

## Achados e plano

Prioridade: P1 = resolver antes de publicar; P2 = melhora real para quem usa; P3 = acabamento.

### Segurança

| # | Achado | Prioridade | Ação | Situação |
| --- | --- | --- | --- | --- |
| 1 | A conta `admin@princescup.com` usa a senha `admin123`, que está escrita no README e no SQL. | P1 | Aviso fixo no painel enquanto a conta usar essa senha, com o comando para trocá-la. | Feito |
| 2 | Não havia política de conteúdo (CSP): um script injetado rodaria sem barreira. | P1 | CSP enviada em todas as páginas; scripts embutidos só rodam com o código da requisição (`nonce()`). | Feito |
| 3 | Comentários e cadastro sem limite: um robô poderia criar contas e comentar em massa. | P2 | Limite de 10 comentários por usuário e 5 cadastros por endereço a cada 15 minutos. | Feito |
| 4 | Botão "Copiar link" usava código embutido no HTML (`onclick`) e janela de alerta. | P3 | Passou para `js/main.js`, com confirmação no próprio botão. | Feito |
| 5 | A sessão do administrador não expira por inatividade. | P2 | Encerrar a sessão após um período sem uso. | Não feito: muda o uso diário do painel; precisa da decisão de vocês sobre o tempo. |

### Desempenho

| # | Achado | Prioridade | Ação | Situação |
| --- | --- | --- | --- | --- |
| 6 | Uma foto de notícia de 1,2 MB respondia por 70% do peso da página inicial. | P2 | Imagem reduzida e recomprimida (mesmo nome de arquivo); logotipo e um escudo de 2000 px também. | Feito |
| 7 | CSS em 7 arquivos, cerca de 620 KB sem compactação. | P2 | Compactação e cache no `.htaccess` (rodada anterior). Juntar e enxugar os arquivos fica para depois. | Parcial |
| 8 | Deslocamento de layout ao carregar (CLS). | — | Medido: 0,00 em todas as páginas testadas. Nenhuma ação necessária. | Sem problema |

### Acessibilidade

| # | Achado | Prioridade | Ação | Situação |
| --- | --- | --- | --- | --- |
| 9 | O menu não informava a página atual para leitores de tela. | P2 | `aria-current="page"` no item ativo. | Feito |
| 10 | No rodapé, os títulos pulavam de nível (h3 → h6). | P3 | Títulos do rodapé passaram a h2, com a mesma aparência. | Feito |
| 11 | Cabeçalhos da tabela de classificação sem indicação de coluna. | P3 | `scope="col"` nos 17 cabeçalhos. | Feito |

### Busca e compartilhamento (SEO)

| # | Achado | Prioridade | Ação | Situação |
| --- | --- | --- | --- | --- |
| 12 | Todas as páginas tinham a mesma descrição e nenhuma tinha endereço canônico. | P2 | Descrição própria por página, canônico, dados estruturados na notícia e `noindex` em login, perfil e painel; `robots.txt`. | Feito |

### Uso

| # | Achado | Prioridade | Ação | Situação |
| --- | --- | --- | --- | --- |
| 13 | Notícia inexistente voltava para a lista sem explicar. | P2 | Passa a mostrar a página 404. | Feito |

### Código e manutenção

| # | Achado | Prioridade | Ação | Situação |
| --- | --- | --- | --- | --- |
| 14 | Os testes eram rodados um arquivo por vez. | P3 | `php tests/rodar-todos.php` executa todos e resume o resultado. | Feito |
| 15 | O CSS acumula camadas: `pro.css` e `tema.css` têm 233 `!important` cada, e 5 telas do painel repetem o próprio cabeçalho em vez de usar `admin/includes/layout.php`. | P2 | Consolidar o CSS em menos arquivos e unificar o cabeçalho do painel. | Não feito: é uma refatoração grande, com risco de quebrar telas às vésperas da entrega. |

## O que foi verificado e não precisou de ação

- Consultas ao banco: todas preparadas; as partes montadas em texto usam apenas valores internos.
- Proteção CSRF: presente em todos os arquivos que recebem formulário.
- Conteúdo das notícias: passa por filtro que remove scripts e atributos perigosos.
- Ferramentas em `tools/` e testes em `tests/`: só rodam pelo terminal.
- Mensagens de erro: vão para o log do servidor, não para a tela.
- Rolagem lateral: nenhuma página apresenta, em 1366 px ou 390 px.

## Limites desta auditoria

- As regras do `.htaccess` (cache, compactação, página 404, bloqueio de arquivos) não foram testadas, porque o ambiente usado não roda Apache. Confiram no XAMPP.
- O envio real de e-mail não foi testado; a configuração do projeto estava com dados de exemplo.
- A política de conteúdo foi testada navegando por todas as páginas e pelos fluxos principais (login, cadastro, comentário, comparador de times, cópia de link, súmula) sem erro no console. Telas administrativas menos usadas foram abertas, mas não tiveram todos os botões acionados.
