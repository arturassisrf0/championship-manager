CREATE TABLE IF NOT EXISTS tb_assistente_conversas (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_usuario INTEGER NOT NULL,
    titulo VARCHAR(255) NOT NULL DEFAULT 'Nova configuração',
    configuracao JSONB NOT NULL DEFAULT '{}'::jsonb,
    status VARCHAR(20) NOT NULL DEFAULT 'COLETANDO',
    versao INTEGER NOT NULL DEFAULT 0,
    criada_em TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizada_em TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_assistente_conversa_usuario
        FOREIGN KEY (id_usuario)
        REFERENCES tb_usuarios(id)
        ON DELETE CASCADE,
    CONSTRAINT chk_assistente_conversa_status
        CHECK (status IN ('COLETANDO', 'PRONTO_REVISAO'))
);

CREATE INDEX IF NOT EXISTS idx_assistente_conversas_usuario_atualizada
    ON tb_assistente_conversas (id_usuario, atualizada_em DESC, id DESC);

CREATE TABLE IF NOT EXISTS tb_assistente_mensagens (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_conversa INTEGER NOT NULL,
    autor VARCHAR(10) NOT NULL,
    conteudo TEXT NOT NULL,
    criada_em TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_assistente_mensagem_conversa
        FOREIGN KEY (id_conversa)
        REFERENCES tb_assistente_conversas(id)
        ON DELETE CASCADE,
    CONSTRAINT chk_assistente_mensagem_autor
        CHECK (autor IN ('USUARIO', 'ASSISTENTE'))
);

CREATE INDEX IF NOT EXISTS idx_assistente_mensagens_conversa_id
    ON tb_assistente_mensagens (id_conversa, id);
