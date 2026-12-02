CREATE DATABASE IF NOT EXISTS fut7_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE fut7_db;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  telefone VARCHAR(30) NULL,
  senha VARCHAR(255) NOT NULL,
  perfil ENUM('admin', 'operador') NOT NULL DEFAULT 'operador',
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_usuarios_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS quadras (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome VARCHAR(100) NOT NULL,
  endereco VARCHAR(255) NOT NULL,
  descricao TEXT NULL,
  preco_hora DECIMAL(10,2) UNSIGNED NOT NULL,
  disponivel TINYINT(1) NOT NULL DEFAULT 1,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_quadras_nome (nome)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reservas (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  quadra_id INT UNSIGNED NOT NULL,
  usuario_id INT UNSIGNED NOT NULL,
  inicio DATETIME NOT NULL,
  fim DATETIME NOT NULL,
  status ENUM('confirmada', 'cancelada', 'concluida') NOT NULL DEFAULT 'confirmada',
  observacoes VARCHAR(500) NULL,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_reservas_quadra_horario (quadra_id, inicio, fim, status),
  KEY idx_reservas_usuario (usuario_id),
  CONSTRAINT fk_reservas_quadra FOREIGN KEY (quadra_id) REFERENCES quadras (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_reservas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_reservas_horario CHECK (fim > inicio)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pagamentos (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  reserva_id INT UNSIGNED NOT NULL,
  valor_total DECIMAL(10,2) UNSIGNED NOT NULL,
  status ENUM('pendente', 'pago') NOT NULL DEFAULT 'pendente',
  pago_em DATETIME NULL,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pagamentos_reserva (reserva_id),
  KEY idx_pagamentos_status (status, pago_em),
  CONSTRAINT fk_pagamentos_reserva FOREIGN KEY (reserva_id) REFERENCES reservas (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;
