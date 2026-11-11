# Verificação da edição revisada

Validação realizada em 26 de setembro de 2026, em ambiente local isolado, com PHP 8.3.6, MariaDB 10.11 e Chromium. O banco de testes foi importado do SQL que acompanha o projeto. As verificações HTTP também foram executadas com o modo SQL `ONLY_FULL_GROUP_BY` habilitado.

## Resultados

| Verificação | Resultado |
| --- | --- |
| Sintaxe dos 34 arquivos PHP | Sem erros |
| 21 verificações de regras em `tests/regras.php` | Aprovadas |
| 34 acessos HTTP a páginas e variações de consulta | Respostas esperadas, sem erros PHP exibidos |
| Login administrativo de demonstração | Aprovado |
| Cadastro e login de leitor | Aprovados |
| Edição de perfil | Aprovada |
| Acesso administrativo por leitor comum | Redirecionado para login |
| POST administrativo sem CSRF | Rejeitado com HTTP 419 |
| Jogo finalizado sem placar | Mensagem de validação exibida |
| Antiga recuperação administrativa pelo navegador | Endpoint ausente, HTTP 404 |
| Ferramenta local de administrador | Conta criada; hash e nível verificados |
| Navegação no Chromium | Nenhum erro JavaScript ou falha de carregamento observados no roteiro |
| Menu público e menu administrativo no celular | Abertura verificada |
| Largura de 390 px em sete páginas públicas | Sem transbordamento horizontal da página |
| Inspeção visual em desktop e celular | Página inicial, estatísticas e painel conferidos; contrastes ajustados |

## Regras verificadas automaticamente

1. Exigir dois placares para finalizar.
2. Rejeitar partida de uma equipe contra ela mesma.
3. Rejeitar placar negativo.
4. Rejeitar data inexistente.
5. Validar o status da partida.
6. Atualizar pontos e gols da classificação ao salvar.
7. Rejeitar atleta de equipe externa à partida.
8. Rejeitar gols acima do placar.
9. Contabilizar gol contra no placar do adversário.
10. Excluir gol contra da artilharia do autor.
11. Impedir redução do placar abaixo dos gols registrados.
12. Impedir reabertura de partida que possui eventos.
13–15. Excluir gols, assistências e cartões vinculados quando a partida é excluída.
16. Recalcular pontos após exclusão.
17. Remover HTML ativo preservando formatação editorial permitida.
18–20. Conferir a matriz de permissões de editor, moderador e super.
21. Manter o mesmo resultado em recálculos repetidos.

## Roteiro do navegador

Desktop: 1440 × 1000. Celular: 390 × 844. Foram abertas página inicial, notícias, classificação, jogos, equipes, perfil de equipe e estatísticas; em seguida, o login administrativo, a tela de usuários e a classificação administrativa. O script conferiu erros JavaScript, respostas HTTP de recursos e largura da página. Foram capturadas prévias para inspeção visual.

## Limites da validação

Os testes confirmam os cenários descritos. Não substituem teste de carga, auditoria de segurança, avaliação formal de acessibilidade ou teste em todas as versões de PHP, navegadores e aparelhos. O Apache/XAMPP do computador do aluno deve ser conferido após instalar, principalmente a conexão com banco e as permissões para upload. Regras `.htaccess` são destinadas ao Apache; o servidor PHP usado nas verificações não as interpreta.

As prévias estão em `docs/previas`. O relatório documenta testes efetivamente executados; não garante ausência de outros defeitos.

## Correção de login e avatar — 27/09/2026

A migração foi testada em uma cópia isolada do SQL original enviado, que continha o hash defeituoso da conta de demonstração. O teste `tests/login-legado.php` executou nove verificações: reprodução do erro; correção do hash conhecido; senha padrão válida após correção; rejeição de senha errada; migração sem efeito na segunda execução; preservação de senha personalizada; rejeição da senha padrão após personalização; manutenção do bloqueio de conta inativa; preservação de contas de outros e-mails. Todas passaram.

No navegador, foram conferidos o login administrativo sem JavaScript, a seleção Administrador mantida após tentativa incorreta, o menu do avatar, links de perfil, fechamento por Escape/clique externo, foto existente carregada no cabeçalho e posicionamento do menu em 1440 e 390 pixels. Também foi testada a entrada como administrador quando já existe uma sessão de leitor. Nenhum erro JavaScript foi observado nesses fluxos.

