<?php
/**
 * Gestão de Clientes
 */
require_once '../includes/auth.php';
requireAdmin();

$pageTitle = 'Clientes';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

// Filtros de período
$dataInicio = $_GET['data_inicio'] ?? date('Y-m-01');
$dataFim = $_GET['data_fim'] ?? date('Y-m-t');

// Buscar clientes com faturamento no período
$clientes = fetchAll("
    SELECT
        u.*,
        COUNT(a.id) as total_agendamentos,
        COALESCE(SUM(CASE WHEN a.status IN ('concluido', 'confirmado') THEN s.preco ELSE 0 END), 0) as faturamento_periodo,
        COUNT(CASE WHEN a.status IN ('concluido', 'confirmado') THEN 1 END) as total_atendimentos_periodo
    FROM usuarios u
    LEFT JOIN agendamentos a ON u.id = a.usuario_id
        AND DATE(a.data_hora) BETWEEN ? AND ?
    LEFT JOIN servicos s ON a.servico_id = s.id
    WHERE u.tipo = 'cliente'
    GROUP BY u.id
    ORDER BY faturamento_periodo DESC, u.nome
", [$dataInicio, $dataFim]);

// Total geral do período
$totalGeral = fetch("
    SELECT COALESCE(SUM(s.preco), 0) as total
    FROM agendamentos a
    INNER JOIN servicos s ON a.servico_id = s.id
    INNER JOIN usuarios u ON a.usuario_id = u.id
    WHERE u.tipo = 'cliente'
    AND DATE(a.data_hora) BETWEEN ? AND ?
    AND a.status IN ('concluido', 'confirmado')
", [$dataInicio, $dataFim])['total'];
?>

<div class="main-content fade-in">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px;">
        <h2 class="page-title" style="margin-bottom: 0;">Clientes</h2>
        <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            <button class="btn btn-success" onclick="exportarCSV()">
                <i class="fas fa-file-csv"></i> Exportar CSV
            </button>
            <button class="btn btn-primary" onclick="openModal('modalNovoCliente')">
                <i class="fas fa-user-plus"></i> Novo Cliente
            </button>
        </div>
    </div>

    <?php
    if (isset($_SESSION['sucesso'])):
    ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i>
        <?= $_SESSION['sucesso'] ?>
    </div>
    <?php
        unset($_SESSION['sucesso']);
    endif;

    if (isset($_SESSION['erro'])):
    ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i>
        <?= $_SESSION['erro'] ?>
    </div>
    <?php
        unset($_SESSION['erro']);
    endif;
    ?>

    <!-- Filtros de Período -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-filter"></i> Filtrar Período</h3>
        </div>
        <form method="GET" style="padding: 20px;">
            <div style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
                <div class="form-group" style="flex: 1; min-width: 150px; margin-bottom: 0;">
                    <label class="form-label">Data Início</label>
                    <input type="date" name="data_inicio" class="form-control" value="<?= $dataInicio ?>">
                </div>
                <div class="form-group" style="flex: 1; min-width: 150px; margin-bottom: 0;">
                    <label class="form-label">Data Fim</label>
                    <input type="date" name="data_fim" class="form-control" value="<?= $dataFim ?>">
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Filtrar
                </button>
                <a href="clientes.php" class="btn btn-warning">
                    <i class="fas fa-undo"></i> Limpar
                </a>
            </div>
        </form>
    </div>

    <!-- Resumo do Período -->
    <div class="dashboard-stats">
        <div class="stat-card" style="border-left-color: var(--success-color);">
            <div class="stat-label">Faturamento Total (Período)</div>
            <div class="stat-number" style="color: var(--success-color);">R$ <?= number_format($totalGeral, 2, ',', '.') ?></div>
            <div style="font-size: 11px; color: var(--text-muted);"><?= date('d/m', strtotime($dataInicio)) ?> a <?= date('d/m', strtotime($dataFim)) ?></div>
        </div>
        <div class="stat-card" style="border-left-color: var(--primary-color);">
            <div class="stat-label">Total Clientes</div>
            <div class="stat-number"><?= count($clientes) ?></div>
            <div style="font-size: 11px; color: var(--text-muted);">Clientes cadastrados</div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-users"></i> Lista de Clientes</h3>
        </div>
        <div class="table-responsive">
            <table class="table" id="tabela-clientes">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>CPF</th>
                        <th>Email</th>
                        <th>Telefone</th>
                        <th>Agendamentos (Total)</th>
                        <th>Atend. (Período)</th>
                        <th>Faturamento (Período)</th>
                        <th>Cadastro</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clientes as $c): ?>
                    <tr>
                        <td><?= $c['nome'] ?></td>
                        <td><?= $c['cpf'] ?? '-' ?></td>
                        <td><?= $c['email'] ?></td>
                        <td><?= $c['telefone'] ?? '-' ?></td>
                        <td><?= $c['total_agendamentos'] ?></td>
                        <td><?= $c['total_atendimentos_periodo'] ?></td>
                        <td style="font-weight: 700; color: var(--success-color);">
                            R$ <?= number_format($c['faturamento_periodo'], 2, ',', '.') ?>
                        </td>
                        <td><?= date('d/m/Y', strtotime($c['criado_em'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Novo Cliente -->
    <div class="modal" id="modalNovoCliente">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Cadastrar Novo Cliente</h3>
                <button class="modal-close" onclick="closeModal('modalNovoCliente')">&times;</button>
            </div>
            <form action="/barbearia/api/admin-cliente.php" method="POST">
                <div class="form-group">
                    <label class="form-label">Nome Completo</label>
                    <input type="text" name="nome" class="form-control" required placeholder="Ex: João Silva">
                </div>
                <div class="form-group">
                    <label class="form-label">CPF</label>
                    <input type="text" name="cpf" class="form-control" required placeholder="000.000.000-00" id="cpf_admin">
                </div>
                <div class="form-group">
                    <label class="form-label">E-mail (Opcional)</label>
                    <input type="email" name="email" class="form-control" placeholder="Ex: joao@email.com">
                </div>
                <div class="form-group">
                    <label class="form-label">Telefone/WhatsApp</label>
                    <input type="text" name="telefone" class="form-control" required placeholder="Ex: (11) 99999-9999">
                </div>
                <div class="form-group">
                    <label class="form-label">Senha de Acesso (Para o App)</label>
                    <input type="password" name="senha" class="form-control" required placeholder="Mínimo 6 caracteres">
                </div>
                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-save"></i> Salvar Cliente
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function exportarCSV() {
    const tabela = document.getElementById('tabela-clientes');
    let csv = [];

    // Cabeçalho
    const headers = [];
    tabela.querySelectorAll('thead th').forEach(th => {
        headers.push(th.textContent.trim());
    });
    csv.push(headers.join(';'));

    // Dados
    tabela.querySelectorAll('tbody tr').forEach(tr => {
        const row = [];
        tr.querySelectorAll('td').forEach(td => {
            row.push(td.textContent.trim().replace('.', '').replace(',', '.'));
        });
        csv.push(row.join(';'));
    });

    // Download
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = 'clientes_faturamento_<?= date('Y-m-d') ?>.csv';
    link.click();
}

// Máscara CPF
document.getElementById('cpf_admin')?.addEventListener('input', function(e) {
    let v = e.target.value.replace(/\D/g, '');
    v = v.replace(/(\d{3})(\d)/, '$1.$2');
    v = v.replace(/(\d{3})(\d)/, '$1.$2');
    v = v.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
    e.target.value = v.slice(0, 14);
});
</script>

<?php require_once '../includes/footer.php'; ?>
