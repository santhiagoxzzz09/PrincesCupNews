# Como registrar os gols (roteiro para a apresentação)

Menu do painel: **Registrar gols**. A tela mostra sempre em que etapa você está:
**1 Escolher a partida → 2 Iniciar → 3 Registrar os gols → 4 Encerrada**.

## Passo a passo

1. **Escolha a partida.** Os jogos aparecem em cartões: *Ao vivo agora*, *Próximos jogos* e *Jogos encerrados*.
2. **Iniciar partida.** O placar vai para 0 × 0, o relógio começa e o jogo aparece como "ao vivo" no portal.
3. **Saiu gol?** Clique no botão dourado **Gol do [time]** embaixo do time que marcou. Abre uma janela com 4 perguntas:
   1. *Como foi o gol?* Jogada normal, Pênalti, Falta ou Gol contra.
   2. *Quem marcou?* Toque no nome (com o número da camisa).
   3. *Quem deu o passe?* Opcional. "Sem assistência" já vem marcado.
   4. *Em que minuto?* Já vem preenchido pelo relógio; ajuste com − e + se precisar.
   
   Clique em **Confirmar gol**. O placar sobe na hora e aparece a confirmação "Gol de Fulano aos X min registrado".
4. **Errou?** Na lista *Gols da partida*, clique na lixeira do gol. O placar volta e a assistência ligada a ele também é removida.
5. **Fim de jogo:** **Encerrar partida**. A classificação é recalculada automaticamente.

## Regras que o sistema confere sozinho

- Só aceita gol depois de iniciar a partida.
- O autor precisa ser do time que marcou. No **gol contra**, a janela mostra os jogadores do time adversário (quem mandou para o próprio gol) e esconde a assistência.
- Ninguém dá assistência para si mesmo, e a assistência precisa ser do mesmo time.
- Minuto entre 0 e 150.
- Se outra aba ou outro celular mudou a partida, o sistema recusa e pede para conferir (evita gol duplicado).
- Jogo encerrado: dá para identificar os autores dos gols, mas sem passar do placar oficial. Para mudar o placar, use **Corrigir o placar oficial**.

## Edição em lote

No fim da página, **Edição em lote** abre a tabela antiga com todos os jogadores e contadores +/−. Serve para lançar uma partida inteira depois que ela terminou.

## Sugestão de roteiro para a banca (2 minutos)

1. Abrir um jogo de *Próximos jogos* → **Iniciar partida**.
2. **Gol do time da casa** → jogada normal, autor, assistência → Confirmar.
3. **Gol do visitante** → *Gol contra* (mostrar que a lista troca de time sozinha).
4. Abrir a página pública do jogo em outra aba e mostrar o placar atualizando.
5. Remover um gol pela lixeira e mostrar o placar corrigido.
6. **Encerrar partida** → abrir a Classificação e mostrar a tabela atualizada.

Testes automáticos: `php tests/lances.php` (17 verificações).
