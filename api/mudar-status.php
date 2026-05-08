<?php
/**
 * API - Mudar status do agendamento (Admin)
 */
require_once '../config/database.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['sucesso' => false, 'erro' => 'Método não permitido']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$agendamento_id = intval($data['agendamento_id'] ?? 0);
$status = $data['status'] ?? '';
$forma_pagamento = $data['forma_pagamento'] ?? 'dinheiro';

$statusPermitidos = ['pendente', 'confirmado', 'concluido', 'cancelado', 'em_execucao', 'faltou', 'desmarcou', 'aguardando_pagamento'];

if (!$agendamento_id || !in_array($status, $statusPermitidos)) {
    echo json_encode(['sucesso' => false, 'erro' => 'Dados inválidos']);
    exit;
}

try {
    query("UPDATE agendamentos SET status = ? WHERE id = ?", [$status, $agendamento_id]);

    // Se marcou como concluído e foi enviada uma forma de pagamento, registrar pagamento e movimentação no caixa
    if ($status === 'concluido' && !empty($forma_pagamento)) {
        $agendamento = fetch("SELECT a.*, s.nome as servico_nome, s.preco 
                             FROM agendamentos a 
                             JOIN servicos s ON a.servico_id = s.id 
                             WHERE a.id = ?", [$agendamento_id]);

        if ($agendamento) {
            // 1. Registrar na tabela pagamentos (histórico do agendamento)
            $pagamentoExistente = fetch("SELECT * FROM pagamentos WHERE agendamento_id = ?", [$agendamento_id]);

            if (!$pagamentoExistente) {
                query("INSERT INTO pagamentos (agendamento_id, valor, forma_pagamento, status, data_pagamento)
                       VALUES (?, ?, ?, 'pago', NOW())",
                      [$agendamento_id, $agendamento['preco'], $forma_pagamento]);
            }

            // 2. Registrar na tabela caixa (fluxo de caixa real)
            // Verificar se já existe movimentação de caixa para este agendamento para evitar duplicidade
            $caixaExistente = fetch("SELECT * FROM caixa WHERE agendamento_id = ?", [$agendamento_id]);
            
            if (!$caixaExistente) {
                $descricao = "Serviço: " . $agendamento['servico_nome'];
                query("INSERT INTO caixa (tipo, descricao, valor, forma_pagamento, usuario_id, cliente_id, agendamento_id)
                       VALUES ('entrada', ?, ?, ?, ?, ?, ?)",
                      [$descricao, $agendamento['preco'], $forma_pagamento, $_SESSION['usuario_id'], $agendamento['usuario_id'], $agendamento_id]);
            }
        }
    }

    echo json_encode(['sucesso' => true]);
} catch (PDOException $e) {
    echo json_encode(['sucesso' => false, 'erro' => 'Erro ao atualizar status: ' . $e->getMessage()]);
}
