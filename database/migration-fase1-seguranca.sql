CREATE TABLE IF NOT EXISTS tb_tentativas (
    id SERIAL PRIMARY KEY,
    chave VARCHAR(255) NOT NULL,
    tipo VARCHAR(50) NOT NULL,
    criada_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_tentativas_chave ON tb_tentativas(chave);

CREATE TABLE IF NOT EXISTS tb_auditoria (
    id SERIAL PRIMARY KEY,
    id_usuario INT,
    origem VARCHAR(50),
    acao VARCHAR(100),
    entidade VARCHAR(100),
    id_entidade INT,
    antes JSONB,
    depois JSONB,
    criada_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE tb_eventos_partida ADD COLUMN IF NOT EXISTS origem VARCHAR(20) DEFAULT 'ORGANIZADOR';
