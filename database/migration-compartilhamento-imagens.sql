-- Execute uma vez em bancos que já foram criados antes destes recursos.
ALTER TABLE tb_campeonatos
    ADD COLUMN IF NOT EXISTS imagem_url TEXT NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS token_publico_hash CHAR(64) UNIQUE;

ALTER TABLE tb_times
    ADD COLUMN IF NOT EXISTS imagem_url TEXT NOT NULL DEFAULT '';

ALTER TABLE tb_partidas
    ADD COLUMN IF NOT EXISTS token_sumula_hash CHAR(64) UNIQUE;
