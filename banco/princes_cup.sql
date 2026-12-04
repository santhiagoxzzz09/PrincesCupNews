-- PRINCES CUP NEWS - Instalação completa com dados de demonstração
-- SOMENTE INSTALAÇÃO NOVA. Banco existente: use tools/atualizar.php.
-- Não apaga bancos existentes. Interrompa a importação se princes_cup já existir.
CREATE DATABASE princes_cup CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE princes_cup;

CREATE TABLE usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    avatar VARCHAR(255) DEFAULT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE administradores (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    nivel ENUM('super','editor','moderador') NOT NULL DEFAULT 'editor',
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    ultimo_acesso DATETIME DEFAULT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE times (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    sigla VARCHAR(10) NOT NULL,
    escudo VARCHAR(255) DEFAULT NULL,
    cidade VARCHAR(100) DEFAULT NULL,
    fundacao YEAR DEFAULT NULL,
    cor_primaria VARCHAR(7) DEFAULT '#000000',
    cor_secundaria VARCHAR(7) DEFAULT '#FFFFFF',
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE jogadores (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    time_id INT UNSIGNED NOT NULL,
    nome VARCHAR(100) NOT NULL,
    apelido VARCHAR(60) DEFAULT NULL,
    numero TINYINT UNSIGNED DEFAULT NULL,
    posicao ENUM('Goleiro','Zagueiro','Lateral','Volante','Meia','Atacante') NOT NULL DEFAULT 'Atacante',
    foto VARCHAR(255) DEFAULT NULL,
    nascimento DATE DEFAULT NULL,
    naturalidade VARCHAR(100) DEFAULT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_jogadores_time FOREIGN KEY (time_id) REFERENCES times(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE jogos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rodada TINYINT UNSIGNED NOT NULL DEFAULT 1,
    time_casa_id INT UNSIGNED NOT NULL,
    time_fora_id INT UNSIGNED NOT NULL,
    data_hora DATETIME NOT NULL,
    local VARCHAR(150) DEFAULT NULL,
    gols_casa TINYINT UNSIGNED DEFAULT NULL,
    gols_fora TINYINT UNSIGNED DEFAULT NULL,
    status ENUM('agendado','em_andamento','finalizado','adiado','cancelado') NOT NULL DEFAULT 'agendado',
    inicio_em DATETIME DEFAULT NULL,
    fim_em DATETIME DEFAULT NULL,
    intervalo_em DATETIME DEFAULT NULL,
    segundo_tempo_em DATETIME DEFAULT NULL,
    observacoes TEXT DEFAULT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_jogos_time_casa FOREIGN KEY (time_casa_id) REFERENCES times(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_jogos_time_fora FOREIGN KEY (time_fora_id) REFERENCES times(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE classificacao (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    time_id INT UNSIGNED NOT NULL UNIQUE,
    posicao TINYINT UNSIGNED NOT NULL DEFAULT 1,
    jogos TINYINT UNSIGNED NOT NULL DEFAULT 0,
    vitorias TINYINT UNSIGNED NOT NULL DEFAULT 0,
    empates TINYINT UNSIGNED NOT NULL DEFAULT 0,
    derrotas TINYINT UNSIGNED NOT NULL DEFAULT 0,
    gols_pro TINYINT UNSIGNED NOT NULL DEFAULT 0,
    gols_contra TINYINT UNSIGNED NOT NULL DEFAULT 0,
    saldo_gols SMALLINT NOT NULL DEFAULT 0,
    pontos TINYINT UNSIGNED NOT NULL DEFAULT 0,
    aproveitamento DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_classificacao_time FOREIGN KEY (time_id) REFERENCES times(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE noticias (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id INT UNSIGNED NOT NULL,
    titulo VARCHAR(250) NOT NULL,
    slug VARCHAR(260) NOT NULL UNIQUE,
    subtitulo VARCHAR(300) DEFAULT NULL,
    conteudo LONGTEXT NOT NULL,
    imagem VARCHAR(255) DEFAULT NULL,
    categoria ENUM('geral','resultado','entrevista','transferencia','curiosidade') NOT NULL DEFAULT 'geral',
    destaque TINYINT(1) NOT NULL DEFAULT 0,
    publicada TINYINT(1) NOT NULL DEFAULT 1,
    visualizacoes INT UNSIGNED NOT NULL DEFAULT 0,
    publicado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_noticias_admin FOREIGN KEY (admin_id) REFERENCES administradores(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE artilheiros (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    jogador_id INT UNSIGNED NOT NULL,
    time_id INT UNSIGNED NOT NULL,
    jogo_id INT UNSIGNED DEFAULT NULL,
    gols TINYINT UNSIGNED NOT NULL DEFAULT 1,
    tipo ENUM('normal','penalti','falta','contra') NOT NULL DEFAULT 'normal',
    minuto TINYINT UNSIGNED DEFAULT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_artilheiros_jogador FOREIGN KEY (jogador_id) REFERENCES jogadores(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_artilheiros_time FOREIGN KEY (time_id) REFERENCES times(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_artilheiros_jogo FOREIGN KEY (jogo_id) REFERENCES jogos(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE assistencias (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    jogador_id INT UNSIGNED NOT NULL,
    time_id INT UNSIGNED NOT NULL,
    jogo_id INT UNSIGNED DEFAULT NULL,
    quantidade TINYINT UNSIGNED NOT NULL DEFAULT 1,
    minuto TINYINT UNSIGNED DEFAULT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_assistencias_jogador FOREIGN KEY (jogador_id) REFERENCES jogadores(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_assistencias_time FOREIGN KEY (time_id) REFERENCES times(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_assistencias_jogo FOREIGN KEY (jogo_id) REFERENCES jogos(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cartoes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    jogador_id INT UNSIGNED NOT NULL,
    time_id INT UNSIGNED NOT NULL,
    jogo_id INT UNSIGNED DEFAULT NULL,
    tipo ENUM('amarelo','vermelho','amarelo_vermelho') NOT NULL,
    minuto TINYINT UNSIGNED DEFAULT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_cartoes_jogador FOREIGN KEY (jogador_id) REFERENCES jogadores(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_cartoes_time FOREIGN KEY (time_id) REFERENCES times(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_cartoes_jogo FOREIGN KEY (jogo_id) REFERENCES jogos(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Índices
CREATE INDEX idx_jogos_rodada ON jogos(rodada);
CREATE INDEX idx_jogos_status ON jogos(status);
CREATE INDEX idx_jogos_data ON jogos(data_hora);
CREATE INDEX idx_noticias_pub ON noticias(publicada, publicado_em DESC);
CREATE INDEX idx_noticias_dest ON noticias(destaque);
CREATE INDEX idx_noticias_cat ON noticias(categoria);

-- Admin padrão: senha admin123
INSERT INTO administradores (nome, email, senha, nivel) VALUES
('Administrador', 'admin@princescup.com', '$2y$12$g2bYkoWbiiUTnrwaVlYBMemxBvt2nMc6N3WIPFF1loSpmU/ThDe1G', 'super');

-- Times
INSERT INTO times (nome, sigla, escudo, cidade, fundacao, cor_primaria, cor_secundaria) VALUES
('Sport Club Lusa','LUS','img_6a7f673f769e48.68817648.png','Londrina',2024,'#7B1422','#0F5132'),
('Real Sporting CF','RSC','img_6a7f69a3a85229.41129342.png','Londrina',2024,'#4C1D95','#84CC16'),
('Umdaja FC','UMD','img_6a7f731763f322.78884525.png','Londrina',2024,'#111827','#E11D48'),
('Atlético Príncipe','APR','escudo-demo-apr.svg','Londrina',2024,'#0F172A','#38BDF8'),
('Kings do Norte','KIN','escudo-demo-kin.svg','Londrina',2024,'#172554','#FACC15'),
('União da Vila','UDV','escudo-demo-udv.svg','Londrina',2024,'#14532D','#FFFFFF'),
('Imperial FC','IMP','escudo-demo-imp.svg','Londrina',2024,'#581C87','#F5D0FE'),
('Estrelas da Quadra','EST','escudo-demo-est.svg','Londrina',2024,'#7F1D1D','#FDE68A');

-- Classificação inicial
INSERT INTO classificacao (time_id, posicao) VALUES (1,1),(2,2),(3,3),(4,4),(5,5),(6,6),(7,7),(8,8);

-- Notícias
INSERT INTO noticias (admin_id, titulo, slug, subtitulo, conteudo, imagem, categoria, destaque, visualizacoes) VALUES
(1,'Sport Club Lusa estreia com goleada e assume a liderança','sport-club-lusa-estreia-com-goleada','Equipe foi dominante do início ao fim e venceu por 7 a 1','<p>O Sport Club Lusa começou a Princes Cup em grande estilo. Com intensidade, pressão alta e muita eficiência no ataque, a equipe construiu uma vitória convincente por 7 a 1.</p><p>O resultado coloca a Lusa na liderança e aumenta a expectativa para a próxima rodada.</p>','img_6a7f6ef726e4a9.15432636.png','resultado',1,284),
(1,'Princes Cup abre nova temporada com festa e arquibancada cheia','princes-cup-abre-nova-temporada','Cerimônia de abertura reuniu atletas, comissões e torcedores','<p>A nova temporada da Princes Cup foi oficialmente aberta. A cerimônia apresentou as oito equipes participantes e reforçou a proposta de unir competição, entretenimento e comunidade.</p><p>Todos os jogos, resultados e estatísticas poderão ser acompanhados pelo portal oficial.</p>','img_6a7f737aa08ff0.12288733.jpg','geral',1,196),
(1,'Real Sporting promete reação depois da primeira rodada','real-sporting-promete-reacao','Comissão técnica trabalha para corrigir os erros da estreia','<p>Depois do resultado adverso na abertura, o Real Sporting voltou aos treinamentos com foco total na recuperação.</p><p>O grupo destacou a união do elenco e garantiu que entrará mais organizado na próxima partida.</p>','img_6a7f6a121a1385.53306331.jpg','entrevista',0,121),
(1,'Umdaja FC apresenta elenco para a disputa do título','umdaja-fc-apresenta-elenco','Clube aposta em juventude, velocidade e identidade ofensiva','<p>O Umdaja FC apresentou oficialmente seus jogadores para a temporada. A equipe chega com uma proposta ofensiva e quer surpreender os favoritos.</p><p>A estreia será uma oportunidade importante para mostrar o trabalho realizado durante a preparação.</p>',NULL,'geral',0,88),
(1,'Cinco jogadores para ficar de olho nesta Princes Cup','cinco-jogadores-para-ficar-de-olho','Atletas chegam em alta e podem decidir jogos importantes','<p>A competição reúne jovens talentos e jogadores experientes. Selecionamos cinco nomes que podem se destacar em gols, assistências e grandes jogadas.</p><p>O ranking completo será atualizado automaticamente a cada rodada.</p>','img_6a7f683b5c8448.48816397.jpg','curiosidade',0,174),
(1,'Organização divulga calendário das próximas rodadas','organizacao-divulga-calendario','Partidas terão cobertura completa no portal oficial','<p>A organização confirmou datas e horários das próximas rodadas. Os confrontos podem ser consultados na seção Jogos.</p><p>Em caso de mudança, o calendário será atualizado imediatamente.</p>',NULL,'geral',0,67),
(1,'Mercado da Princes Cup agita bastidores antes da rodada','mercado-princes-cup-agita-bastidores','Equipes estudam reforços para equilibrar a competição','<p>As diretorias seguem atentas ao mercado em busca de reforços. Algumas negociações estão avançadas, mas os clubes mantêm cautela.</p><p>Novidades oficiais serão publicadas assim que forem confirmadas.</p>',NULL,'transferencia',0,93),
(1,'Como funciona a classificação da Princes Cup','como-funciona-a-classificacao','Vitórias valem três pontos e saldo de gols é critério de desempate','<p>Cada vitória vale três pontos e cada empate vale um. Em caso de igualdade, os primeiros critérios são saldo de gols e gols marcados.</p><p>A tabela do portal é recalculada com base nos resultados cadastrados.</p>',NULL,'curiosidade',0,54);

-- Jogos
INSERT INTO jogos (rodada, time_casa_id, time_fora_id, data_hora, local, gols_casa, gols_fora, status) VALUES
(1,1,2,'2026-08-22 16:00:00','Arena Princes',7,1,'finalizado'),
(1,3,4,'2026-08-22 18:00:00','Arena Princes',2,2,'finalizado'),
(1,5,6,'2026-08-23 15:00:00','Arena Princes',1,0,'finalizado'),
(1,7,8,'2026-08-23 17:00:00','Arena Princes',3,1,'finalizado'),
(2,2,3,DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 3 DAY), INTERVAL 16 HOUR),'Arena Princes',NULL,NULL,'agendado'),
(2,4,5,DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 3 DAY), INTERVAL 18 HOUR),'Arena Princes',NULL,NULL,'agendado'),
(2,6,7,DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 4 DAY), INTERVAL 15 HOUR),'Arena Princes',NULL,NULL,'agendado'),
(2,8,1,DATE_ADD(DATE_ADD(CURDATE(), INTERVAL 4 DAY), INTERVAL 17 HOUR),'Arena Princes',NULL,NULL,'agendado');

-- Jogadores
INSERT INTO jogadores (time_id, nome, apelido, numero, posicao) VALUES
(1,'Lucas Mendes','Lucas',1,'Goleiro'),
(1,'Carlos Eduardo','Cadu',9,'Atacante'),
(1,'Tiago Souza','Tiago',10,'Meia'),
(1,'Anderson Lima','Lima',7,'Atacante'),
(2,'Marcos Paulo','Marcos',1,'Goleiro'),
(2,'Rodrigo Matos','Rodrigo',9,'Atacante'),
(2,'Felipe Costa','Felipão',10,'Meia'),
(3,'Bruno Alves','Bruno',1,'Goleiro'),
(3,'Sandro Freitas','Sandro',9,'Atacante'),
(3,'Leonardo Silva','Leo',7,'Atacante'),
(4,'Igor Nascimento','Igor',1,'Goleiro'),
(4,'Rafael Torres','Rafa',9,'Atacante');

-- Artilheiros
INSERT INTO artilheiros (jogador_id, time_id, jogo_id, gols, tipo) VALUES
(2,1,1,4,'normal'),(3,1,1,1,'normal'),(4,1,1,2,'normal'),
(6,2,1,1,'normal'),(9,3,2,1,'normal'),(10,3,2,1,'normal'),
(12,4,2,1,'penalti'),(12,4,2,1,'normal');

-- Cartões
INSERT INTO cartoes (jogador_id, time_id, jogo_id, tipo, minuto) VALUES
(6,2,1,'amarelo',35),(3,1,1,'amarelo',67),(9,3,2,'amarelo',22),(12,4,2,'vermelho',78);

-- Classificação atualizada
UPDATE classificacao SET jogos=1,vitorias=1,empates=0,derrotas=0,gols_pro=7,gols_contra=1,saldo_gols=6,pontos=3,aproveitamento=100.00,posicao=1 WHERE time_id=1;
UPDATE classificacao SET jogos=1,vitorias=0,empates=0,derrotas=1,gols_pro=1,gols_contra=7,saldo_gols=-6,pontos=0,aproveitamento=0.00,posicao=8 WHERE time_id=2;
UPDATE classificacao SET jogos=1,vitorias=0,empates=1,derrotas=0,gols_pro=2,gols_contra=2,saldo_gols=0,pontos=1,aproveitamento=33.33,posicao=4 WHERE time_id=3;
UPDATE classificacao SET jogos=1,vitorias=0,empates=1,derrotas=0,gols_pro=2,gols_contra=2,saldo_gols=0,pontos=1,aproveitamento=33.33,posicao=5 WHERE time_id=4;
UPDATE classificacao SET jogos=1,vitorias=1,empates=0,derrotas=0,gols_pro=1,gols_contra=0,saldo_gols=1,pontos=3,aproveitamento=100.00,posicao=3 WHERE time_id=5;
UPDATE classificacao SET jogos=1,vitorias=0,empates=0,derrotas=1,gols_pro=0,gols_contra=1,saldo_gols=-1,pontos=0,aproveitamento=0.00,posicao=6 WHERE time_id=6;
UPDATE classificacao SET jogos=1,vitorias=1,empates=0,derrotas=0,gols_pro=3,gols_contra=1,saldo_gols=2,pontos=3,aproveitamento=100.00,posicao=2 WHERE time_id=7;
UPDATE classificacao SET jogos=1,vitorias=0,empates=0,derrotas=1,gols_pro=1,gols_contra=3,saldo_gols=-2,pontos=0,aproveitamento=0.00,posicao=7 WHERE time_id=8;

-- Elencos fictícios adicionais para demonstração
INSERT INTO jogadores(time_id,nome,apelido,numero,posicao) VALUES
(1,'Vinícius Prado','Vini',4,'Zagueiro'),
(1,'Renan Duarte','Renan',8,'Volante'),
(2,'Caio Henrique','Caio',3,'Zagueiro'),
(2,'Douglas Neves','Doug',6,'Lateral'),
(2,'Wesley Moura','Wesley',11,'Atacante'),
(3,'Eduardo Pacheco','Dudu',4,'Zagueiro'),
(3,'Henrique Lopes','Rique',8,'Volante'),
(3,'Kauã Fernandes','Kauã',10,'Meia'),
(4,'Otávio Cardoso','Otávio',3,'Zagueiro'),
(4,'Samuel Vieira','Samuca',5,'Volante'),
(4,'Nícolas Araújo','Nico',10,'Meia'),
(4,'Yuri Martins','Yuri',11,'Atacante'),
(5,'Fábio Teixeira','Fabinho',1,'Goleiro'),
(5,'Alan Correia','Alan',4,'Zagueiro'),
(5,'Murilo Castro','Murilo',6,'Lateral'),
(5,'Everton Dias','Everton',8,'Volante'),
(5,'Juliano Brito','Juju',10,'Meia'),
(5,'Ricardo Nunes','Ricardinho',9,'Atacante'),
(6,'Thiago Moreira','Thiaguinho',1,'Goleiro'),
(6,'Leandro Pires','Leandro',3,'Zagueiro'),
(6,'Arthur Campos','Arthur',2,'Lateral'),
(6,'Davi Rezende','Davi',5,'Volante'),
(6,'Emanuel Cunha','Manu',10,'Meia'),
(6,'Robson Farias','Robinho',9,'Atacante'),
(7,'Márcio Antunes','Márcio',12,'Goleiro'),
(7,'Fernando Lacerda','Nando',4,'Zagueiro'),
(7,'Luan Batista','Luan',6,'Lateral'),
(7,'Cristian Mota','Cris',8,'Volante'),
(7,'Heitor Gomes','Heitor',10,'Meia'),
(7,'Willian Sales','Willian',11,'Atacante'),
(8,'Jonas Ramos','Jonas',1,'Goleiro'),
(8,'Alexandre Peixoto','Alex',3,'Zagueiro'),
(8,'Breno Siqueira','Breno',2,'Lateral'),
(8,'Elias Monteiro','Elias',5,'Volante'),
(8,'Rafael Bittencourt','Rafinha',10,'Meia'),
(8,'Danilo Freire','Danilo',9,'Atacante');

-- Autores dos cinco gols que faltavam nos jogos 3 e 4
INSERT INTO artilheiros(jogador_id,time_id,jogo_id,gols,tipo) VALUES
(30,5,3,1,'normal'),(42,7,4,2,'normal'),(41,7,4,1,'normal'),(48,8,4,1,'normal');

INSERT INTO assistencias(jogador_id,time_id,jogo_id,quantidade) VALUES
(3,1,1,3),(4,1,1,2),(2,1,1,1),(7,2,1,1),(10,3,2,1),(29,5,3,1),(41,7,4,2);

UPDATE noticias SET publicado_em=DATE_SUB(NOW(), INTERVAL id HOUR);


-- Atualização aditiva: selecione o banco do portal no phpMyAdmin antes de importar.
-- Pode ser executada novamente. Não altera nem remove os cadastros existentes.
CREATE TABLE IF NOT EXISTS comentarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    noticia_id INT UNSIGNED NOT NULL,
    usuario_id INT UNSIGNED NOT NULL,
    conteudo TEXT NOT NULL,
    status ENUM('pendente','aprovado','rejeitado') NOT NULL DEFAULT 'pendente',
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_comentarios_noticia (noticia_id, status, criado_em),
    INDEX idx_comentarios_usuario (usuario_id, criado_em),
    CONSTRAINT fk_comentarios_noticia FOREIGN KEY (noticia_id) REFERENCES noticias(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_comentarios_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS favoritos (
    usuario_id INT UNSIGNED PRIMARY KEY,
    time_id INT UNSIGNED NOT NULL,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_favoritos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_favoritos_time FOREIGN KEY (time_id) REFERENCES times(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Selecione o banco existente antes de importar. Atualização aditiva e repetível.
CREATE TABLE IF NOT EXISTS recuperacoes_senha (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tipo ENUM('usuario','admin') NOT NULL,
    conta_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    hash_senha CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    expira_em DATETIME NOT NULL,
    usado_em DATETIME DEFAULT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_recuperacao_conta (tipo, conta_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS limites_recuperacao (
    chave CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    inicio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tentativas INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
