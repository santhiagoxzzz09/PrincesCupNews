# Alterações desta edição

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
