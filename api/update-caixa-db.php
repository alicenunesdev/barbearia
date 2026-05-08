<?php
require_once '../config/database.php';

try {
    // Criar tabela de movimentações de caixa
    query("CREATE TABLE IF NOT EXISTS caixa (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tipo ENUM('entrada', 'saida') NOT NULL,
        descricao VARCHAR(255) NOT NULL,
        valor DECIMAL(10,2) NOT NULL,
        forma_pagamento ENUM('pix', 'credito', 'debito', 'dinheiro'),
        data_movimentacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        usuario_id INT,
        agendamento_id INT,
        fechamento_id INT,
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
        FOREIGN KEY (agendamento_id) REFERENCES agendamentos(id),
        FOREIGN KEY (fechamento_id) REFERENCES fechamentos(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Criar tabela de fechamentos
    query("CREATE TABLE IF NOT EXISTS fechamentos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tipo ENUM('diario', 'semanal', 'mensal') NOT NULL,
        data_inicio DATE NOT NULL,
        data_fim DATE NOT NULL,
        total_entradas DECIMAL(10,2) NOT NULL,
        total_saidas DECIMAL(10,2) NOT NULL,
        saldo DECIMAL(10,2) NOT NULL,
        criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Adicionar coluna foto na tabela usuarios se não existir
    query("ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS foto VARCHAR(255) NULL");

    // Adicionar coluna status na tabela caixa se não existir
    query("ALTER TABLE caixa ADD COLUMN IF NOT EXISTS fechamento_id INT");

    echo "Banco de dados atualizado com sucesso!";
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage();
}
