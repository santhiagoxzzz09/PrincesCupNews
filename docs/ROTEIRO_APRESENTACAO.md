# Roteiro sugerido de apresentação

Duração sugerida: 6 a 8 minutos. Use um banco de demonstração separado do banco com dados que você deseja preservar.

1. **Problema e objetivo — 40 segundos.** Explique que o portal reúne notícias, calendário, classificação e estatísticas da Princes Cup.
2. **Página inicial — 50 segundos.** Mostre a identidade, o próximo confronto, notícias e atalhos. Explique que as informações são lidas do banco.
3. **Consulta pública — 1 minuto.** Busque uma notícia, abra uma equipe e um atleta. Mostre a tabela de classificação.
4. **Painel — 1 minuto.** Entre como administrador. Mostre as áreas e explique a divisão de permissões.
5. **Súmula ao vivo e classificação — 1 minuto e meio.** Abra um jogo agendado em **Gols e assistências**, clique em **Iniciar partida**, registre um gol e uma assistência e salve. Abra a ficha pública para mostrar a atualização. Depois use **Salvar e encerrar partida** e abra a classificação para mostrar o efeito.
6. **Validação — 40 segundos.** Tente registrar gols além do placar e mostre a mensagem. Explique que a regra é verificada pelo servidor.
7. **Tecnologias e dados — 1 minuto.** Apresente PHP, PDO, MySQL, HTML, CSS e JavaScript. Mostre como equipe, atleta, jogo e eventos se relacionam.
8. **Limites e evolução — 30 segundos.** Informe que o sistema cobre uma competição e que temporadas, mata-mata e notificações são possibilidades futuras.

## Preparação

- Inicie Apache e MySQL e teste o login antes da apresentação.
- Atualize o calendário pelo painel se os exemplos já estiverem no passado.
- Confira se a notícia de destaque, escudos e dados exibidos são os desejados.
- Tenha um backup para restaurar após a demonstração.
- Abra previamente uma aba do portal e outra do painel.
- Conheça as regras: 3 pontos por vitória, 1 por empate, saldo e desempate.

## Perguntas que você deve conseguir responder

**Por que usar banco de dados?** Para relacionar equipes, atletas, partidas e notícias, preservando os cadastros e permitindo atualizações pelo painel.

**Como a classificação muda?** O servidor percorre partidas finalizadas, soma resultados por equipe e ordena a tabela. A gravação do placar e o recálculo fazem parte da mesma transação.

**Como são protegidas as senhas?** São armazenados hashes Bcrypt, verificados no login. A senha original não é gravada em texto no banco.

**O que acontece se uma partida for excluída?** Seus eventos são excluídos junto com a partida e a classificação é recalculada.

**O site atualiza placares sozinho?** O administrador registra os eventos durante a partida. A ficha pública e a lista de jogos consultam as mudanças automaticamente a cada cinco segundos, sem depender de recarregar a página.

**Os dados são reais?** O pacote contém dados de demonstração, incluindo conteúdo e imagens do projeto original e exemplos adicionais. Confirme quais representam a competição real antes da apresentação.


## Demonstração do valor do cadastro (2 minutos)

1. Abra uma notícia como visitante: leitura livre e convite para comentar.
2. Entre pela própria notícia: o portal retorna à seção de comentários.
3. Envie sua opinião e mostre “Aguardando aprovação”. Em outro navegador sem login, confirme que ela ainda não está pública.
4. Entre no painel administrativo, abra Comentários e aprove. Recarregue a notícia como visitante para ver o resultado.
5. Como leitor, escolha uma equipe favorita. Abra “Meu time favorito” no menu do avatar e mostre posição e próximo jogo.
6. Saia e entre novamente: a preferência continua salva. Explique que o bloqueio de ações também ocorre no servidor.


## Demonstração das cinco melhorias

1. Entre com um leitor e escolha seu favorito. Volte ao início e mostre a posição, o último resultado e o próximo jogo. Clique em “Ver partida”.
2. Na ficha de um jogo finalizado, apresente os gols, assistências e cartões. Abra também uma partida futura e mostre que o placar ainda não foi definido.
3. Abra “Minha atividade” no menu do avatar, alterne os filtros e explique que cada conta vê apenas seus próprios comentários.
4. Com SMTP previamente configurado, saia da conta, solicite recuperação para seu próprio e-mail e conclua a troca. Mostre que o mesmo link não funciona novamente e que a senha anterior deixa de funcionar.
5. Reduza a janela para mostrar a adaptação dos cartões, filtros e placar ao celular. Use Tab para demonstrar o foco dos controles.
