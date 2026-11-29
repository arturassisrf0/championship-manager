ALTER TABLE tb_campeonatos
    ADD COLUMN IF NOT EXISTS formato VARCHAR(30) NOT NULL DEFAULT 'PONTOS_CORRIDOS',
    ADD COLUMN IF NOT EXISTS turnos SMALLINT NOT NULL DEFAULT 1;

DO $$ BEGIN
    ALTER TABLE tb_campeonatos
        ADD CONSTRAINT chk_campeonato_formato
        CHECK (formato IN ('PONTOS_CORRIDOS'));
EXCEPTION WHEN duplicate_object THEN NULL;
END $$;

DO $$ BEGIN
    ALTER TABLE tb_campeonatos
        ADD CONSTRAINT chk_campeonato_turnos
        CHECK (turnos IN (1, 2));
EXCEPTION WHEN duplicate_object THEN NULL;
END $$;
