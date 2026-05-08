<?php
/**
 * API - Cancelar agendamento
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

$agendamento_id = intval($data['agendamento_id'] ?? 0);

if (!$agendamento_id) {
    echo json_encode(['sucesso' => false, 'erro' => 'Dados inválidos']);
    exit;
}

// Verificar se o agendamento pertence ao usuário (ou é admin)
$agendamento = fetch("SELECT * FROM agendamentos WHERE id = ?", [$agendamento_id]);

if (!$agendamento) {
    echo json_encode(['sucesso' => false, 'erro' => 'Agendamento não encontrado']);
    exit;
}

if (!isAdmin() && $agendamento['usuario_id'] != $_SESSION['usuario_id']) {
    echo json_encode(['sucesso' => false, 'erro' => 'Acesso não permitido']);
    exit;
}

// Cancelar agendamento
try {
    query("UPDATE agendamentos SET status = 'cancelado' WHERE id = ?", [$agendamento_id]);
    echo json_encode(['sucesso' => true]);
} catch (PDOException $e) {
    echo json_encode(['sucesso' => false, 'erro' => 'Erro ao cancelar agendamento']);
}
