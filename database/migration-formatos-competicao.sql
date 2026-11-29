ALTER TABLE tb_campeonatos
    ADD COLUMN IF NOT EXISTS quantidade_grupos SMALLINT NOT NULL DEFAULT 2,
    ADD COLUMN IF NOT EXISTS classificados_por_grupo SMALLINT NOT NULL DEFAULT 2;

ALTER TABLE tb_campeonatos DROP CONSTRAINT IF EXISTS chk_campeonato_formato;
ALTER TABLE tb_campeonatos
    ADD CONSTRAINT chk_campeonato_formato
    CHECK (formato IN ('PONTOS_CORRIDOS', 'FASE_GRUPOS', 'MATA_MATA', 'GRUPOS_MATA_MATA'));

DO $$ BEGIN
    ALTER TABLE tb_campeonatos
        ADD CONSTRAINT chk_campeonato_grupos CHECK (quantidade_grupos BETWEEN 2 AND 8);
EXCEPTION WHEN duplicate_object THEN NULL;
END $$;

DO $$ BEGIN
    ALTER TABLE tb_campeonatos
        ADD CONSTRAINT chk_campeonato_classificados CHECK (classificados_por_grupo IN (1, 2));
EXCEPTION WHEN duplicate_object THEN NULL;
END $$;

ALTER TABLE tb_times ADD COLUMN IF NOT EXISTS grupo VARCHAR(10);
ALTER TABLE tb_rodadas
    ADD COLUMN IF NOT EXISTS fase VARCHAR(20) NOT NULL DEFAULT 'PONTOS_CORRIDOS',
    ADD COLUMN IF NOT EXISTS etapa SMALLINT NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS grupo VARCHAR(10);

DO $$ BEGIN
    ALTER TABLE tb_rodadas
        ADD CONSTRAINT chk_fase_rodada CHECK (fase IN ('PONTOS_CORRIDOS', 'GRUPOS', 'MATA_MATA'));
EXCEPTION WHEN duplicate_object THEN NULL;
END $$;

ALTER TABLE tb_partidas ADD COLUMN IF NOT EXISTS id_time_vencedor INTEGER;
DO $$ BEGIN
    ALTER TABLE tb_partidas
        ADD CONSTRAINT fk_partida_vencedor
        FOREIGN KEY (id_time_vencedor) REFERENCES tb_times(id) ON DELETE SET NULL;
EXCEPTION WHEN duplicate_object THEN NULL;
END $$;
