
-- ==========================================
-- 1. USUÁRIOS
-- ==========================================

CREATE TABLE tb_usuarios (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nome VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    perfil VARCHAR(20) NOT NULL DEFAULT 'ORGANIZADOR',

    CONSTRAINT chk_usuario_perfil
        CHECK (perfil IN ('ORGANIZADOR', 'EQUIPE'))
);

-- ==========================================
-- 1.1. CONVERSAS DO ASSISTENTE DE CAMPEONATOS
-- ==========================================

CREATE TABLE tb_assistente_conversas (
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

CREATE INDEX idx_assistente_conversas_usuario_atualizada
    ON tb_assistente_conversas (id_usuario, atualizada_em DESC, id DESC);

CREATE TABLE tb_assistente_mensagens (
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

CREATE INDEX idx_assistente_mensagens_conversa_id
    ON tb_assistente_mensagens (id_conversa, id);



-- ==========================================
-- 2. CAMPEONATOS
-- ==========================================

CREATE TABLE tb_campeonatos (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nome VARCHAR(255) NOT NULL,
    data_inicio DATE NOT NULL,
    data_fim DATE,
    status VARCHAR(20) NOT NULL DEFAULT 'PLANEJADO',
    id_organizador INTEGER NOT NULL,
    local VARCHAR(255) NOT NULL DEFAULT '',
    descricao TEXT NOT NULL DEFAULT '',
    imagem_url TEXT NOT NULL DEFAULT '',
    formato VARCHAR(30) NOT NULL DEFAULT 'PONTOS_CORRIDOS',
    turnos SMALLINT NOT NULL DEFAULT 1,
    quantidade_grupos SMALLINT NOT NULL DEFAULT 2,
    classificados_por_grupo SMALLINT NOT NULL DEFAULT 2,
    token_publico_hash CHAR(64) UNIQUE,
    token_inscricao_hash CHAR(64) UNIQUE,
    inscricao_limite TIMESTAMP,
    valor_inscricao NUMERIC(10,2) NOT NULL DEFAULT 0,
    disputa_terceiro_lugar BOOLEAN NOT NULL DEFAULT FALSE,
    duracao_periodo_minutos SMALLINT NOT NULL DEFAULT 20,
    prorrogacao_permitida BOOLEAN NOT NULL DEFAULT FALSE,
    categoria VARCHAR(50) NOT NULL DEFAULT 'Livre',
    data_referencia DATE,
    criterios_desempate JSONB NOT NULL DEFAULT '["PONTOS","VITORIAS","CONFRONTO_DIRETO","SALDO_GOLOS","GOLS_PRO","SORTEIO"]'::jsonb,
    regulamento_nome VARCHAR(255),
    regulamento_caminho TEXT,

    CONSTRAINT fk_campeonato_organizador
        FOREIGN KEY (id_organizador)
        REFERENCES tb_usuarios(id),

    CONSTRAINT chk_campeonato_status
        CHECK (status IN ('PLANEJADO', 'EM_ANDAMENTO', 'FINALIZADO')),

    CONSTRAINT chk_campeonato_formato
        CHECK (formato IN ('PONTOS_CORRIDOS', 'FASE_GRUPOS', 'MATA_MATA', 'GRUPOS_MATA_MATA')),

    CONSTRAINT chk_campeonato_turnos
        CHECK (turnos IN (1, 2)),

    CONSTRAINT chk_campeonato_grupos
        CHECK (quantidade_grupos BETWEEN 1 AND 8),

    CONSTRAINT chk_campeonato_classificados
        CHECK (classificados_por_grupo >= 1),

    CONSTRAINT chk_campeonato_datas
        CHECK (data_fim IS NULL OR data_fim >= data_inicio),

    CONSTRAINT chk_campeonato_duracao_periodo
        CHECK (duracao_periodo_minutos BETWEEN 1 AND 120)
);


-- ==========================================
-- 3. TIMES
-- ==========================================

CREATE TABLE tb_times (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_campeonato INTEGER NOT NULL,
    nome VARCHAR(255) NOT NULL,
    imagem_url TEXT NOT NULL DEFAULT '',
    grupo VARCHAR(10),

    CONSTRAINT fk_time_campeonato
        FOREIGN KEY (id_campeonato)
        REFERENCES tb_campeonatos(id)
        ON DELETE CASCADE,

    CONSTRAINT uq_time_campeonato
        UNIQUE (id_campeonato, nome)
);

CREATE TABLE tb_inscricoes (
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

    CONSTRAINT fk_inscricao_campeonato
        FOREIGN KEY (id_campeonato) REFERENCES tb_campeonatos(id) ON DELETE CASCADE,
    CONSTRAINT fk_inscricao_responsavel
        FOREIGN KEY (id_responsavel) REFERENCES tb_usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_inscricao_time_confirmado
        FOREIGN KEY (id_time_confirmado) REFERENCES tb_times(id) ON DELETE SET NULL,
    CONSTRAINT uq_inscricao_campeonato_responsavel
        UNIQUE (id_campeonato, id_responsavel),
    CONSTRAINT chk_inscricao_status
        CHECK (status IN ('RASCUNHO','ENVIADA','PAGAMENTO_ENVIADO','CONFIRMADA','RECUSADA'))
);

CREATE TABLE tb_inscricao_atletas (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_inscricao INTEGER NOT NULL,
    nome VARCHAR(255) NOT NULL,
    numero INTEGER,
    posicao VARCHAR(45) NOT NULL,
    cpf CHAR(11),
    data_nascimento DATE,
    excecao_sub BOOLEAN NOT NULL DEFAULT FALSE,
    justificativa_excecao TEXT,

    CONSTRAINT fk_inscricao_atleta_inscricao
        FOREIGN KEY (id_inscricao) REFERENCES tb_inscricoes(id) ON DELETE CASCADE,
    CONSTRAINT uq_inscricao_atleta_numero
        UNIQUE (id_inscricao, numero),
    CONSTRAINT chk_inscricao_atleta_numero
        CHECK (numero IS NULL OR numero BETWEEN 1 AND 99)
);


-- ==========================================
-- LOCAIS DO CAMPEONATO
-- ==========================================

CREATE TABLE tb_campeonato_locais (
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


-- ==========================================
-- 4. ATLETAS
-- ==========================================

CREATE TABLE tb_atletas (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nome VARCHAR(255) NOT NULL,
    cpf CHAR(11),
    data_nascimento DATE,
    excecao_sub BOOLEAN NOT NULL DEFAULT FALSE,
    justificativa_excecao TEXT
);


-- ==========================================
-- 5. RELAÇÃO TIME x ATLETA
-- ==========================================

CREATE TABLE tb_time_atletas (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_time INTEGER NOT NULL,
    id_atleta INTEGER,
    numero INTEGER,
    posicao VARCHAR(45) NOT NULL,

    CONSTRAINT fk_time_atleta_time
        FOREIGN KEY (id_time)
        REFERENCES tb_times(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_time_atleta_atleta
        FOREIGN KEY (id_atleta)
        REFERENCES tb_atletas(id)
        ON DELETE CASCADE,

    CONSTRAINT uq_atleta_time
        UNIQUE (id_time, id_atleta),

    CONSTRAINT uq_numero_time
        UNIQUE (id_time, numero),

    CONSTRAINT chk_numero_atleta
        CHECK (numero IS NULL OR numero BETWEEN 1 AND 99)
);


-- ==========================================
-- 6. RODADAS
-- ==========================================

CREATE TABLE tb_rodadas (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_campeonato INTEGER NOT NULL,
    numero INTEGER NOT NULL,
    fase VARCHAR(20) NOT NULL DEFAULT 'PONTOS_CORRIDOS',
    etapa SMALLINT NOT NULL DEFAULT 1,
    grupo VARCHAR(10),
    tipo VARCHAR(20) NOT NULL DEFAULT 'CHAVE',

    CONSTRAINT fk_rodada_campeonato
        FOREIGN KEY (id_campeonato)
        REFERENCES tb_campeonatos(id)
        ON DELETE CASCADE,

    CONSTRAINT uq_rodada_campeonato
        UNIQUE (id_campeonato, numero),

    CONSTRAINT chk_numero_rodada
        CHECK (numero > 0),

    CONSTRAINT chk_fase_rodada
        CHECK (fase IN ('PONTOS_CORRIDOS', 'GRUPOS', 'MATA_MATA')),

    CONSTRAINT chk_tipo_rodada_mata
        CHECK (tipo IN ('CHAVE','FINAL','TERCEIRO_LUGAR'))
);


-- ==========================================
-- 7. PARTIDAS
-- ==========================================

CREATE TABLE tb_partidas (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_rodada INTEGER NOT NULL,
    id_time_mandante INTEGER NOT NULL,
    id_time_visitante INTEGER NOT NULL,
    gols_time_mandante INTEGER NOT NULL DEFAULT 0,
    gols_time_visitante INTEGER NOT NULL DEFAULT 0,
    data_hora TIMESTAMP NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'AGENDADA',
    token_sumula_hash CHAR(64) UNIQUE,
    id_time_vencedor INTEGER,
    id_local INTEGER,
    arbitro_principal VARCHAR(255),
    arbitro_auxiliar VARCHAR(255),
    id_capitao_mandante INTEGER,
    id_capitao_visitante INTEGER,
    id_time_saida_bola INTEGER,
    horario_publicado BOOLEAN NOT NULL DEFAULT FALSE,
    confirmacao_mandante_em TIMESTAMP,
    confirmacao_visitante_em TIMESTAMP,
    confirmacao_mandante_usuario INTEGER,
    confirmacao_visitante_usuario INTEGER,
    cronometro_periodo SMALLINT NOT NULL DEFAULT 1,
    cronometro_status VARCHAR(20) NOT NULL DEFAULT 'PARADO',
    cronometro_inicio TIMESTAMP,
    cronometro_acumulado INTEGER NOT NULL DEFAULT 0,

    CONSTRAINT fk_partida_rodada
        FOREIGN KEY (id_rodada)
        REFERENCES tb_rodadas(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_partida_time_mandante
        FOREIGN KEY (id_time_mandante)
        REFERENCES tb_times(id),

    CONSTRAINT fk_partida_time_visitante
        FOREIGN KEY (id_time_visitante)
        REFERENCES tb_times(id),

    CONSTRAINT fk_partida_vencedor
        FOREIGN KEY (id_time_vencedor)
        REFERENCES tb_times(id)
        ON DELETE SET NULL,

    CONSTRAINT fk_partida_local
        FOREIGN KEY (id_local)
        REFERENCES tb_campeonato_locais(id)
        ON DELETE SET NULL,

    CONSTRAINT chk_partida_times_diferentes
        CHECK (id_time_mandante <> id_time_visitante),

    CONSTRAINT chk_gols_mandante
        CHECK (gols_time_mandante >= 0),

    CONSTRAINT chk_gols_visitante
        CHECK (gols_time_visitante >= 0),

    CONSTRAINT chk_partida_status
        CHECK (status IN ('AGENDADA', 'EM_ANDAMENTO', 'FINALIZADA', 'CANCELADA'))
);


-- ==========================================
-- 8. EVENTOS DAS PARTIDAS
-- ==========================================

CREATE TABLE tb_eventos_partida (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_atleta INTEGER NOT NULL,
    id_partida INTEGER NOT NULL,
    tipo VARCHAR(30) NOT NULL,
    minuto INTEGER NOT NULL,
    periodo SMALLINT NOT NULL DEFAULT 1,
    id_time INTEGER,

    CONSTRAINT fk_evento_atleta
        FOREIGN KEY (id_atleta)
        REFERENCES tb_atletas(id),

    CONSTRAINT fk_evento_partida
        FOREIGN KEY (id_partida)
        REFERENCES tb_partidas(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_evento_time
        FOREIGN KEY (id_time)
        REFERENCES tb_times(id)
        ON DELETE SET NULL,

    CONSTRAINT chk_evento_tipo
        CHECK (tipo IN ('GOL', 'CARTAO_AMARELO', 'CARTAO_VERMELHO', 'FALTA')),

    CONSTRAINT chk_evento_minuto
        CHECK (minuto >= 0)
);

CREATE TABLE tb_confirmacoes_horario (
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
