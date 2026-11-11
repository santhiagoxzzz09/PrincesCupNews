# Documentação técnica — Princes Cup News

Este documento descreve o sistema entregue. É material de apoio à apresentação, não uma monografia formatada conforme as exigências da escola.

## Problema e proposta

Resultados, calendário, notícias e estatísticas de uma competição local podem ficar dispersos em mensagens e redes sociais. O Princes Cup News reúne essas informações em um portal e oferece um painel para a organização atualizar o conteúdo sem editar arquivos de código.

**Objetivo geral:** desenvolver uma aplicação web para divulgar e gerenciar uma competição esportiva, com dados relacionados e classificação calculada a partir dos resultados.

**Objetivos específicos:** publicar notícias; consultar equipes e atletas; organizar partidas; calcular classificação; registrar gols, assistências e cartões; oferecer acesso administrativo com permissões; adaptar a interface a telas pequenas.

**Públicos:** visitantes e torcedores, leitores cadastrados, editores de conteúdo e organizadores do campeonato.

## Escopo e requisitos funcionais

| Código | Requisito implementado |
| --- | --- |
| RF01 | Listar notícias publicadas, buscar, filtrar por categoria e paginar |
| RF02 | Mostrar conteúdo completo da notícia e matérias relacionadas |
| RF03 | Exibir calendário por rodada, local, data, placar e status |
| RF04 | Calcular classificação por resultados finalizados |
| RF05 | Mostrar equipes, elenco e perfis dos atletas |
| RF06 | Registrar e exibir gols, assistências e cartões |
| RF07 | Cadastrar leitor, autenticar e editar nome, avatar e senha |
| RF08 | Gerenciar notícias no painel conforme o nível de acesso |
| RF09 | Gerenciar equipes, atletas, partidas e eventos esportivos |
| RF10 | Bloquear, ativar e excluir leitores com perfil super |
| RF11 | Criar ou recuperar administrador por ferramenta local de terminal |

## Requisitos não funcionais e decisões

| Tema | Implementação |
| --- | --- |
| Integridade | Chaves estrangeiras; validação no servidor; transações nas alterações de jogos e no recálculo |
| Autenticação | Senhas com Bcrypt; troca do identificador de sessão no login |
| Autorização | Conferência do administrador ativo e do nível em cada acesso ao painel |
| Formulários | Token CSRF validado antes das alterações |
| Conteúdo | Escape de textos e sanitização do HTML editorial com lista de tags permitidas |
| Imagens | Validação de MIME, limite de tamanho e nomes gerados pelo servidor |
| Responsividade | Grades e pontos de adaptação para desktop e celular |
| Acessibilidade | Foco visível, link para pular ao conteúdo, textos maiores e respeito à preferência de movimento reduzido |
| Operação local | Bibliotecas visuais incluídas, sem dependência de CDN |

Não há alegação de auditoria completa de segurança nem certificação de acessibilidade.

## Arquitetura

O navegador faz uma requisição a uma página PHP. A página consulta o banco por PDO, prepara os dados e renderiza HTML com componentes compartilhados. Formulários enviam POST; o servidor autentica, autoriza, verifica CSRF e valida os dados. Ao salvar uma partida, a camada de regras atualiza o resultado e recalcula a classificação dentro da mesma transação.

O projeto usa PHP sem framework. Existem consultas e HTML nas páginas; as regras esportivas foram separadas em `includes/competition.php`. Cabeçalho, rodapé e navegação ficam em componentes compartilhados. A organização não deve ser apresentada como uma arquitetura MVC completa.

## Modelo de dados

| Tabela | Finalidade | Relações principais |
| --- | --- | --- |
| administradores | Contas e níveis do painel | Um administrador publica várias notícias |
| usuarios | Contas de leitores | Independente das contas administrativas |
| times | Equipes e identidade visual | Uma equipe possui vários jogadores e uma classificação |
| jogadores | Atletas, posição e equipe atual | Cada atleta pertence a uma equipe |
| jogos | Rodada, equipes, data, placares e status | Duas referências a times: casa e visitante |
| classificacao | Dados derivados dos resultados | Uma linha por equipe; `time_id` único |
| noticias | Publicações, categoria e destaque | Referência ao administrador autor |
| artilheiros | Quantidade e tipo de gols por atleta/partida | Referências a jogador, equipe e jogo |
| assistencias | Quantidade de assistências | Referências a jogador, equipe e jogo |
| cartoes | Tipo e minuto de cartão | Referências a jogador, equipe e jogo |

```mermaid
erDiagram
    ADMINISTRADORES ||--o{ NOTICIAS : publica
    TIMES ||--o{ JOGADORES : possui
    TIMES ||--|| CLASSIFICACAO : resume
    TIMES ||--o{ JOGOS : participa
    JOGADORES ||--o{ ARTILHEIROS : registra
    JOGADORES ||--o{ ASSISTENCIAS : registra
    JOGADORES ||--o{ CARTOES : recebe
    JOGOS ||--o{ ARTILHEIROS : contem
    JOGOS ||--o{ ASSISTENCIAS : contem
    JOGOS ||--o{ CARTOES : contem
```

No diagrama, “participa” resume as duas chaves estrangeiras de jogos: casa e visitante. Eventos também guardam a equipe do momento do registro. Na atualização de bancos antigos, eventos sem jogo são preservados para revisão, mas excluídos dos rankings.

