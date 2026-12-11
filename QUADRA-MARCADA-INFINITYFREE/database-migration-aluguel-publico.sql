-- Execute uma vez no banco existente para permitir reservas sem conta de operador.
ALTER TABLE reservas
    DROP FOREIGN KEY fk_reservas_usuario,
    MODIFY COLUMN usuario_id INT UNSIGNED NULL,
    ADD COLUMN cliente_nome VARCHAR(120) NULL AFTER usuario_id,
    ADD COLUMN cliente_telefone VARCHAR(25) NULL AFTER cliente_nome,
    ADD CONSTRAINT fk_reservas_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON UPDATE CASCADE ON DELETE RESTRICT;
