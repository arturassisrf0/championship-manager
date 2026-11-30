ALTER TABLE tb_atletas
    ADD COLUMN IF NOT EXISTS cpf CHAR(11),
    ADD COLUMN IF NOT EXISTS data_nascimento DATE,
    ADD COLUMN IF NOT EXISTS excecao_sub BOOLEAN NOT NULL DEFAULT FALSE,
    ADD COLUMN IF NOT EXISTS justificativa_excecao TEXT;

ALTER TABLE tb_time_atletas
    ALTER COLUMN numero DROP NOT NULL;

ALTER TABLE tb_time_atletas
    DROP CONSTRAINT IF EXISTS chk_numero_atleta;

ALTER TABLE tb_time_atletas
    ADD CONSTRAINT chk_numero_atleta
    CHECK (numero IS NULL OR numero BETWEEN 1 AND 99);

ALTER TABLE tb_inscricao_atletas
    ALTER COLUMN numero DROP NOT NULL;

ALTER TABLE tb_inscricao_atletas
    DROP CONSTRAINT IF EXISTS chk_inscricao_atleta_numero;

ALTER TABLE tb_inscricao_atletas
    ADD CONSTRAINT chk_inscricao_atleta_numero
    CHECK (numero IS NULL OR numero BETWEEN 1 AND 99);

ALTER TABLE tb_inscricao_atletas
    ADD COLUMN IF NOT EXISTS cpf CHAR(11),
    ADD COLUMN IF NOT EXISTS data_nascimento DATE,
    ADD COLUMN IF NOT EXISTS excecao_sub BOOLEAN NOT NULL DEFAULT FALSE,
    ADD COLUMN IF NOT EXISTS justificativa_excecao TEXT;

CREATE INDEX IF NOT EXISTS idx_atletas_cpf ON tb_atletas(cpf);
