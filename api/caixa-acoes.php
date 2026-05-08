<?php
/**
 * API - Ações de Caixa (Admin)
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');
requireAdmin();

$data = json_decode(file_get_contents('php://input'), true);
$acao = $data['acao'] ?? '';
$id = intval($data['id'] ?? 0);

if (!$id || !in_array($acao, ['excluir', 'editar'])) {
    echo json_encode(['sucesso' => false, 'erro' => 'Dados inválidos']);
    exit;
}

try {
    // Verificar se a movimentação já está fechada
    $caixa = fetch("SELECT * FROM caixa WHERE id = ?", [$id]);
    if (!$caixa) {
        echo json_encode(['sucesso' => false, 'erro' => 'Movimentação não encontrada']);
        exit;
    }

    if ($caixa['fechamento_id'] !== null) {
        echo json_encode(['sucesso' => false, 'erro' => 'Esta movimentação já faz parte de um fechamento e não pode ser alterada.']);
        exit;
    }

    if ($acao === 'excluir') {
        query("DELETE FROM caixa WHERE id = ?", [$id]);
        echo json_encode(['sucesso' => true]);
    } elseif ($acao === 'editar') {
        $descricao = $data['descricao'] ?? '';
        $valor = floatval($data['valor'] ?? 0);
        $tipo = $data['tipo'] ?? 'entrada';

        if (empty($descricao) || $valor <= 0) {
            echo json_encode(['sucesso' => false, 'erro' => 'Descrição e valor são obrigatórios']);
            exit;
        }

        query("UPDATE caixa SET descricao = ?, valor = ?, tipo = ? WHERE id = ?", [$descricao, $valor, $tipo, $id]);
        echo json_encode(['sucesso' => true]);
    }

} catch (PDOException $e) {
    echo json_encode(['sucesso' => false, 'erro' => 'Erro: ' . $e->getMessage()]);
}
