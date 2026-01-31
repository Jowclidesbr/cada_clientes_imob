-- Sistema de Gerenciamento Imobiliário
-- Database Schema

CREATE DATABASE IF NOT EXISTS sistema_imobiliario CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sistema_imobiliario;

-- Tabela de Usuários
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    senha VARCHAR(255) NOT NULL,
    perfil ENUM('admin', 'gerente', 'corretor', 'usuario') DEFAULT 'usuario',
    avatar VARCHAR(255) DEFAULT NULL,
    telefone VARCHAR(20),
    ativo TINYINT(1) DEFAULT 1,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de Clientes
CREATE TABLE clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(200) NOT NULL,
    cpf VARCHAR(14) UNIQUE,
    rg VARCHAR(20),
    data_nascimento DATE,
    nacionalidade VARCHAR(50),
    estado_civil ENUM('solteiro', 'casado', 'divorciado', 'viuvo', 'uniao_estavel') DEFAULT 'solteiro',
    profissao VARCHAR(100),
    email VARCHAR(100),
    telefone VARCHAR(20),
    celular VARCHAR(20),
    
    -- Endereço Residencial
    endereco_residencial VARCHAR(255),
    bairro_residencial VARCHAR(100),
    cidade_residencial VARCHAR(100),
    estado_residencial VARCHAR(2),
    cep_residencial VARCHAR(10),
    
    -- Dados Profissionais
    empresa VARCHAR(200),
    tempo_servico VARCHAR(50),
    endereco_comercial VARCHAR(255),
    cidade_comercial VARCHAR(100),
    estado_comercial VARCHAR(2),
    telefone_comercial VARCHAR(20),
    celular_comercial VARCHAR(20),
    salario DECIMAL(10,2),
    outras_rendas TEXT,
    
    -- Dados Bancários
    banco VARCHAR(100),
    agencia VARCHAR(20),
    conta VARCHAR(30),
    cliente_desde DATE,
    
    -- Veículos
    veiculos TEXT,
    
    -- Observações
    observacoes TEXT,
    
    -- Dados do Cônjuge
    nome_conjuge VARCHAR(200),
    cpf_conjuge VARCHAR(14),
    rg_conjuge VARCHAR(20),
    data_nascimento_conjuge DATE,
    nacionalidade_conjuge VARCHAR(50),
    estado_civil_conjuge VARCHAR(50),
    profissao_conjuge VARCHAR(100),
    email_conjuge VARCHAR(100),
    telefone_conjuge VARCHAR(20),
    celular_conjuge VARCHAR(20),
    endereco_conjuge VARCHAR(255),
    bairro_conjuge VARCHAR(100),
    cidade_conjuge VARCHAR(100),
    estado_conjuge VARCHAR(2),
    cep_conjuge VARCHAR(10),
    empresa_conjuge VARCHAR(200),
    tempo_servico_conjuge VARCHAR(50),
    endereco_comercial_conjuge VARCHAR(255),
    cidade_comercial_conjuge VARCHAR(100),
    estado_comercial_conjuge VARCHAR(2),
    telefone_comercial_conjuge VARCHAR(20),
    celular_comercial_conjuge VARCHAR(20),
    salario_conjuge DECIMAL(10,2),
    outras_rendas_conjuge TEXT,
    banco_conjuge VARCHAR(100),
    agencia_conjuge VARCHAR(20),
    conta_conjuge VARCHAR(30),
    cliente_desde_conjuge DATE,
    veiculos_conjuge TEXT,
    observacoes_conjuge TEXT,
    
    tipo ENUM('locatario', 'proprietario', 'ambos') DEFAULT 'locatario',
    data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    usuario_id INT,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de Proprietários (pode ser um cliente também)
CREATE TABLE proprietarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT,
    tipo_pessoa ENUM('fisica', 'juridica') DEFAULT 'fisica',
    nome_razao_social VARCHAR(200) NOT NULL,
    cpf_cnpj VARCHAR(18) UNIQUE,
    rg_ie VARCHAR(20),
    email VARCHAR(100),
    telefone VARCHAR(20),
    celular VARCHAR(20),
    endereco VARCHAR(255),
    bairro VARCHAR(100),
    cidade VARCHAR(100),
    estado VARCHAR(2),
    cep VARCHAR(10),
    banco VARCHAR(100),
    agencia VARCHAR(20),
    conta VARCHAR(30),
    pix VARCHAR(100),
    observacoes TEXT,
    data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de Propriedades