Prévia do novo menu em `docs/previas/menu-perfil-desktop.png` e `docs/previas/menu-perfil-celular.png`. As imagens desta correção usam o banco antigo para demonstrar a compatibilidade da atualização.

## Comentários e time favorito — 27/09/2026

Validação local com PHP 8.3.6, MariaDB 10.11 e Chromium, incluindo a aplicação em subpasta `/PrincesCupNews/`.

| Verificação | Resultado |
| --- | --- |
| 25 verificações de `tests/comunidade.php` | Aprovadas; dados temporários revertidos por transação |
| 22 verificações HTTP de participação | Aprovadas |
| Cadastro real seguido de login | Retornou à equipe escolhida antes do cadastro |
| POST sem login; conta desativada com sessão aberta | Acesso bloqueado no servidor |
| CSRF de comentário e moderação | Rejeitado com HTTP 419 quando ausente |
| Comentário pendente | Visível apenas ao autor e à equipe administrativa |
| Aprovação e rejeição | Conteúdo publicado e retirado conforme decisão |
| Texto contendo `<script>` | Exibido como texto, sem execução, no portal e painel |
| Exclusão de comentário de outra conta | Impedida |
| Favorito: escolha, troca, persistência e remoção | Funcionando, sem afetar outras contas |
| Destino pós-login externo | Substituído por página interna segura |
| Migração em banco legado sem as duas tabelas | Tabelas criadas; conteúdo de oito tabelas de dados preservado integralmente |
| Migração executada duas vezes | Concluída, sem perda de cadastros |
| Navegador: login, comentário, favorito e aprovação | Fluxo completo concluído; moderação também sem JavaScript |
| Layout de notícia, perfil e moderação a 390 px | Sem transbordamento horizontal após ajuste da notícia |

Para repetir os testes de regras em um banco de desenvolvimento atualizado:

```bat
C:\xampp\php\php.exe tests\comunidade.php
```

As prévias adicionais estão em `docs/previas`. O atalho de atualização para Windows foi preparado para XAMPP; a migração PHP equivalente foi executada no ambiente Linux de testes. A instalação no computador do aluno ainda precisa ser realizada.

## Cinco melhorias: personalização, atividade, partidas, recuperação e visual

Validação em 27/09/2026, com PHP 8.3.6, MariaDB 10.11 e Chromium. A aplicação também foi exercitada na subpasta `/PrincesCupNews/`, como na instalação XAMPP.

| Verificação | Resultado |
| --- | --- |
| 12 verificações de `tests/recuperacao.php` | Aprovadas: validade, expiração, uso único, senha, conta inativa e revogação de tokens |
| 30 verificações HTTP das novas funções | Aprovadas, com checagem de avisos/erros PHP nas respostas |
| 21 regras anteriores de campeonato | Aprovadas novamente |
| 25 regras anteriores de comunidade | Aprovadas novamente |
| Recuperação completa por SMTP | Link entregue a servidor local com TLS e certificado validado; senha trocada pelo formulário |
| Recuperação de leitor e administrador | Ambas concluídas; logins antigos invalidados |
| E-mail inexistente/inativo e limitação de pedidos | Resposta genérica; sem entrega indevida; quarto pedido por conta bloqueado |
| SMTP ausente | Formulário informa indisponibilidade, sem simular envio |
| SMTP com falha | Token novo removido e erro interno genérico |
| Alteração pelo perfil | Sessão atual preservada e outra sessão revogada |
| Minha atividade | Conta isolada, três filtros e paginação de dez registros |
| Ficha de partida | Resultado e eventos reais; partida futura sem placar inventado; ID inexistente retorna 404 |
| Atualização repetida | Novas tabelas adicionadas sem repetir ou apagar cadastros |
| Chromium | Início personalizado, filtros, ficha, menu e seis páginas em largura de 390 px sem transbordamento horizontal |
| Inspeção visual | Início em desktop, atividade e ficha no celular conferidos; prévias incluídas |

