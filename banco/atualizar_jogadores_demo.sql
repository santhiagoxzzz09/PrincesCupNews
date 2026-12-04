-- Princes Cup News — dá nomes e números diferentes aos jogadores de demonstração.
-- Use se o banco já foi importado antes: phpMyAdmin > princes_cup > SQL > colar e executar.
-- Só altera os jogadores de exemplo; gols e assistências continuam ligados aos mesmos jogadores.

UPDATE jogadores SET nome='Vinícius Prado', apelido='Vini', numero=4, posicao='Zagueiro' WHERE time_id=1 AND nome='Pedro Ribeiro';
UPDATE jogadores SET nome='Renan Duarte', apelido='Renan', numero=8, posicao='Volante' WHERE time_id=1 AND nome='Gabriel Ribeiro';
UPDATE jogadores SET nome='Caio Henrique', apelido='Caio', numero=3, posicao='Zagueiro' WHERE time_id=2 AND nome='Pedro Oliveira';
UPDATE jogadores SET nome='Douglas Neves', apelido='Doug', numero=6, posicao='Lateral' WHERE time_id=2 AND nome='Gabriel Oliveira';
UPDATE jogadores SET nome='Wesley Moura', apelido='Wesley', numero=11, posicao='Atacante' WHERE time_id=2 AND nome='Matheus Oliveira';
UPDATE jogadores SET nome='Eduardo Pacheco', apelido='Dudu', numero=4, posicao='Zagueiro' WHERE time_id=3 AND nome='Pedro Santos';
UPDATE jogadores SET nome='Henrique Lopes', apelido='Rique', numero=8, posicao='Volante' WHERE time_id=3 AND nome='Gabriel Santos';
UPDATE jogadores SET nome='Kauã Fernandes', apelido='Kauã', numero=10, posicao='Meia' WHERE time_id=3 AND nome='Matheus Santos';
UPDATE jogadores SET nome='Otávio Cardoso', apelido='Otávio', numero=3, posicao='Zagueiro' WHERE time_id=4 AND nome='Pedro Ferreira';
UPDATE jogadores SET nome='Samuel Vieira', apelido='Samuca', numero=5, posicao='Volante' WHERE time_id=4 AND nome='Gabriel Ferreira';
UPDATE jogadores SET nome='Nícolas Araújo', apelido='Nico', numero=10, posicao='Meia' WHERE time_id=4 AND nome='Matheus Ferreira';
UPDATE jogadores SET nome='Yuri Martins', apelido='Yuri', numero=11, posicao='Atacante' WHERE time_id=4 AND nome='João Ferreira';
UPDATE jogadores SET nome='Fábio Teixeira', apelido='Fabinho', numero=1, posicao='Goleiro' WHERE time_id=5 AND nome='Pedro Barbosa';
UPDATE jogadores SET nome='Alan Correia', apelido='Alan', numero=4, posicao='Zagueiro' WHERE time_id=5 AND nome='Gabriel Barbosa';
UPDATE jogadores SET nome='Murilo Castro', apelido='Murilo', numero=6, posicao='Lateral' WHERE time_id=5 AND nome='Matheus Barbosa';
UPDATE jogadores SET nome='Everton Dias', apelido='Everton', numero=8, posicao='Volante' WHERE time_id=5 AND nome='João Barbosa';
UPDATE jogadores SET nome='Juliano Brito', apelido='Juju', numero=10, posicao='Meia' WHERE time_id=5 AND nome='Diego Barbosa';
UPDATE jogadores SET nome='Ricardo Nunes', apelido='Ricardinho', numero=9, posicao='Atacante' WHERE time_id=5 AND nome='Gustavo Barbosa';
UPDATE jogadores SET nome='Thiago Moreira', apelido='Thiaguinho', numero=1, posicao='Goleiro' WHERE time_id=6 AND nome='Pedro Almeida';
UPDATE jogadores SET nome='Leandro Pires', apelido='Leandro', numero=3, posicao='Zagueiro' WHERE time_id=6 AND nome='Gabriel Almeida';
UPDATE jogadores SET nome='Arthur Campos', apelido='Arthur', numero=2, posicao='Lateral' WHERE time_id=6 AND nome='Matheus Almeida';
UPDATE jogadores SET nome='Davi Rezende', apelido='Davi', numero=5, posicao='Volante' WHERE time_id=6 AND nome='João Almeida';
UPDATE jogadores SET nome='Emanuel Cunha', apelido='Manu', numero=10, posicao='Meia' WHERE time_id=6 AND nome='Diego Almeida';
UPDATE jogadores SET nome='Robson Farias', apelido='Robinho', numero=9, posicao='Atacante' WHERE time_id=6 AND nome='Gustavo Almeida';
UPDATE jogadores SET nome='Márcio Antunes', apelido='Márcio', numero=12, posicao='Goleiro' WHERE time_id=7 AND nome='Pedro Pereira';
UPDATE jogadores SET nome='Fernando Lacerda', apelido='Nando', numero=4, posicao='Zagueiro' WHERE time_id=7 AND nome='Gabriel Pereira';
UPDATE jogadores SET nome='Luan Batista', apelido='Luan', numero=6, posicao='Lateral' WHERE time_id=7 AND nome='Matheus Pereira';
UPDATE jogadores SET nome='Cristian Mota', apelido='Cris', numero=8, posicao='Volante' WHERE time_id=7 AND nome='João Pereira';
UPDATE jogadores SET nome='Heitor Gomes', apelido='Heitor', numero=10, posicao='Meia' WHERE time_id=7 AND nome='Diego Pereira';
UPDATE jogadores SET nome='Willian Sales', apelido='Willian', numero=11, posicao='Atacante' WHERE time_id=7 AND nome='Gustavo Pereira';
UPDATE jogadores SET nome='Jonas Ramos', apelido='Jonas', numero=1, posicao='Goleiro' WHERE time_id=8 AND nome='Pedro Rocha';
UPDATE jogadores SET nome='Alexandre Peixoto', apelido='Alex', numero=3, posicao='Zagueiro' WHERE time_id=8 AND nome='Gabriel Rocha';
UPDATE jogadores SET nome='Breno Siqueira', apelido='Breno', numero=2, posicao='Lateral' WHERE time_id=8 AND nome='Matheus Rocha';
UPDATE jogadores SET nome='Elias Monteiro', apelido='Elias', numero=5, posicao='Volante' WHERE time_id=8 AND nome='João Rocha';
UPDATE jogadores SET nome='Rafael Bittencourt', apelido='Rafinha', numero=10, posicao='Meia' WHERE time_id=8 AND nome='Diego Rocha';
UPDATE jogadores SET nome='Danilo Freire', apelido='Danilo', numero=9, posicao='Atacante' WHERE time_id=8 AND nome='Gustavo Rocha';