## Casos de uso principais

| Ator | Ação | Resultado |
| --- | --- | --- |
| Visitante | Buscar notícia | Lista de publicações correspondentes, ou estado vazio |
| Visitante | Abrir equipe | Escudo, posição, elenco e partidas |
| Leitor | Atualizar perfil | Nome e avatar alterados; senha exige nova senha e confirmação em sessão autenticada |
| Editor | Publicar notícia | Conteúdo validado e disponibilizado no portal |
| Moderador | Encerrar partida | Placar salvo; classificação recalculada |
| Moderador | Registrar gol | Atleta e partida em andamento ou finalizada validados; limite conferido com o placar |
| Moderador | Excluir partida | Eventos vinculados removidos e classificação recalculada |
| Super | Bloquear leitor | Login futuro impedido e perfil exige conta ativa |

## Regras esportivas

A vitória rende três pontos, o empate um e a derrota zero. O aproveitamento é `pontos / (jogos × 3) × 100`. O saldo é `gols pró − gols contra`. A tabela ordena pontos, saldo, gols marcados e ID de equipe. O último critério é uma decisão técnica para ordenar empates completos, e deve ser adaptado ao regulamento oficial.

A classificação não admite edição direta. As correções devem ocorrer na partida de origem. Eventos individuais só podem ser registrados depois que a partida é iniciada e ficam consolidados quando ela é finalizada. A soma de gols atribuídos à equipe, incluindo gols contra do adversário, não pode exceder o placar. Gols contra não contam para o ranking individual do autor.

## Trabalhos futuros

Separação de temporadas; penalidades de pontos com justificativa; chaveamento de mata-mata; relatórios exportáveis; histórico de alterações administrativas; notificações; favoritos de leitores; recuperação de senha por e-mail; limitação de tentativas de login e avaliação de acessibilidade com usuários.

## Dados e autoria

A edição preserva a identidade e as imagens do material fornecido. Os elencos e escudos adicionais são exemplos de demonstração. Valide nomes, datas, resultados e direitos de uso das imagens antes de apresentar o portal como cobertura oficial. Na monografia, descreva as ferramentas efetivamente utilizadas no desenvolvimento e as contribuições de cada integrante conforme as regras da instituição.


## Novo requisito: participação autenticada

O cadastro agora oferece duas funções exclusivas: comentar notícias e personalizar o perfil com um time favorito. O conteúdo informativo permanece público. Isso permite justificar a autenticação por necessidade funcional e demonstrar a separação entre visitante, leitor e administrador.

- RF: leitor ativo cadastrado envia comentários de 3 a 1.000 caracteres em notícias publicadas.
- RF: equipe administrativa aprova, rejeita ou devolve comentários para análise; somente aprovados são públicos.
- RF: leitor acompanha seus dez envios recentes ainda não publicados naquela notícia e pode excluir seus próprios comentários.
- RF: leitor seleciona, troca ou remove um único time favorito; o perfil mostra posição e próximo jogo futuro agendado; se não houver partida futura, informa o agendamento passado mais recente ainda pendente.
- RN: comentários de contas inativas não aparecem publicamente. A sessão de uma conta desativada não autoriza novas ações.
- RN: envios de comentários têm intervalo mínimo de 30 segundos por conta; exclusão da conta remove comentários e favorito.
- Segurança: identidade vem da sessão, comandos SQL parametrizados, CSRF em formulários e texto escapado na saída. O destino pós-login aceita apenas páginas conhecidas do portal.
- Modelo de dados: usuarios 1:N comentarios, noticias 1:N comentarios; usuarios 1:0..1 favoritos e times 1:N favoritos. Chaves estrangeiras mantêm os vínculos.

Limites atuais: não há notificações automáticas de moderação; a moderação é manual. A recuperação de senha por e-mail foi adicionada na edição seguinte e requer SMTP configurado. O intervalo entre envios é uma proteção básica para o protótipo, não substitui uma solução de limitação de tráfego para produção.


## Personalização, histórico e recuperação

- RF: página inicial personalizada para o leitor, com dados reais do time favorito e atalhos para partidas e atividade.
- RF: leitor consulta todos os seus comentários com filtros de situação e dez registros por página, inclusive quando a notícia deixou de ser publicada.
- RF: visitante consulta ficha de partida; estatísticas são exibidas apenas em jogos finalizados. Gols contra são identificados como a favor do adversário. Não há minutos inventados para gols e assistências.
- RF: leitor ou administrador solicita recuperação por e-mail, redefine a senha com um código único de seis dígitos válido por 10 minutos e faz novo login.
- RN: recuperação não muda nível nem estado de ativação. A redefinição invalida outras sessões e outros links da conta.
- Modelo: `recuperacoes_senha` relaciona tipo/ID da conta, hash do token, vínculo à senha vigente e datas; `limites_recuperacao` guarda contagens temporárias por chave derivada do IP ou e-mail/tipo.
- Interface: navegação por teclado, estados vazios com ações, layout responsivo e respeito à preferência de movimento reduzido.

Não há cronologia completa dos lances: o banco atual guarda quantidades de gols/assistências e minuto opcional dos cartões. A ficha mostra exatamente os registros disponíveis. O SMTP precisa ser configurado antes da demonstração de recuperação.
