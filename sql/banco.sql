-- ============================================================
-- SISTEMA DE RASTREIO DE ENCOMENDAS
-- Banco de dados otimizado com índices, chaves e constraints
-- ============================================================

CREATE DATABASE IF NOT EXISTS rastreio_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE rastreio_db;

-- Perfis de acesso
CREATE TABLE perfis (
    id        TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome      VARCHAR(50)      NOT NULL,
    descricao VARCHAR(150)     NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_perfis_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO perfis (nome, descricao) VALUES
    ('admin',        'Acesso total ao sistema'),
    ('operador',     'Atualiza etapas dos pedidos'),
    ('visualizador', 'Somente consulta');

-- Usuários do painel (senha padrão: Admin@123)
CREATE TABLE usuarios (
    id            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    nome          VARCHAR(100)     NOT NULL,
    email         VARCHAR(150)     NOT NULL,
    senha_hash    VARCHAR(255)     NOT NULL,
    id_perfil     TINYINT UNSIGNED NOT NULL,
    ativo         TINYINT(1)       NOT NULL DEFAULT 1,
    ultimo_acesso DATETIME         NULL,
    criado_em     DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuarios_email (email),
    KEY idx_usuarios_perfil (id_perfil),
    CONSTRAINT fk_usuarios_perfil FOREIGN KEY (id_perfil) REFERENCES perfis (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO usuarios (nome, email, senha_hash, id_perfil) VALUES
    ('Administrador', 'admin@rastreio.com',
     '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 1);

-- Clientes (destinatários)
CREATE TABLE clientes (
    id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome      VARCHAR(150) NOT NULL,
    cpf       CHAR(11)     NOT NULL,
    email     VARCHAR(150) NULL,
    telefone  VARCHAR(20)  NULL,
    criado_em DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_clientes_cpf (cpf),
    KEY idx_clientes_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Etapas fixas do processo de entrega
CREATE TABLE etapas_padrao (
    id     TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    codigo VARCHAR(50)      NOT NULL,
    titulo VARCHAR(100)     NOT NULL,
    ordem  TINYINT UNSIGNED NOT NULL,
    icone  VARCHAR(50)      NOT NULL DEFAULT 'package',
    PRIMARY KEY (id),
    UNIQUE KEY uq_etapas_codigo (codigo),
    UNIQUE KEY uq_etapas_ordem  (ordem)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO etapas_padrao (codigo, titulo, ordem, icone) VALUES
    ('recebido',     'Recebemos seu pedido',        1, 'clipboard-check'),
    ('conosco',      'O pedido já está conosco',    2, 'box'),
    ('em_transito',  'Em trânsito para sua área',   3, 'truck'),
    ('saiu_entrega', 'Saiu para entrega',           4, 'map-pin'),
    ('entregue',     'Entregue',                    5, 'check-circle');

-- Pedidos / encomendas
CREATE TABLE pedidos (
    id              INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    codigo_rastreio VARCHAR(20)      NOT NULL,
    id_cliente      INT UNSIGNED     NOT NULL,
    id_etapa_atual  TINYINT UNSIGNED NOT NULL DEFAULT 1,
    descricao       VARCHAR(255)     NULL,
    observacoes     TEXT             NULL,
    criado_por      INT UNSIGNED     NOT NULL,
    criado_em       DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em   DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_pedidos_codigo (codigo_rastreio),
    KEY idx_pedidos_cliente   (id_cliente),
    KEY idx_pedidos_etapa     (id_etapa_atual),
    KEY idx_pedidos_criado_em (criado_em),
    CONSTRAINT fk_pedidos_cliente  FOREIGN KEY (id_cliente)     REFERENCES clientes    (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_pedidos_etapa    FOREIGN KEY (id_etapa_atual) REFERENCES etapas_padrao (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_pedidos_criador  FOREIGN KEY (criado_por)     REFERENCES usuarios    (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Histórico completo de mudanças de etapa
CREATE TABLE historico_etapas (
    id            BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_pedido     INT UNSIGNED     NOT NULL,
    id_etapa      TINYINT UNSIGNED NOT NULL,
    id_usuario    INT UNSIGNED     NOT NULL,
    mensagem      VARCHAR(255)     NULL,
    registrado_em DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_hist_pedido     (id_pedido),
    KEY idx_hist_etapa      (id_etapa),
    KEY idx_hist_registrado (registrado_em),
    CONSTRAINT fk_hist_pedido   FOREIGN KEY (id_pedido)  REFERENCES pedidos       (id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_hist_etapa    FOREIGN KEY (id_etapa)   REFERENCES etapas_padrao (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_hist_usuario  FOREIGN KEY (id_usuario) REFERENCES usuarios      (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sessões ativas dos usuários
CREATE TABLE sessoes (
    token      CHAR(64)     NOT NULL,
    id_usuario INT UNSIGNED NOT NULL,
    ip         VARCHAR(45)  NOT NULL,
    user_agent VARCHAR(255) NULL,
    expira_em  DATETIME     NOT NULL,
    criado_em  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (token),
    KEY idx_sessoes_usuario (id_usuario),
    KEY idx_sessoes_expira  (expira_em),
    CONSTRAINT fk_sessoes_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- View para listagens rápidas sem joins manuais
CREATE OR REPLACE VIEW v_pedidos_resumo AS
SELECT p.id, p.codigo_rastreio, c.nome AS cliente_nome, c.cpf AS cliente_cpf,
       e.titulo AS etapa_atual, e.ordem AS etapa_ordem,
       p.descricao, p.criado_em, p.atualizado_em
  FROM pedidos p
  JOIN clientes     c ON c.id = p.id_cliente
  JOIN etapas_padrao e ON e.id = p.id_etapa_atual;

-- Limpeza automática de sessões expiradas
SET GLOBAL event_scheduler = ON;
CREATE EVENT IF NOT EXISTS limpa_sessoes_expiradas
    ON SCHEDULE EVERY 1 HOUR
    DO DELETE FROM sessoes WHERE expira_em < NOW();