CREATE TABLE propriedades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    proprietario_id INT NOT NULL,
    codigo VARCHAR(50) UNIQUE,
    tipo ENUM('apartamento', 'casa', 'comercial', 'terreno', 'chacara', 'sitio', 'outros') NOT NULL,
    finalidade ENUM('venda', 'aluguel', 'ambos') DEFAULT 'aluguel',
    status ENUM('disponivel', 'alugado', 'vendido', 'reservado', 'manutencao') DEFAULT 'disponivel',
    
    -- Endereço
    endereco VARCHAR(255) NOT NULL,
    numero VARCHAR(20),
    complemento VARCHAR(100),
    bairro VARCHAR(100),
    cidade VARCHAR(100),
    estado VARCHAR(2),
    cep VARCHAR(10),
    
    -- Características
    area_total DECIMAL(10,2),
    area_construida DECIMAL(10,2),
    quartos INT DEFAULT 0,
    suites INT DEFAULT 0,
    banheiros INT DEFAULT 0,
    vagas_garagem INT DEFAULT 0,
    andar VARCHAR(20),
    
    -- Valores
    valor_venda DECIMAL(10,2),
    valor_aluguel DECIMAL(10,2),
    valor_condominio DECIMAL(10,2),
    valor_iptu DECIMAL(10,2),
    
    -- Descrição
    descricao TEXT,
    observacoes TEXT,
    
    -- Fotos (armazenar caminhos separados por vírgula)
    fotos TEXT,
    
    data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    usuario_id INT,
    FOREIGN KEY (proprietario_id) REFERENCES proprietarios(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de Contratos de Aluguel
CREATE TABLE contratos_aluguel (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero_contrato VARCHAR(50) UNIQUE NOT NULL,
    propriedade_id INT NOT NULL,
    cliente_id INT NOT NULL,
    data_inicio DATE NOT NULL,
    data_fim DATE NOT NULL,
    valor_aluguel DECIMAL(10,2) NOT NULL,
    valor_condominio DECIMAL(10,2),
    valor_iptu DECIMAL(10,2),
    taxa_administracao DECIMAL(5,2) DEFAULT 10.00 COMMENT 'Percentual de receita da imobiliária (8-12%)',
    dia_vencimento INT DEFAULT 10,
    duracao_meses INT DEFAULT 12,
    reajuste_percentual DECIMAL(5,2),
    tipo_reajuste ENUM('anual', 'semestral', 'mensal') DEFAULT 'anual',
    observacoes TEXT,
    status ENUM('ativo', 'finalizado', 'cancelado') DEFAULT 'ativo',
    data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    usuario_id INT,
    FOREIGN KEY (propriedade_id) REFERENCES propriedades(id),
    FOREIGN KEY (cliente_id) REFERENCES clientes(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de Contratos de Venda
CREATE TABLE contratos_venda (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero_contrato VARCHAR(50) UNIQUE NOT NULL,
    propriedade_id INT NOT NULL,
    cliente_id INT NOT NULL,
    data_venda DATE NOT NULL,
    valor_venda DECIMAL(10,2) NOT NULL,
    valor_entrada DECIMAL(10,2),
    forma_pagamento ENUM('vista', 'financiamento', 'parcelado', 'misto') DEFAULT 'vista',
    numero_parcelas INT DEFAULT 1,
    valor_parcela DECIMAL(10,2),
    taxa_comissao DECIMAL(5,2) DEFAULT 6.00 COMMENT 'Percentual de receita da imobiliária (5-6% padrão, 6-10% rural)',
    observacoes TEXT,
    status ENUM('ativo', 'concluido', 'cancelado') DEFAULT 'ativo',
    data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    usuario_id INT,
    FOREIGN KEY (propriedade_id) REFERENCES propriedades(id),
    FOREIGN KEY (cliente_id) REFERENCES clientes(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de Transações Financeiras
CREATE TABLE transacoes_financeiras (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo ENUM('entrada', 'saida') NOT NULL,
    categoria ENUM('aluguel', 'venda', 'comissao', 'condominio', 'iptu', 'manutencao', 'taxa', 'outros') NOT NULL,
    descricao VARCHAR(255) NOT NULL,
    valor DECIMAL(10,2) NOT NULL,
    data_vencimento DATE NOT NULL,
    data_pagamento DATE,
    status ENUM('pendente', 'pago', 'atrasado', 'cancelado') DEFAULT 'pendente',
    forma_pagamento ENUM('dinheiro', 'transferencia', 'pix', 'cheque', 'cartao', 'boleto') DEFAULT 'transferencia',
    
    -- Relacionamentos
    propriedade_id INT,
    cliente_id INT,
    contrato_aluguel_id INT,
    contrato_venda_id INT,
    usuario_id INT,
    
    observacoes TEXT,
    data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (propriedade_id) REFERENCES propriedades(id),
    FOREIGN KEY (cliente_id) REFERENCES clientes(id),
    FOREIGN KEY (contrato_aluguel_id) REFERENCES contratos_aluguel(id),
    FOREIGN KEY (contrato_venda_id) REFERENCES contratos_venda(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de Comissões
CREATE TABLE comissoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    corretor_id INT NOT NULL,
    tipo ENUM('aluguel', 'venda') NOT NULL,
    contrato_aluguel_id INT,
    contrato_venda_id INT,
    valor_base DECIMAL(10,2) NOT NULL,
    percentual DECIMAL(5,2) NOT NULL,
    valor_comissao DECIMAL(10,2) NOT NULL,
    data_vencimento DATE NOT NULL,
    data_pagamento DATE,
    status ENUM('pendente', 'pago', 'cancelado') DEFAULT 'pendente',
    observacoes TEXT,
    data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (corretor_id) REFERENCES usuarios(id),
    FOREIGN KEY (contrato_aluguel_id) REFERENCES contratos_aluguel(id),
    FOREIGN KEY (contrato_venda_id) REFERENCES contratos_venda(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de Cobranças de Aluguel
CREATE TABLE cobrancas_aluguel (
    id INT AUTO_INCREMENT PRIMARY KEY,
    contrato_aluguel_id INT NOT NULL,
    cliente_id INT NOT NULL,
    propriedade_id INT NOT NULL,
    mes_referencia VARCHAR(7) NOT NULL COMMENT 'Formato YYYY-MM',
    data_vencimento DATE NOT NULL,
    valor_aluguel DECIMAL(10,2) NOT NULL,
    valor_condominio DECIMAL(10,2),
    valor_iptu DECIMAL(10,2),
    valor_total DECIMAL(10,2) NOT NULL,
    status ENUM('pendente', 'enviada', 'paga', 'atrasada', 'cancelada') DEFAULT 'pendente',
    data_geracao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_envio_email DATETIME,
    data_pagamento DATE,
    observacoes TEXT,
    FOREIGN KEY (contrato_aluguel_id) REFERENCES contratos_aluguel(id) ON DELETE CASCADE,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id),
    FOREIGN KEY (propriedade_id) REFERENCES propriedades(id),
    UNIQUE KEY unique_cobranca (contrato_aluguel_id, mes_referencia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de Configurações do Sistema
CREATE TABLE configuracoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    chave VARCHAR(100) UNIQUE NOT NULL,
    valor TEXT,
    descricao TEXT,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Inserir configurações padrão de e-mail
INSERT INTO configuracoes (chave, valor, descricao) VALUES
('email_metodo', 'phpmail', 'Método de envio de e-mail: phpmail, smtp'),
('email_smtp_host', '', 'Servidor SMTP'),
('email_smtp_port', '587', 'Porta SMTP'),
('email_smtp_usuario', '', 'Usuário SMTP'),
('email_smtp_senha', '', 'Senha SMTP'),
('email_smtp_seguranca', 'tls', 'Segurança SMTP: tls, ssl'),
('email_remetente', '', 'E-mail do remetente'),
('email_remetente_nome', 'Sistema Imobiliário', 'Nome do remetente'),
('empresa_nome', 'Imobiliária', 'Nome da empresa'),
('empresa_endereco', '', 'Endereço da empresa'),
('empresa_telefone', '', 'Telefone da empresa'),
('empresa_email', '', 'E-mail da empresa'),
('empresa_cnpj', '', 'CNPJ da empresa'),
('empresa_logo', '', 'Logo da empresa');

-- Tabela de Notificações/Mensagens
CREATE TABLE notificacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    titulo VARCHAR(200) NOT NULL,
    mensagem TEXT NOT NULL,
    tipo ENUM('info', 'aviso', 'alerta', 'sucesso') DEFAULT 'info',
    icone VARCHAR(50) DEFAULT 'fa-bell',
    link VARCHAR(255),
    lida TINYINT(1) DEFAULT 0,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_leitura DATETIME,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Inserir usuário admin padrão (senha: admin123)
INSERT INTO usuarios (nome, email, senha, perfil) VALUES
('Administrador', 'admin@imobiliaria.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');
