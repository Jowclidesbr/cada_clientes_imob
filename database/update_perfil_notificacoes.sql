-- Script de atualização para adicionar funcionalidades de perfil e notificações
-- Execute este script no seu banco de dados existente

USE sistema_imobiliario;

-- Adicionar campos avatar e telefone na tabela usuarios (se não existirem)
ALTER TABLE usuarios 
ADD COLUMN IF NOT EXISTS avatar VARCHAR(255) DEFAULT NULL AFTER perfil,
ADD COLUMN IF NOT EXISTS telefone VARCHAR(20) AFTER avatar;

-- Criar tabela de notificações (se não existir)
CREATE TABLE IF NOT EXISTS notificacoes (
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
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_usuario_lida (usuario_id, lida),
    INDEX idx_data_criacao (data_criacao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Criar diretório de uploads para avatars
-- Nota: Você precisa criar manualmente a pasta: uploads/avatars/ com permissões de escrita

-- Inserir algumas notificações de exemplo para o admin (usuário ID 1)
INSERT INTO notificacoes (usuario_id, titulo, mensagem, tipo, icone, link) VALUES
(1, 'Bem-vindo ao Sistema', 'Seu perfil foi atualizado com sucesso! Agora você pode adicionar uma foto de perfil.', 'sucesso', 'fa-check-circle', '/admin/perfil.php'),
(1, 'Nova funcionalidade', 'Sistema de notificações ativado! Você receberá alertas importantes aqui.', 'info', 'fa-info-circle', NULL),
(1, 'Lembrete', 'Não esqueça de verificar os agendamentos de hoje.', 'aviso', 'fa-calendar-check', '/admin/agendamentos.php');

SELECT '✓ Tabelas criadas/atualizadas com sucesso!' as Status;
SELECT '✓ Notificações de exemplo inseridas!' as Status;
SELECT '⚠ Não esqueça de criar a pasta: uploads/avatars/' as Aviso;
