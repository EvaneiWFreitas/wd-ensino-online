-- =============================================================
-- W&D Ensino Online ERP - schema completo (MySQL 8 / MariaDB 10)
-- =============================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS historico_licencas;
DROP TABLE IF EXISTS licencas;
DROP TABLE IF EXISTS logs;
DROP TABLE IF EXISTS menus;
DROP TABLE IF EXISTS paginas;
DROP TABLE IF EXISTS faqs;
DROP TABLE IF EXISTS depoimentos;
DROP TABLE IF EXISTS banners;
DROP TABLE IF EXISTS configuracoes;
DROP TABLE IF EXISTS contatos;
DROP TABLE IF EXISTS lista_desejos;
DROP TABLE IF EXISTS favoritos;
DROP TABLE IF EXISTS notificacoes;
DROP TABLE IF EXISTS comissoes;
DROP TABLE IF EXISTS cupons;
DROP TABLE IF EXISTS pagamentos;
DROP TABLE IF EXISTS itens_pedido;
DROP TABLE IF EXISTS pedidos;
DROP TABLE IF EXISTS despesas;
DROP TABLE IF EXISTS assinaturas;
DROP TABLE IF EXISTS planos;
DROP TABLE IF EXISTS certificados;
DROP TABLE IF EXISTS resultados_avaliacoes;
DROP TABLE IF EXISTS respostas;
DROP TABLE IF EXISTS alternativas;
DROP TABLE IF EXISTS questoes;
DROP TABLE IF EXISTS avaliacoes;
DROP TABLE IF EXISTS avaliacoes_cursos;
DROP TABLE IF EXISTS anotacoes;
DROP TABLE IF EXISTS progresso_aulas;
DROP TABLE IF EXISTS matriculas;
DROP TABLE IF EXISTS materiais;
DROP TABLE IF EXISTS aulas;
DROP TABLE IF EXISTS modulos;
DROP TABLE IF EXISTS cursos;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS professores;
DROP TABLE IF EXISTS alunos;
DROP TABLE IF EXISTS usuarios_permissoes;
DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS permissoes;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS perfis;
DROP TABLE IF EXISTS pacote_itens;
DROP TABLE IF EXISTS produtos;
DROP TABLE IF EXISTS perguntas;
DROP TABLE IF EXISTS comentarios;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE perfis (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(80) NOT NULL,
    slug VARCHAR(60) NOT NULL UNIQUE,
    descricao VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE permissoes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    modulo VARCHAR(60) NOT NULL DEFAULT 'geral',
    descricao VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    perfil_id INT UNSIGNED NOT NULL,
    nome VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    senha_hash VARCHAR(255) NOT NULL,
    foto VARCHAR(255) NULL,
    telefone VARCHAR(30) NULL,
    cpf_cnpj VARCHAR(20) NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    ultimo_login DATETIME NULL,
    tentativas_login SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    bloqueado_ate DATETIME NULL,
    consentimento_lgpd TINYINT(1) NOT NULL DEFAULT 0,
    exclusao_solicitada TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_usuarios_perfil (perfil_id),
    INDEX idx_usuarios_ativo (ativo),
    CONSTRAINT fk_usuarios_perfil FOREIGN KEY (perfil_id) REFERENCES perfis(id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE password_resets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    token_hash VARCHAR(255) NOT NULL,
    expira_em DATETIME NOT NULL,
    usado TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_resets_usuario (usuario_id),
    CONSTRAINT fk_resets_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE usuarios_permissoes (
    usuario_id INT UNSIGNED NOT NULL,
    permissao_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (usuario_id, permissao_id),
    CONSTRAINT fk_up_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_up_permissao FOREIGN KEY (permissao_id) REFERENCES permissoes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE alunos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL UNIQUE,
    cpf VARCHAR(20) NULL,
    data_nascimento DATE NULL,
    endereco VARCHAR(255) NULL,
    cidade VARCHAR(120) NULL,
    estado VARCHAR(2) NULL,
    cep VARCHAR(12) NULL,
    instituicao VARCHAR(150) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_alunos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE professores (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL UNIQUE,
    biografia TEXT NULL,
    formacao TEXT NULL,
    especialidades VARCHAR(255) NULL,
    taxa_comissao DECIMAL(5,2) NOT NULL DEFAULT 70.00,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_professores_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categorias (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    slug VARCHAR(140) NOT NULL UNIQUE,
    descricao TEXT NULL,
    icone VARCHAR(80) NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    ordem INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cursos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    categoria_id INT UNSIGNED NULL,
    professor_id INT UNSIGNED NULL,
    nome VARCHAR(180) NOT NULL,
    slug VARCHAR(220) NOT NULL UNIQUE,
    resumo VARCHAR(500) NULL,
    descricao LONGTEXT NULL,
    imagem VARCHAR(255) NULL,
    nivel ENUM('iniciante','intermediario','avancado') NOT NULL DEFAULT 'iniciante',
    idioma VARCHAR(40) NOT NULL DEFAULT 'Português',
    carga_horaria INT UNSIGNED NOT NULL DEFAULT 0,
    preco DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    preco_promocional DECIMAL(10,2) NULL,
    gratuito TINYINT(1) NOT NULL DEFAULT 0,
    publicado_em DATETIME NULL,
    status ENUM('publicado','rascunho','arquivado') NOT NULL DEFAULT 'rascunho',
    certificado TINYINT(1) NOT NULL DEFAULT 1,
    pre_requisitos TEXT NULL,
    objetivos TEXT NULL,
    publico_alvo TEXT NULL,
    tags VARCHAR(500) NULL,
    seo_titulo VARCHAR(180) NULL,
    seo_descricao VARCHAR(300) NULL,
    destaque TINYINT(1) NOT NULL DEFAULT 0,
    mais_vendido TINYINT(1) NOT NULL DEFAULT 0,
    visitas INT UNSIGNED NOT NULL DEFAULT 0,
    criado_por INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_cursos_status (status),
    INDEX idx_cursos_categoria (categoria_id),
    INDEX idx_cursos_professor (professor_id),
    INDEX idx_cursos_destaque (destaque),
    CONSTRAINT fk_cursos_categoria FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE SET NULL,
    CONSTRAINT fk_cursos_professor FOREIGN KEY (professor_id) REFERENCES professores(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE modulos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    curso_id INT UNSIGNED NOT NULL,
    titulo VARCHAR(180) NOT NULL,
    descricao TEXT NULL,
    ordem INT UNSIGNED NOT NULL DEFAULT 0,
    gratuito TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_modulos_curso (curso_id, ordem),
    CONSTRAINT fk_modulos_curso FOREIGN KEY (curso_id) REFERENCES cursos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE aulas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    modulo_id INT UNSIGNED NOT NULL,
    titulo VARCHAR(180) NOT NULL,
    descricao TEXT NULL,
    tipo ENUM('video','texto','link','ao_vivo') NOT NULL DEFAULT 'video',
    video_url VARCHAR(500) NULL,
    video_provider VARCHAR(40) NULL,
    video_id VARCHAR(120) NULL,
    duracao_segundos INT UNSIGNED NOT NULL DEFAULT 0,
    ordem INT UNSIGNED NOT NULL DEFAULT 0,
    gratuita TINYINT(1) NOT NULL DEFAULT 0,
    obrigatoria TINYINT(1) NOT NULL DEFAULT 1,
    conteudo LONGTEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_aulas_modulo (modulo_id, ordem),
    CONSTRAINT fk_aulas_modulo FOREIGN KEY (modulo_id) REFERENCES modulos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE materiais (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    aula_id INT UNSIGNED NOT NULL,
    titulo VARCHAR(180) NOT NULL,
    tipo ENUM('pdf','apostila','apresentacao','zip','link') NOT NULL DEFAULT 'pdf',
    caminho VARCHAR(500) NULL,
    url_externa VARCHAR(500) NULL,
    tamanho_bytes INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_materiais_aula (aula_id),
    CONSTRAINT fk_materiais_aula FOREIGN KEY (aula_id) REFERENCES aulas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE planos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    slug VARCHAR(140) NOT NULL UNIQUE,
    descricao TEXT NULL,
    tipo ENUM('gratuito','mensal','trimestral','semestral','anual','personalizado') NOT NULL DEFAULT 'mensal',
    preco DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    periodo_dias INT UNSIGNED NOT NULL DEFAULT 30,
    limite_cursos INT UNSIGNED NULL,
    limite_acessos INT UNSIGNED NULL,
    beneficios TEXT NULL,
    destaque TINYINT(1) NOT NULL DEFAULT 0,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE matriculas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    aluno_id INT UNSIGNED NOT NULL,
    curso_id INT UNSIGNED NOT NULL,
    plano_id INT UNSIGNED NULL,
    status ENUM('ativa','pendente','suspensa','cancelada','expirada','concluida') NOT NULL DEFAULT 'pendente',
    data_inicio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    data_fim DATETIME NULL,
    valor DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    forma VARCHAR(40) NOT NULL DEFAULT 'manual',
    origem ENUM('gratuita','paga','assinatura','manual','lote') NOT NULL DEFAULT 'manual',
    renovada_em DATETIME NULL,
    cancelada_em DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_matriculas_aluno (aluno_id, status),
    INDEX idx_matriculas_curso (curso_id, status),
    INDEX idx_matriculas_validade (data_inicio, data_fim),
    CONSTRAINT fk_matriculas_aluno FOREIGN KEY (aluno_id) REFERENCES alunos(id) ON DELETE CASCADE,
    CONSTRAINT fk_matriculas_curso FOREIGN KEY (curso_id) REFERENCES cursos(id) ON DELETE CASCADE,
    CONSTRAINT fk_matriculas_plano FOREIGN KEY (plano_id) REFERENCES planos(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE progresso_aulas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    aluno_id INT UNSIGNED NOT NULL,
    matricula_id INT UNSIGNED NULL,
    aula_id INT UNSIGNED NOT NULL,
    concluida TINYINT(1) NOT NULL DEFAULT 0,
    segundos_assistidos INT UNSIGNED NOT NULL DEFAULT 0,
    posicao_segundos INT UNSIGNED NOT NULL DEFAULT 0,
    ultima_visualizacao DATETIME NULL,
    concluida_em DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_progresso (aluno_id, aula_id),
    CONSTRAINT fk_progresso_aluno FOREIGN KEY (aluno_id) REFERENCES alunos(id) ON DELETE CASCADE,
    CONSTRAINT fk_progresso_matricula FOREIGN KEY (matricula_id) REFERENCES matriculas(id) ON DELETE SET NULL,
    CONSTRAINT fk_progresso_aula FOREIGN KEY (aula_id) REFERENCES aulas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE anotacoes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    aluno_id INT UNSIGNED NOT NULL,
    aula_id INT UNSIGNED NOT NULL,
    titulo VARCHAR(150) NULL,
    conteudo TEXT NOT NULL,
    tempo_segundos INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_anotacoes_aluno (aluno_id),
    CONSTRAINT fk_anotacoes_aluno FOREIGN KEY (aluno_id) REFERENCES alunos(id) ON DELETE CASCADE,
    CONSTRAINT fk_anotacoes_aula FOREIGN KEY (aula_id) REFERENCES aulas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE avaliacoes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    curso_id INT UNSIGNED NOT NULL,
    titulo VARCHAR(180) NOT NULL,
    descricao TEXT NULL,
    tempo_limite_minutos INT UNSIGNED NULL,
    nota_minima DECIMAL(5,2) NOT NULL DEFAULT 7.00,
    tentativas INT UNSIGNED NOT NULL DEFAULT 3,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_avaliacoes_curso FOREIGN KEY (curso_id) REFERENCES cursos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE questoes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    avaliacao_id INT UNSIGNED NOT NULL,
    enunciado TEXT NOT NULL,
    tipo ENUM('multipla','verdadeiro_falso','discursiva') NOT NULL DEFAULT 'multipla',
    pontos DECIMAL(5,2) NOT NULL DEFAULT 1.00,
    resposta_correta VARCHAR(20) NULL,
    ordem INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_questoes_avaliacao (avaliacao_id, ordem),
    CONSTRAINT fk_questoes_avaliacao FOREIGN KEY (avaliacao_id) REFERENCES avaliacoes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE alternativas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    questao_id INT UNSIGNED NOT NULL,
    texto TEXT NOT NULL,
    correta TINYINT(1) NOT NULL DEFAULT 0,
    ordem INT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT fk_alternativas_questao FOREIGN KEY (questao_id) REFERENCES questoes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE resultados_avaliacoes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    avaliacao_id INT UNSIGNED NOT NULL,
    aluno_id INT UNSIGNED NOT NULL,
    nota DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    aprovado TINYINT(1) NOT NULL DEFAULT 0,
    tentativa INT UNSIGNED NOT NULL DEFAULT 1,
    finalizado_em DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_resultados_avaliacao (avaliacao_id, aluno_id),
    CONSTRAINT fk_resultados_avaliacao FOREIGN KEY (avaliacao_id) REFERENCES avaliacoes(id) ON DELETE CASCADE,
    CONSTRAINT fk_resultados_aluno FOREIGN KEY (aluno_id) REFERENCES alunos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE respostas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    resultado_id INT UNSIGNED NOT NULL,
    avaliacao_id INT UNSIGNED NOT NULL,
    aluno_id INT UNSIGNED NOT NULL,
    questao_id INT UNSIGNED NOT NULL,
    alternativa_id INT UNSIGNED NULL,
    resposta_texto TEXT NULL,
    nota DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    correta TINYINT(1) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_respostas_resultado (resultado_id),
    CONSTRAINT fk_respostas_resultado FOREIGN KEY (resultado_id) REFERENCES resultados_avaliacoes(id) ON DELETE CASCADE,
    CONSTRAINT fk_respostas_avaliacao FOREIGN KEY (avaliacao_id) REFERENCES avaliacoes(id) ON DELETE CASCADE,
    CONSTRAINT fk_respostas_aluno FOREIGN KEY (aluno_id) REFERENCES alunos(id) ON DELETE CASCADE,
    CONSTRAINT fk_respostas_questao FOREIGN KEY (questao_id) REFERENCES questoes(id) ON DELETE CASCADE,
    CONSTRAINT fk_respostas_alternativa FOREIGN KEY (alternativa_id) REFERENCES alternativas(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE certificados (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    aluno_id INT UNSIGNED NOT NULL,
    curso_id INT UNSIGNED NOT NULL,
    codigo VARCHAR(40) NOT NULL UNIQUE,
    arquivo VARCHAR(255) NULL,
    emitido_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    carga_horaria INT UNSIGNED NOT NULL DEFAULT 0,
    nome_aluno_snapshot VARCHAR(180) NOT NULL,
    nome_curso_snapshot VARCHAR(180) NOT NULL,
    instituicao_snapshot VARCHAR(180) NOT NULL,
    assinatura_snapshot VARCHAR(180) NULL,
    valido TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT fk_certificados_aluno FOREIGN KEY (aluno_id) REFERENCES alunos(id) ON DELETE CASCADE,
    CONSTRAINT fk_certificados_curso FOREIGN KEY (curso_id) REFERENCES cursos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE assinaturas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    aluno_id INT UNSIGNED NOT NULL,
    plano_id INT UNSIGNED NOT NULL,
    status ENUM('ativa','cancelada','suspensa','expirada') NOT NULL DEFAULT 'ativa',
    data_inicio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    data_fim DATETIME NULL,
    renovacao_automatica TINYINT(1) NOT NULL DEFAULT 0,
    proxima_cobranca DATETIME NULL,
    gateway VARCHAR(40) NULL,
    codigo_externo VARCHAR(150) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_assinaturas_aluno (aluno_id, status),
    CONSTRAINT fk_assinaturas_aluno FOREIGN KEY (aluno_id) REFERENCES alunos(id) ON DELETE CASCADE,
    CONSTRAINT fk_assinaturas_plano FOREIGN KEY (plano_id) REFERENCES planos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cupons (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(40) NOT NULL UNIQUE,
    descricao VARCHAR(180) NULL,
    tipo ENUM('percentual','valor') NOT NULL DEFAULT 'percentual',
    valor DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    limite_uso INT UNSIGNED NULL,
    usados INT UNSIGNED NOT NULL DEFAULT 0,
    valor_minimo DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    valido_de DATETIME NULL,
    valido_ate DATETIME NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pedidos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    aluno_id INT UNSIGNED NOT NULL,
    codigo VARCHAR(40) NOT NULL UNIQUE,
    status ENUM('carrinho','pendente','pago','cancelado','reembolsado') NOT NULL DEFAULT 'pendente',
    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    desconto DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    cupom_id INT UNSIGNED NULL,
    gateway VARCHAR(40) NOT NULL DEFAULT 'manual',
    paid_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_pedidos_aluno (aluno_id, status),
    INDEX idx_pedidos_status (status),
    CONSTRAINT fk_pedidos_aluno FOREIGN KEY (aluno_id) REFERENCES alunos(id) ON DELETE CASCADE,
    CONSTRAINT fk_pedidos_cupom FOREIGN KEY (cupom_id) REFERENCES cupons(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE produtos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(180) NOT NULL,
    tipo ENUM('curso','plano','pacote') NOT NULL DEFAULT 'curso',
    curso_id INT UNSIGNED NULL,
    plano_id INT UNSIGNED NULL,
    preco DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    descricao TEXT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_produtos_curso FOREIGN KEY (curso_id) REFERENCES cursos(id) ON DELETE CASCADE,
    CONSTRAINT fk_produtos_plano FOREIGN KEY (plano_id) REFERENCES planos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pacote_itens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    produto_id INT UNSIGNED NOT NULL,
    curso_id INT UNSIGNED NOT NULL,
    CONSTRAINT fk_pacote_produto FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE,
    CONSTRAINT fk_pacote_curso FOREIGN KEY (curso_id) REFERENCES cursos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE itens_pedido (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT UNSIGNED NOT NULL,
    item_tipo ENUM('curso','plano','pacote') NOT NULL DEFAULT 'curso',
    item_id INT UNSIGNED NOT NULL,
    nome VARCHAR(180) NOT NULL,
    preco DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    quantidade INT UNSIGNED NOT NULL DEFAULT 1,
    CONSTRAINT fk_itens_pedido FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pagamentos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT UNSIGNED NOT NULL,
    aluno_id INT UNSIGNED NOT NULL,
    gateway VARCHAR(40) NOT NULL DEFAULT 'manual',
    codigo_externo VARCHAR(190) NULL,
    metodo VARCHAR(60) NULL,
    valor DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status ENUM('pendente','aprovado','recusado','reembolsado','cancelado') NOT NULL DEFAULT 'pendente',
    payload JSON NULL,
    webhook_recebido TINYINT(1) NOT NULL DEFAULT 0,
    paid_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_pagamentos_pedido (pedido_id),
    INDEX idx_pagamentos_status (status),
    CONSTRAINT fk_pagamentos_pedido FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
    CONSTRAINT fk_pagamentos_aluno FOREIGN KEY (aluno_id) REFERENCES alunos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE comissoes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    professor_id INT UNSIGNED NOT NULL,
    curso_id INT UNSIGNED NOT NULL,
    pedido_id INT UNSIGNED NOT NULL,
    valor DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    percentual DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    status ENUM('pendente','pago') NOT NULL DEFAULT 'pendente',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    pago_em DATETIME NULL,
    CONSTRAINT fk_comissoes_professor FOREIGN KEY (professor_id) REFERENCES professores(id),
    CONSTRAINT fk_comissoes_curso FOREIGN KEY (curso_id) REFERENCES cursos(id),
    CONSTRAINT fk_comissoes_pedido FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE despesas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    descricao VARCHAR(180) NOT NULL,
    categoria VARCHAR(80) NULL,
    valor DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    data DATE NOT NULL,
    comprovante VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_despesas_data (data)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE comentarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    curso_id INT UNSIGNED NOT NULL,
    aula_id INT UNSIGNED NULL,
    conteudo TEXT NOT NULL,
    status ENUM('pendente','aprovado','rejeitado') NOT NULL DEFAULT 'pendente',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_comentarios_curso (curso_id, status),
    CONSTRAINT fk_comentarios_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_comentarios_curso FOREIGN KEY (curso_id) REFERENCES cursos(id) ON DELETE CASCADE,
    CONSTRAINT fk_comentarios_aula FOREIGN KEY (aula_id) REFERENCES aulas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE perguntas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    aluno_id INT UNSIGNED NOT NULL,
    professor_id INT UNSIGNED NULL,
    curso_id INT UNSIGNED NOT NULL,
    aula_id INT UNSIGNED NULL,
    assunto VARCHAR(180) NOT NULL,
    mensagem TEXT NOT NULL,
    resposta TEXT NULL,
    status ENUM('aberta','respondida','fechada') NOT NULL DEFAULT 'aberta',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    respondida_em DATETIME NULL,
    INDEX idx_perguntas_professor (professor_id, status),
    CONSTRAINT fk_perguntas_aluno FOREIGN KEY (aluno_id) REFERENCES alunos(id) ON DELETE CASCADE,
    CONSTRAINT fk_perguntas_professor FOREIGN KEY (professor_id) REFERENCES professores(id) ON DELETE SET NULL,
    CONSTRAINT fk_perguntas_curso FOREIGN KEY (curso_id) REFERENCES cursos(id) ON DELETE CASCADE,
    CONSTRAINT fk_perguntas_aula FOREIGN KEY (aula_id) REFERENCES aulas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE avaliacoes_cursos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    aluno_id INT UNSIGNED NOT NULL,
    curso_id INT UNSIGNED NOT NULL,
    nota TINYINT UNSIGNED NOT NULL,
    comentario TEXT NULL,
    status ENUM('pendente','aprovado','rejeitado') NOT NULL DEFAULT 'aprovado',
    moderado_em DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_avaliacao_curso (aluno_id, curso_id),
    INDEX idx_avaliacoes_status (status),
    CONSTRAINT fk_avcursos_aluno FOREIGN KEY (aluno_id) REFERENCES alunos(id) ON DELETE CASCADE,
    CONSTRAINT fk_avcursos_curso FOREIGN KEY (curso_id) REFERENCES cursos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE favoritos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    curso_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_favorito (usuario_id, curso_id),
    CONSTRAINT fk_favoritos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_favoritos_curso FOREIGN KEY (curso_id) REFERENCES cursos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE lista_desejos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    curso_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_desejo (usuario_id, curso_id),
    CONSTRAINT fk_desejos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_desejos_curso FOREIGN KEY (curso_id) REFERENCES cursos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notificacoes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NULL,
    titulo VARCHAR(180) NOT NULL,
    mensagem TEXT NOT NULL,
    tipo VARCHAR(30) NOT NULL DEFAULT 'info',
    lida TINYINT(1) NOT NULL DEFAULT 0,
    link VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_notificacoes_usuario (usuario_id, lida),
    CONSTRAINT fk_notificacoes_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE contatos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL,
    assunto VARCHAR(180) NULL,
    mensagem TEXT NOT NULL,
    lido TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE configuracoes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    chave VARCHAR(120) NOT NULL UNIQUE,
    valor LONGTEXT NULL,
    grupo VARCHAR(60) NOT NULL DEFAULT 'geral',
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE banners (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(180) NOT NULL,
    subtitulo TEXT NULL,
    imagem VARCHAR(255) NULL,
    link VARCHAR(255) NULL,
    texto_botao VARCHAR(80) NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    ordem INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE fundos_hero (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(120) NOT NULL DEFAULT '',
    imagem VARCHAR(255) NOT NULL,
    ordem INT UNSIGNED NOT NULL DEFAULT 0,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE depoimentos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    cargo VARCHAR(120) NULL,
    mensagem TEXT NOT NULL,
    foto VARCHAR(255) NULL,
    nota TINYINT UNSIGNED NOT NULL DEFAULT 5,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    ordem INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE faqs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pergunta VARCHAR(255) NOT NULL,
    resposta TEXT NOT NULL,
    ordem INT UNSIGNED NOT NULL DEFAULT 0,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE paginas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(180) NOT NULL,
    slug VARCHAR(180) NOT NULL UNIQUE,
    conteudo LONGTEXT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE menus (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    url VARCHAR(255) NOT NULL,
    alvo VARCHAR(20) NOT NULL DEFAULT '_self',
    local VARCHAR(30) NOT NULL DEFAULT 'principal',
    ordem INT UNSIGNED NOT NULL DEFAULT 0,
    ativo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NULL,
    acao VARCHAR(120) NOT NULL,
    modulo VARCHAR(80) NOT NULL,
    detalhes JSON NULL,
    ip VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_logs_data (created_at),
    INDEX idx_logs_usuario (usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE licencas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    instituicao VARCHAR(180) NOT NULL,
    cnpj_cpf VARCHAR(20) NULL,
    responsavel VARCHAR(180) NOT NULL,
    email_contato VARCHAR(190) NOT NULL,
    chave VARCHAR(80) NOT NULL UNIQUE,
    data_ativacao DATETIME NULL,
    data_vencimento DATETIME NULL,
    dias_contratados INT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('trial','ativa','suspensa','expirada','inativa') NOT NULL DEFAULT 'inativa',
    assinatura_hash VARCHAR(128) NULL,
    ultima_validacao DATETIME NULL,
    ultimo_dia_validado DATE NULL,
    validacao_remota TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE historico_licencas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    licenca_id INT UNSIGNED NOT NULL,
    usuario_id INT UNSIGNED NULL,
    acao VARCHAR(80) NOT NULL,
    dias_adicionados INT NOT NULL DEFAULT 0,
    data_inicio DATETIME NULL,
    data_fim DATETIME NULL,
    detalhes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_hlicencas_licenca (licenca_id),
    CONSTRAINT fk_hlicencas_licenca FOREIGN KEY (licenca_id) REFERENCES licencas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
