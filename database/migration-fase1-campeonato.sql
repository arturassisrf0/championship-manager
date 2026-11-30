ALTER TABLE tb_campeonatos
    ADD COLUMN IF NOT EXISTS categoria VARCHAR(50) NOT NULL DEFAULT 'Livre',
    ADD COLUMN IF NOT EXISTS data_referencia DATE,
    ADD COLUMN IF NOT EXISTS criterios_desempate JSONB NOT NULL DEFAULT '["PONTOS","VITORIAS","CONFRONTO_DIRETO","SALDO_GOLOS","GOLS_PRO","SORTEIO"]'::jsonb,
    ADD COLUMN IF NOT EXISTS regulamento_nome VARCHAR(255),
    ADD COLUMN IF NOT EXISTS regulamento_caminho TEXT;

UPDATE tb_campeonatos
SET data_referencia = MAKE_DATE(EXTRACT(YEAR FROM data_inicio)::INTEGER, 12, 31)
WHERE data_referencia IS NULL;

ALTER TABLE tb_campeonatos
    DROP CONSTRAINT IF EXISTS chk_campeonato_grupos;

ALTER TABLE tb_campeonatos
    ADD CONSTRAINT chk_campeonato_grupos
    CHECK (quantidade_grupos BETWEEN 1 AND 8);

ALTER TABLE tb_campeonatos
    DROP CONSTRAINT IF EXISTS chk_campeonato_classificados;

ALTER TABLE tb_campeonatos
    ADD CONSTRAINT chk_campeonato_classificados
    CHECK (classificados_por_grupo >= 1);

CREATE TABLE IF NOT EXISTS tb_campeonato_locais (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_campeonato INTEGER NOT NULL,
    nome VARCHAR(255) NOT NULL,
    endereco VARCHAR(255) NOT NULL DEFAULT '',
    ordem SMALLINT NOT NULL DEFAULT 1,
    CONSTRAINT fk_campeonato_local_campeonato
        FOREIGN KEY (id_campeonato)
        REFERENCES tb_campeonatos(id)
        ON DELETE CASCADE,
    CONSTRAINT uq_campeonato_local_nome
        UNIQUE (id_campeonato, nome),
    CONSTRAINT chk_campeonato_local_ordem
        CHECK (ordem > 0)
);

ALTER TABLE tb_partidas
    ADD COLUMN IF NOT EXISTS id_local INTEGER;

DO $$ BEGIN
    ALTER TABLE tb_partidas
        ADD CONSTRAINT fk_partida_local
        FOREIGN KEY (id_local)
        REFERENCES tb_campeonato_locais(id)
        ON DELETE SET NULL;
EXCEPTION WHEN duplicate_object THEN NULL;
END $$;
