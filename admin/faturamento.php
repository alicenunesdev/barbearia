<?php
/**
 * Página de Faturamento Completo
 */
require_once '../includes/auth.php';
requireAdmin();

$pageTitle = 'Financeiro';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

// Filtros de Data
$dataInicio = $_GET['data_inicio'] ?? date('Y-m-01');
$dataFim = $_GET['data_fim'] ?? date('Y-m-t');

// 1. Faturamento Total (Agendamentos Concluídos)
$stats = fetch("
    SELECT 
        COALESCE(SUM(s.preco), 0) as total_bruto,
        COUNT(a.id) as total_atendimentos
    FROM agendamentos a
    INNER JOIN servicos s ON a.servico_id = s.id
    WHERE DATE(a.data_hora) BETWEEN ? AND ?
    AND a.status = 'concluido'
", [$dataInicio, $dataFim]);

$faturamentoAgendamentos = $stats['total_bruto'];
$totalAtendimentos = $stats['total_atendimentos'];

// 1.1 Entradas e Saídas Manuais (Caixa)
$statsCaixa = fetch("
    SELECT 
        COALESCE(SUM(CASE WHEN tipo = 'entrada' THEN valor ELSE 0 END), 0) as entradas_manuais,
        COALESCE(SUM(CASE WHEN tipo = 'saida' THEN valor ELSE 0 END), 0) as saidas_manuais
    FROM caixa
    WHERE DATE(data_movimentacao) BETWEEN ? AND ?
", [$dataInicio, $dataFim]);

$faturamentoManual = $statsCaixa['entradas_manuais'];
$saidasManuais = $statsCaixa['saidas_manuais'];

$faturamentoTotal = $faturamentoAgendamentos + $faturamentoManual;

// 3. Gastos / Despesas (apenas saídas reais do caixa)
$totalDespesas = $saidasManuais;

$lucroLiquido = $faturamentoTotal - $totalDespesas;
$ticketMedio = $totalAtendimentos > 0 ? $faturamentoAgendamentos / $totalAtendimentos : 0;

// 2. Faturamento por Forma de Pagamento (Agendamentos + Manual)
$pagamentos = [];
$pagamentos[] = [
    'forma' => 'Agendamentos',
    'qtd' => $totalAtendimentos,
    'total' => $faturamentoAgendamentos
];
$pagamentos[] = [
    'forma' => 'Entradas Manuais (Caixa)',
    'qtd' => fetch("SELECT COUNT(*) as qtd FROM caixa WHERE tipo = 'entrada' AND DATE(data_movimentacao) BETWEEN ? AND ?", [$dataInicio, $dataFim])['qtd'],
    'total' => $faturamentoManual
];
?>

<div class="main-content fade-in">
    <h2 class="page-title">Relatório Financeiro Detalhado</h2>

    <!-- Filtros -->
    <div class="card">
        <form method="GET" style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
            <div class="form-group" style="margin-bottom: 0; flex: 1; min-width: 150px;">
                <label class="form-label">Data Início</label>
                <input type="date" name="data_inicio" class="form-control" value="<?= $dataInicio ?>">
            </div>
            <div class="form-group" style="margin-bottom: 0; flex: 1; min-width: 150px;">
                <label class="form-label">Data Fim</label>
                <input type="date" name="data_fim" class="form-control" value="<?= $dataFim ?>">
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-sync"></i> Atualizar Relatório
            </button>
        </form>
    </div>

    <!-- Resumo Visão Geral -->
    <div class="dashboard-stats">
        <div class="stat-card" style="border-left-color: var(--primary-color);">
            <div class="stat-label">Faturamento Bruto</div>
            <div class="stat-number">R$ <?= number_format($faturamentoTotal, 2, ',', '.') ?></div>
            <div style="font-size: 11px; color: var(--success-color);"><i class="fas fa-plus"></i> Entrada total</div>
        </div>
        <div class="stat-card" style="border-left-color: var(--danger-color);">
            <div class="stat-label">Total Despesas</div>
            <div class="stat-number" style="color: var(--danger-color);">R$ <?= number_format($totalDespesas, 2, ',', '.') ?></div>
            <div style="font-size: 11px; color: var(--text-muted);">Saídas do caixa</div>
        </div>
        <div class="stat-card" style="border-left-color: var(--success-color);">
            <div class="stat-label">Lucro Líquido</div>
            <div class="stat-number" style="color: var(--success-color);">R$ <?= number_format($lucroLiquido, 2, ',', '.') ?></div>
            <div style="font-size: 11px; color: var(--success-color);">Disponível</div>
        </div>
        <div class="stat-card" style="border-left-color: var(--warning-color);">
            <div class="stat-label">Ticket Médio</div>
            <div class="stat-number">R$ <?= number_format($ticketMedio, 2, ',', '.') ?></div>
            <div style="font-size: 11px; color: var(--text-muted);">Média p/ cliente</div>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 20px;">
        <!-- Distribuição de Entradas -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-coins"></i> Entradas por Pagamento</h3>
            </div>
            <table class="table">
                <thead>
                    <tr>
                        <th>Forma</th>
                        <th>Qtd</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pagamentos as $p): ?>
                    <tr>
                        <td><?= $p['forma'] ?></td>
                        <td><?= $p['qtd'] ?></td>
                        <td>R$ <?= number_format($p['total'], 2, ',', '.') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Análise de Despesas -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-file-invoice-dollar"></i> Detalhamento de Saídas</h3>
            </div>
            <div style="padding: 10px 0;">
                <div style="display: flex; justify-content: space-between; font-weight: 700;">
                    <span>TOTAL DE SAÍDAS (Caixa)</span>
                    <span style="color: var(--danger-color);">R$ <?= number_format($totalDespesas, 2, ',', '.') ?></span>
                </div>
                <div style="margin-top: 15px; font-size: 13px; color: var(--text-muted);">
                    <i class="fas fa-info-circle"></i> As saídas são lançadas manualmente pelo Controle de Caixa
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
