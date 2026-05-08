<?php
/**
 * API - Fechar Caixa (Admin)
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['sucesso' => false, 'erro' => 'Método não permitido']);
    exit;
}

if (!validateCSRFHeader()) {
    echo json_encode(['sucesso' => false, 'erro' => 'Erro de segurança (CSRF)']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$tipo = $data['tipo'] ?? 'diario'; // diario, semanal, mensal

$hoje = date('Y-m-d');

switch ($tipo) {
    case 'diario':
        $data_inicio = $hoje . ' 00:00:00';
        $data_fim = $hoje . ' 23:59:59';
        break;
    case 'semanal':
        $data_inicio = date('Y-m-d', strtotime('monday this week')) . ' 00:00:00';
        $data_fim = $hoje . ' 23:59:59';
        break;
    case 'mensal':
        $data_inicio = date('Y-m-01') . ' 00:00:00';
        $data_fim = $hoje . ' 23:59:59';
        break;
    default:
        echo json_encode(['sucesso' => false, 'erro' => 'Tipo de fechamento inválido']);
        exit;
}

try {
    // 1. Buscar movimentações que ainda não foram fechadas no período
    $movimentacoes = fetchAll("
        SELECT * FROM caixa 
        WHERE data_movimentacao BETWEEN ? AND ? 
        AND fechamento_id IS NULL
    ", [$data_inicio, $data_fim]);

    if (empty($movimentacoes)) {
        echo json_encode(['sucesso' => false, 'erro' => 'Nenhuma movimentação pendente para fechar neste período.']);
        exit;
    }

    $totalEntradas = 0;
    $totalSaidas = 0;

    foreach ($movimentacoes as $m) {
        if ($m['tipo'] === 'entrada') {
            $totalEntradas += $m['valor'];
        } else {
            $totalSaidas += $m['valor'];
        }
    }

    $saldo = $totalEntradas - $totalSaidas;

    // 2. Criar registro de fechamento
    query("INSERT INTO fechamentos (tipo, data_inicio, data_fim, total_entradas, total_saidas, saldo)
           VALUES (?, ?, ?, ?, ?, ?)",
          [$tipo, $data_inicio, $data_fim, $totalEntradas, $totalSaidas, $saldo]);
    
    $fechamento_id = lastInsertId();

    // 3. Vincular movimentações ao fechamento
    query("UPDATE caixa SET fechamento_id = ? 
           WHERE data_movimentacao BETWEEN ? AND ? 
           AND fechamento_id IS NULL",
          [$fechamento_id, $data_inicio, $data_fim]);

    echo json_encode([
        'sucesso' => true, 
        'fechamento_id' => $fechamento_id,
        'resumo' => [
            'entradas' => $totalEntradas,
            'saidas' => $totalSaidas,
            'saldo' => $saldo
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode(['sucesso' => false, 'erro' => 'Erro ao realizar fechamento: ' . $e->getMessage()]);
}
