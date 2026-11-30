ALTER TABLE tb_campeonatos
    ADD COLUMN IF NOT EXISTS token_inscricao_hash CHAR(64) UNIQUE,
    ADD COLUMN IF NOT EXISTS inscricao_limite TIMESTAMP,
    ADD COLUMN IF NOT EXISTS valor_inscricao NUMERIC(10,2) NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS tb_inscricoes (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_campeonato INTEGER NOT NULL,
    id_responsavel INTEGER NOT NULL,
    nome_time VARCHAR(255) NOT NULL,
    imagem_time TEXT NOT NULL DEFAULT '',
    status VARCHAR(20) NOT NULL DEFAULT 'RASCUNHO',
    motivo_recusa TEXT,
    consentimento_lgpd BOOLEAN NOT NULL DEFAULT FALSE,
    comprovante_nome VARCHAR(255),
    comprovante_caminho TEXT,
    valor_pago NUMERIC(10,2),
    id_time_confirmado INTEGER,
    criado_em TIMESTAMP NOT NULL DEFAULT NOW(),
    atualizado_em TIMESTAMP NOT NULL DEFAULT NOW(),
    CONSTRAINT fk_inscricao_campeonato FOREIGN KEY (id_campeonato) REFERENCES tb_campeonatos(id) ON DELETE CASCADE,
    CONSTRAINT fk_inscricao_responsavel FOREIGN KEY (id_responsavel) REFERENCES tb_usuarios(id) ON DELETE CASCADE,
    CONSTRAINT uq_inscricao_campeonato_responsavel UNIQUE (id_campeonato, id_responsavel),
    CONSTRAINT chk_inscricao_status CHECK (status IN ('RASCUNHO','ENVIADA','PAGAMENTO_ENVIADO','CONFIRMADA','RECUSADA'))
);

CREATE TABLE IF NOT EXISTS tb_inscricao_atletas (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_inscricao INTEGER NOT NULL,
    nome VARCHAR(255) NOT NULL,
    numero INTEGER NOT NULL,
    posicao VARCHAR(45) NOT NULL,
    CONSTRAINT fk_inscricao_atleta_inscricao FOREIGN KEY (id_inscricao) REFERENCES tb_inscricoes(id) ON DELETE CASCADE,
    CONSTRAINT uq_inscricao_atleta_numero UNIQUE (id_inscricao, numero),
    CONSTRAINT chk_inscricao_atleta_numero CHECK (numero BETWEEN 1 AND 99)
);

ALTER TABLE tb_inscricoes
    ADD COLUMN IF NOT EXISTS id_time_confirmado INTEGER;

DO $$ BEGIN
    ALTER TABLE tb_inscricoes
        ADD CONSTRAINT fk_inscricao_time_confirmado
        FOREIGN KEY (id_time_confirmado) REFERENCES tb_times(id) ON DELETE SET NULL;
EXCEPTION WHEN duplicate_object THEN NULL;
END $$;
