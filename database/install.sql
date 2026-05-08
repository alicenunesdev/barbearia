-- Instalação Rápida - Barbearia
-- Execute este script no MySQL Workbench ou phpMyAdmin

-- Criar banco de dados
CREATE DATABASE IF NOT EXISTS barbearia CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE barbearia;

-- Dropar tabelas existentes (CUIDADO: isso apaga todos os dados!)
DROP TABLE IF EXISTS pagamentos;
DROP TABLE IF EXISTS agendamentos;
DROP TABLE IF EXISTS configuracoes;
DROP TABLE IF EXISTS servicos;
DROP TABLE IF EXISTS usuarios;

-- Tabela de usuários
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    senha VARCHAR(255) NOT NULL,
    telefone VARCHAR(20),
    tipo ENUM('admin', 'cliente') DEFAULT 'cliente',
    ativo TINYINT(1) DEFAULT 1,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de serviços
CREATE TABLE servicos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    descricao TEXT,
    preco DECIMAL(10,2) NOT NULL,
    duracao_minutos INT NOT NULL DEFAULT 30,
    ativo BOOLEAN DEFAULT TRUE,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de agendamentos
CREATE TABLE agendamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    servico_id INT NOT NULL,
    data_hora DATETIME NOT NULL,
    status ENUM('pendente', 'confirmado', 'cancelado', 'concluido') DEFAULT 'pendente',
    observacoes TEXT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (servico_id) REFERENCES servicos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de configurações
CREATE TABLE configuracoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    chave VARCHAR(50) UNIQUE NOT NULL,
    valor TEXT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de pagamentos
CREATE TABLE pagamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    agendamento_id INT NOT NULL,
    valor DECIMAL(10,2) NOT NULL,
    forma_pagamento ENUM('dinheiro', 'cartao_credito', 'cartao_debito', 'pix') DEFAULT 'dinheiro',
    status ENUM('pendente', 'pago', 'cancelado') DEFAULT 'pendente',
    data_pagamento DATETIME,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (agendamento_id) REFERENCES agendamentos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Inserir administrador supremo
-- Senha: admin123 (hash gerado com password_hash do PHP)
INSERT INTO usuarios (nome, email, senha, telefone, tipo, ativo) VALUES
('Administrador Supremo', 'admin@barbearia.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '(11) 99999-9999', 'admin', 1);

-- Inserir serviços padrão
INSERT INTO servicos (nome, descricao, preco, duracao_minutos, ativo) VALUES
('Corte de Cabelo', 'Corte tradicional tesoura ou máquina', 35.00, 30, 1),
('Barba', 'Barba completa com toalha quente', 25.00, 20, 1),
('Cabelo + Barba', 'Combo corte de cabelo e barba', 50.00, 45, 1),
('Pezinho/Sobrancelha', 'Acabamento de pezinho ou desenho de sobrancelha', 10.00, 10, 1),
('Pigmentação', 'Pigmentação de barba ou cabelo', 40.00, 30, 1),
('Corte Infantil', 'Corte de cabelo para crianças até 10 anos', 30.00, 30, 1);

-- Inserir configurações padrão
INSERT INTO configuracoes (chave, valor) VALUES
('nome_barbearia', 'Barbearia Estilo & Classe'),
('horario_inicio', '09:00'),
('horario_fim', '20:00'),
('intervalo_minutos', '30'),
('dias_funcionamento', '1,2,3,4,5,6');

-- Verificar instalação
SELECT '=== INSTALAÇÃO CONCLUÍDA ===' as Mensagem;
SELECT 'Login: admin@barbearia.com' as Email;
SELECT 'Senha: admin123' as Senha;
