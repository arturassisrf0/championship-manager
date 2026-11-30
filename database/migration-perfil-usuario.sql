ALTER TABLE tb_usuarios
    ADD COLUMN IF NOT EXISTS perfil VARCHAR(20) NOT NULL DEFAULT 'ORGANIZADOR';

DO $$ BEGIN
    ALTER TABLE tb_usuarios
        ADD CONSTRAINT chk_usuario_perfil
        CHECK (perfil IN ('ORGANIZADOR', 'EQUIPE'));
EXCEPTION WHEN duplicate_object THEN NULL;
END $$;
