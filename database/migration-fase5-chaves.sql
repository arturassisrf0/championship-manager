ALTER TABLE tb_campeonatos
    ADD COLUMN IF NOT EXISTS disputa_terceiro_lugar BOOLEAN NOT NULL DEFAULT FALSE;

ALTER TABLE tb_rodadas
    ADD COLUMN IF NOT EXISTS tipo VARCHAR(20) NOT NULL DEFAULT 'CHAVE';

DO $$ BEGIN
    ALTER TABLE tb_rodadas
        ADD CONSTRAINT chk_tipo_rodada_mata
        CHECK (tipo IN ('CHAVE','FINAL','TERCEIRO_LUGAR'));
EXCEPTION WHEN duplicate_object THEN NULL;
END $$;

ALTER TABLE tb_eventos_partida
    DROP CONSTRAINT IF EXISTS chk_evento_tipo;

ALTER TABLE tb_eventos_partida
    ADD CONSTRAINT chk_evento_tipo
    CHECK (tipo IN ('GOL','CARTAO_AMARELO','CARTAO_VERMELHO','FALTA'));
