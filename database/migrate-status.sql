-- Migração: Adicionar novos status na tabela agendamentos
USE barbearia;

ALTER TABLE agendamentos
MODIFY COLUMN status ENUM('pendente', 'confirmado', 'em_execucao', 'aguardando_pagamento', 'concluido', 'cancelado', 'faltou', 'desmarcou') DEFAULT 'pendente';

-- Adicionar coluna forma_pagamento na tabela caixa se não existir
ALTER TABLE caixa
ADD COLUMN IF NOT EXISTS forma_pagamento ENUM('pix', 'credito', 'debito', 'dinheiro');

-- Adicionar coluna agendamento_id na tabela caixa se não existir
ALTER TABLE caixa
ADD COLUMN IF NOT EXISTS agendamento_id INT;

-- Adicionar coluna fechamento_id na tabela caixa se não existir
ALTER TABLE caixa
ADD COLUMN IF NOT EXISTS fechamento_id INT;

-- Adicionar coluna cliente_id na tabela caixa se não existir
ALTER TABLE caixa
ADD COLUMN IF NOT EXISTS cliente_id INT;

-- Criar tabela fechamentos se não existir
CREATE TABLE IF NOT EXISTS fechamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo ENUM('diario', 'semanal', 'mensal') NOT NULL,
    data_inicio DATE NOT NULL,
    data_fim DATE NOT NULL,
    total_entradas DECIMAL(10,2) NOT NULL,
    total_saidas DECIMAL(10,2) NOT NULL,
    saldo DECIMAL(10,2) NOT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
