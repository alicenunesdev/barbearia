<?php
/**
 * API - Lançar movimentação no caixa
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
$tipo = $data['tipo'] ?? 'entrada';
$descricao = $data['descricao'] ?? '';
$valor = floatval($data['valor'] ?? 0);
$forma_pagamento = $data['forma_pagamento'] ?? 'dinheiro';
$status_pagto = $data['status_pagto'] ?? 'pago';
$usuario_id = $_SESSION['usuario_id'];
$cliente_id = intval($data['cliente_id'] ?? 0);

if (!$valor || !$tipo) {
    echo json_encode(['sucesso' => false, 'erro' => 'Dados inválidos']);
    exit;
}

try {
    // Verificar se já existe lançamento para este agendamento
    if ($agendamento_id) {
        $caixaExistente = fetch("SELECT * FROM caixa WHERE agendamento_id = ?", [$agendamento_id]);

        if ($caixaExistente) {
            echo json_encode(['sucesso' => false, 'erro' => 'Já existe um lançamento no caixa para este agendamento']);
            exit;
        }
    }

    // Lançar no caixa apenas se status for "pago"
    if ($status_pagto === 'pago') {
        query("INSERT INTO caixa (tipo, descricao, valor, forma_pagamento, usuario_id, cliente_id, agendamento_id)
               VALUES ('entrada', ?, ?, ?, ?, ?, ?)",
              [$descricao, $valor, $forma_pagamento, $usuario_id, $cliente_id, $agendamento_id]);
    }

    // Registrar na tabela pagamentos
    if ($agendamento_id) {
        $pagamentoExistente = fetch("SELECT * FROM pagamentos WHERE agendamento_id = ?", [$agendamento_id]);

        if (!$pagamentoExistente) {
            query("INSERT INTO pagamentos (agendamento_id, valor, forma_pagamento, status, data_pagamento)
                   VALUES (?, ?, ?, ?, NOW())",
                  [$agendamento_id, $valor, $forma_pagamento, $status_pagto]);
        }
    }

    echo json_encode(['sucesso' => true]);
} catch (PDOException $e) {
    echo json_encode(['sucesso' => false, 'erro' => 'Erro ao lançar no caixa: ' . $e->getMessage()]);
}