O teste de SMTP usou um servidor local de captura com TLS. Não enviou mensagens a destinatários externos e não valida a entrega na caixa de entrada do provedor do aluno. O envio real depende da configuração em `docs/CONFIGURAR_EMAIL.md`. Os novos testes de recuperação podem ser repetidos em um banco de desenvolvimento atualizado com `php tests/recuperacao.php`; criam uma conta temporária e a removem ao terminar.


## Ajustes de Minha torcida e senha — 28/09/2026

- 13 verificações transacionais em `tests/torcida.php`: equipe mandante/visitante, partida de outra equipe, ordem de datas, troca do favorito, situações excluídas, pendências passadas, adversário inativo e desempate por ID. Aprovadas; dados temporários revertidos.
- 12 verificações HTTP do perfil: remoção do campo antigo, senha nova sem senha atual, confirmação divergente, limites de tamanho, campos vazios preservando senha, CSRF, bloqueio de visitante, login com a nova senha e revogação de outra sessão. Aprovadas.
- Chromium: início e perfil mostraram o mesmo agendamento e o aviso de horário passado; formulário com dois campos, sem transbordamento a 390 px. Nenhum erro JavaScript observado.
- Prévia do formulário em desktop e celular e do agendamento pendente incluídas em `docs/previas`.

Esses ajustes não exigem nova tabela ou migração sobre a edição Melhorias Completas. O banco local do aluno não foi acessado; a reprodução usou partidas criadas no ambiente de testes.


## Classificação, estatísticas, equipes e busca — 28/09/2026

Verificação com PHP/MariaDB e Chromium, em 1440 px e 390 px:

- Link da classificação abriu a equipe correta e a seção de características com nome, sigla, cidade, fundação e cores.
- Total de assistências, quantidades e IDs das partidas de cada registro exibido comparados com consultas ao banco de testes: correspondentes.
- Ícones vetoriais de bola e chuteira presentes, sem requisições a serviços externos.
- Busca: botão de limpar aparece apenas com texto; limpa sem enviar, devolve o foco ao campo; o envio preserva o termo na página de resultados. Desktop e celular conferidos.
- Cores calculadas de X e Buscar iguais; dourado das estatísticas da classificação igual ao dos pontos; V/E/D conferidos nas novas cores.
- Classificação e estatísticas sem transbordamento horizontal a 390 px. Sem erros PHP ou JavaScript no roteiro.
- Inspeção visual das prévias, incluindo tabela de classificação, estatísticas e busca.

Os dados reais do computador do aluno não foram acessados. Assistências antigas sem partida vinculada ou em jogos não finalizados continuam fora das estatísticas públicas, conforme a regra existente. Nenhuma migração de banco é necessária para esta edição.


## Clareza da navegação — 29/09/2026

Verificação em Chromium nas larguras de 1440, 1024 e 390 px: início, classificação, jogos, estatísticas e times sem transbordamento horizontal, erros PHP ou erros JavaScript. Conferidos abertura da explicação da classificação, cartões no celular, tabela no computador, acesso ao time pelo cartão e navegação pelo menu do celular. Arquivos PHP verificados com php -l. Trata-se de conferência técnica; uma avaliação com usuários reais pode complementar a validação do TCC.


## Cadastro conjunto de gols e assistências — 05/10/2026

- `tests/sumula.php`: gravação conjunta dos dois times, pênalti e gol contra, assistência, reenvio de versão antiga, preservação de IDs sem alterações, limite do placar, validação de assistências, formulário incompleto, número negativo, exclusão por zero, correção sem perder tipos especiais, jogador inativo com histórico, início da partida agendada, atualização de placar ao vivo, gol contra ao vivo, correção durante o jogo, encerramento na mesma operação e preservação de gols oficiais sem autor. Dados de teste revertidos em transação.
- Mantidas e executadas as 21 verificações de `tests/regras.php`.
- Chromium em 1440 e 390 px: bloqueio de visitante, acesso do moderador, início de partida agendada, botões +/−, salvamento de gols e assistências ao vivo, atualização automática da ficha pública e da lista de jogos, busca por jogador, persistência dos valores, rejeição de excesso sem alterar banco, correção, encerramento, acesso a cartões e rejeição de POST sem CSRF.
- Não houve transbordamento horizontal nem erro JavaScript nos fluxos conferidos. Sintaxe PHP validada.
