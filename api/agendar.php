<?php
/**
 * API - Criar agendamento
 */
require_once '../config/database.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['sucesso' => false, 'erro' => 'Usuário não autenticado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['sucesso' => false, 'erro' => 'Método não permitido']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$usuario_id = $_SESSION['usuario_id'];
$servico_id = intval($data['servico_id'] ?? 0);
$data_hora = $data['data_hora'] ?? '';
$nome_para_quem = $data['nome_para_quem'] ?? null;

if (!$servico_id || !$data_hora) {
    echo json_encode(['sucesso' => false, 'erro' => 'Dados inválidos']);
    exit;
}

// Verificar se horário já está ocupado (qualquer status exceto cancelado/falta/desmarcou)
$verificacao = fetch("
    SELECT COUNT(*) as total FROM agendamentos
    WHERE DATE(data_hora) = DATE(?) AND TIME(data_hora) = TIME(?)
    AND status NOT IN ('cancelado', 'faltou', 'desmarcou')
", [$data_hora, $data_hora]);

if ($verificacao['total'] > 0) {
    echo json_encode(['sucesso' => false, 'erro' => 'Horário já está ocupado']);
    exit;
}

// Criar agendamento
try {
    query("INSERT INTO agendamentos (usuario_id, servico_id, data_hora, status, nome_para_quem) VALUES (?, ?, ?, 'pendente', ?)",
          [$usuario_id, $servico_id, $data_hora, $nome_para_quem]);

    echo json_encode(['sucesso' => true]);
} catch (PDOException $e) {
    echo json_encode(['sucesso' => false, 'erro' => 'Erro ao criar agendamento: ' . $e->getMessage()]);
}
