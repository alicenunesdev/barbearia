<?php
/**
 * Migração: Atualizar estrutura do banco para novos status
 */
require_once '../config/database.php';

try {
    // Atualizar ENUM de status na tabela agendamentos
    query("ALTER TABLE agendamentos
           MODIFY COLUMN status ENUM('pendente', 'confirmado', 'em_execucao', 'aguardando_pagamento', 'concluido', 'cancelado', 'faltou', 'desmarcou') DEFAULT 'pendente'");

    // Adicionar coluna forma_pagamento na tabela caixa
    query("ALTER TABLE caixa
           ADD COLUMN IF NOT EXISTS forma_pagamento ENUM('pix', 'credito', 'debito', 'dinheiro')");

    // Adicionar coluna agendamento_id na tabela caixa
    query("ALTER TABLE caixa
           ADD COLUMN IF NOT EXISTS agendamento_id INT");

    // Adicionar coluna fechamento_id na tabela caixa
    query("ALTER TABLE caixa
           ADD COLUMN IF NOT EXISTS fechamento_id INT");

    // Criar tabela fechamentos se não existir
    query("CREATE TABLE IF NOT EXISTS fechamentos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tipo ENUM('diario', 'semanal', 'mensal') NOT NULL,
        data_inicio DATE NOT NULL,
        data_fim DATE NOT NULL,
        total_entradas DECIMAL(10,2) NOT NULL,
        total_saidas DECIMAL(10,2) NOT NULL,
        saldo DECIMAL(10,2) NOT NULL,
        criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Criar tabela pagamentos se não existir
    query("CREATE TABLE IF NOT EXISTS pagamentos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        agendamento_id INT NOT NULL,
        valor DECIMAL(10,2) NOT NULL,
        forma_pagamento ENUM('pix', 'credito', 'debito', 'dinheiro') DEFAULT 'dinheiro',
        status ENUM('pendente', 'pago', 'cancelado') DEFAULT 'pendente',
        data_pagamento DATETIME,
        criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (agendamento_id) REFERENCES agendamentos(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    echo "Migração realizada com sucesso!";
} catch (PDOException $e) {
    echo "Erro na migração: " . $e->getMessage();
}
?>
