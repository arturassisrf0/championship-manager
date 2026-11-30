ALTER TABLE tb_campeonatos
    ADD COLUMN IF NOT EXISTS duracao_periodo_minutos SMALLINT NOT NULL DEFAULT 20,
    ADD COLUMN IF NOT EXISTS prorrogacao_permitida BOOLEAN NOT NULL DEFAULT FALSE;

DO $$ BEGIN
    ALTER TABLE tb_campeonatos
        ADD CONSTRAINT chk_campeonato_duracao_periodo
        CHECK (duracao_periodo_minutos BETWEEN 1 AND 120);
EXCEPTION WHEN duplicate_object THEN NULL;
END $$;

ALTER TABLE tb_partidas
    ADD COLUMN IF NOT EXISTS arbitro_principal VARCHAR(255),
    ADD COLUMN IF NOT EXISTS arbitro_auxiliar VARCHAR(255),
    ADD COLUMN IF NOT EXISTS id_capitao_mandante INTEGER,
    ADD COLUMN IF NOT EXISTS id_capitao_visitante INTEGER,
    ADD COLUMN IF NOT EXISTS id_time_saida_bola INTEGER,
    ADD COLUMN IF NOT EXISTS horario_publicado BOOLEAN NOT NULL DEFAULT FALSE,
    ADD COLUMN IF NOT EXISTS confirmacao_mandante_em TIMESTAMP,
    ADD COLUMN IF NOT EXISTS confirmacao_visitante_em TIMESTAMP,
    ADD COLUMN IF NOT EXISTS confirmacao_mandante_usuario INTEGER,
    ADD COLUMN IF NOT EXISTS confirmacao_visitante_usuario INTEGER,
    ADD COLUMN IF NOT EXISTS cronometro_periodo SMALLINT NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS cronometro_status VARCHAR(20) NOT NULL DEFAULT 'PARADO',
    ADD COLUMN IF NOT EXISTS cronometro_inicio TIMESTAMP,
    ADD COLUMN IF NOT EXISTS cronometro_acumulado INTEGER NOT NULL DEFAULT 0;

ALTER TABLE tb_eventos_partida
    ADD COLUMN IF NOT EXISTS periodo SMALLINT NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS id_time INTEGER;

ALTER TABLE tb_eventos_partida
    ALTER COLUMN id_atleta DROP NOT NULL;

DO $$ BEGIN
    ALTER TABLE tb_eventos_partida
        ADD CONSTRAINT fk_evento_time
        FOREIGN KEY (id_time) REFERENCES tb_times(id) ON DELETE SET NULL;
EXCEPTION WHEN duplicate_object THEN NULL;
END $$;

CREATE TABLE IF NOT EXISTS tb_confirmacoes_horario (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_partida INTEGER NOT NULL,
    id_responsavel INTEGER NOT NULL,
    id_time INTEGER NOT NULL,
    confirmado_em TIMESTAMP NOT NULL DEFAULT NOW(),
    data_hora_partida TIMESTAMP NOT NULL,

    CONSTRAINT fk_confirmacao_partida
        FOREIGN KEY (id_partida) REFERENCES tb_partidas(id) ON DELETE CASCADE,
    CONSTRAINT fk_confirmacao_responsavel
        FOREIGN KEY (id_responsavel) REFERENCES tb_usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_confirmacao_time
        FOREIGN KEY (id_time) REFERENCES tb_times(id) ON DELETE CASCADE,
    CONSTRAINT uq_confirmacao_partida_responsavel
        UNIQUE (id_partida, id_responsavel)
);
