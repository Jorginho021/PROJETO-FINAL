-- Execute uma vez no banco existente para habilitar aprovação de novos cadastros.
ALTER TABLE usuarios
    ADD COLUMN status ENUM('pendente', 'ativo') NOT NULL DEFAULT 'ativo' AFTER perfil;
