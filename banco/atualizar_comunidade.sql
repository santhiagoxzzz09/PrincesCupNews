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
