CREATE TABLE usuarios (
  id SERIAL PRIMARY KEY, nome VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE, telefone VARCHAR(25),
  senha_hash VARCHAR(255) NOT NULL,
  perfil VARCHAR(20) NOT NULL DEFAULT 'cliente' CHECK (perfil IN ('cliente','admin')),
  criado_em TIMESTAMPTZ NOT NULL DEFAULT NOW(), atualizado_em TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE TABLE quadras (
  id SERIAL PRIMARY KEY, nome VARCHAR(80) NOT NULL UNIQUE,
  tipo VARCHAR(30) NOT NULL DEFAULT 'society', endereco VARCHAR(255), descricao TEXT,
  preco_hora NUMERIC(10,2) NOT NULL CHECK (preco_hora > 0),
  ativa BOOLEAN NOT NULL DEFAULT TRUE, horario_abertura TIME NOT NULL DEFAULT '08:00',
  horario_fechamento TIME NOT NULL DEFAULT '23:00',
  criado_em TIMESTAMPTZ NOT NULL DEFAULT NOW(), atualizado_em TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE TABLE reservas (
  id SERIAL PRIMARY KEY, quadra_id INTEGER NOT NULL REFERENCES quadras(id) ON DELETE RESTRICT,
  usuario_id INTEGER REFERENCES usuarios(id) ON DELETE SET NULL,
  nome_cliente VARCHAR(120) NOT NULL, telefone VARCHAR(25) NOT NULL,
  inicio TIMESTAMPTZ NOT NULL, fim TIMESTAMPTZ NOT NULL,
  valor_total NUMERIC(10,2) NOT NULL CHECK (valor_total >= 0),
  status VARCHAR(20) NOT NULL DEFAULT 'confirmada' CHECK (status IN ('confirmada','cancelada')),
  criado_em TIMESTAMPTZ NOT NULL DEFAULT NOW(), atualizado_em TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  CONSTRAINT ck_reserva_periodo CHECK (fim > inicio)
);
CREATE INDEX idx_reservas_agenda ON reservas(quadra_id, status, inicio, fim);
CREATE INDEX idx_reservas_usuario ON reservas(usuario_id);
-- Proteção adicional contra sobreposição, inclusive em requisições simultâneas.
CREATE EXTENSION IF NOT EXISTS btree_gist;
ALTER TABLE reservas ADD CONSTRAINT ex_reservas_sem_conflito
EXCLUDE USING gist (quadra_id WITH =, tstzrange(inicio, fim, '[)') WITH &&)
WHERE (status = 'confirmada');
