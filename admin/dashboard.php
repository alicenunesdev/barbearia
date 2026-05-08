<?php
/**
 * Dashboard Administrativo
 */
require_once '../includes/auth.php';
requireAdmin();

$pageTitle = 'Dashboard';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

// Estatísticas do dia
$hoje = date('Y-m-d');

$totalAgendamentosHoje = fetch("SELECT COUNT(*) as total FROM agendamentos WHERE DATE(data_hora) = ?", [$hoje])['total'];
$totalAgendamentosPendentes = fetch("SELECT COUNT(*) as total FROM agendamentos WHERE status = 'pendente'")['total'];
$totalClientes = fetch("SELECT COUNT(*) as total FROM usuarios WHERE tipo = 'cliente'")['total'];

$faturamentoHoje = fetch("
    SELECT COALESCE(SUM(s.preco), 0) as total
    FROM agendamentos a
    INNER JOIN servicos s ON a.servico_id = s.id
    WHERE DATE(a.data_hora) = ? AND a.status != 'cancelado'
", [$hoje])['total'];

$faturamentoMes = fetch("
    SELECT COALESCE(SUM(s.preco), 0) as total
    FROM agendamentos a
    INNER JOIN servicos s ON a.servico_id = s.id
    WHERE MONTH(a.data_hora) = MONTH(CURRENT_DATE()) AND YEAR(a.data_hora) = YEAR(CURRENT_DATE())
    AND a.status != 'cancelado'
")['total'];

// Próximos agendamentos
$proximosAgendamentos = fetchAll("
    SELECT a.*, u.nome as cliente_nome, s.nome as servico_nome
    FROM agendamentos a
    INNER JOIN usuarios u ON a.usuario_id = u.id
    INNER JOIN servicos s ON a.servico_id = s.id
    WHERE a.data_hora >= NOW() AND a.status != 'cancelado'
    ORDER BY a.data_hora
    LIMIT 10
");
?>

<div class="main-content fade-in">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 15px;">
        <h2 class="page-title" style="margin-bottom: 0;">Dashboard</h2>
        <div style="font-size: 14px; font-weight: 600; color: var(--primary-color); background: var(--primary-light); padding: 8px 16px; border-radius: 20px;">
            <i class="fas fa-calendar-alt"></i> <?= date('d/m/Y') ?>
        </div>
    </div>

    <div class="dashboard-stats grid-4">
        <div class="stat-card">
            <i class="fas fa-calendar-check"></i>
            <div class="stat-label">Agendamentos Hoje</div>
            <div class="stat-number"><?= $totalAgendamentosHoje ?></div>
        </div>
        <div class="stat-card">
            <i class="fas fa-clock"></i>
            <div class="stat-label">Pendentes</div>
            <div class="stat-number"><?= $totalAgendamentosPendentes ?></div>
        </div>
        <div class="stat-card">
            <i class="fas fa-users"></i>
            <div class="stat-label">Total Clientes</div>
            <div class="stat-number"><?= $totalClientes ?></div>
        </div>
        <div class="stat-card">
            <i class="fas fa-dollar-sign"></i>
            <div class="stat-label">Faturamento Hoje</div>
            <div class="stat-number" style="color: var(--success-color);">R$ <?= number_format($faturamentoHoje, 2, ',', '.') ?></div>
        </div>
    </div>

    <div class="grid-2" style="margin-bottom: 30px;">
        <div class="card" style="display: flex; flex-direction: column;">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-chart-line"></i> Resumo do Mês</h3>
            </div>
            <div style="padding: 10px 0; flex: 1;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 18px; padding-bottom: 10px; border-bottom: 1px solid var(--bg-color);">
                    <span style="color: var(--text-muted); font-weight: 500;">Faturamento Total</span>
                    <span style="font-weight: 700; color: var(--primary-color); font-size: 18px;">R$ <?= number_format($faturamentoMes, 2, ',', '.') ?></span>
                </div>
                <?php
                $agendamentosMes = fetch("SELECT COUNT(*) as total FROM agendamentos WHERE MONTH(data_hora) = MONTH(CURRENT_DATE()) AND YEAR(data_hora) = YEAR(CURRENT_DATE()) AND status != 'cancelado'")['total'];
                $ticketMedioMes = $agendamentosMes > 0 ? $faturamentoMes / $agendamentosMes : 0;
                ?>
                <div style="display: flex; justify-content: space-between; margin-bottom: 15px;">
                    <span style="color: var(--text-muted);">Total Atendimentos</span>
                    <span style="font-weight: 600;"><?= $agendamentosMes ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 20px;">
                    <span style="color: var(--text-muted);">Ticket Médio</span>
                    <span style="font-weight: 600;">R$ <?= number_format($ticketMedioMes, 2, ',', '.') ?></span>
                </div>
                <a href="faturamento.php" class="btn btn-outline btn-block" style="margin-top: auto;">Ver Financeiro Completo</a>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-star"></i> Serviços mais Procurados</h3>
            </div>
            <div style="padding: 10px 0;">
                <?php
                $topServicos = fetchAll("
                    SELECT s.nome, COUNT(a.id) as total
                    FROM agendamentos a
                    INNER JOIN servicos s ON a.servico_id = s.id
                    GROUP BY s.id
                    ORDER BY total DESC
                    LIMIT 4
                ");
                if (empty($topServicos)): ?>
                    <p style="text-align: center; color: var(--text-muted); padding: 20px;">Nenhum dado disponível.</p>
                <?php else:
                    foreach ($topServicos as $ts):
                ?>
                <div style="margin-bottom: 18px;">
                    <div style="display: flex; justify-content: space-between; font-size: 14px; margin-bottom: 8px;">
                        <span style="font-weight: 600; color: var(--text-color);"><?= $ts['nome'] ?></span>
                        <span style="color: var(--primary-color); font-weight: 700;"><?= $ts['total'] ?> atend.</span>
                    </div>
                    <div style="height: 8px; background: #f0f2f5; border-radius: 4px; overflow: hidden;">
                        <div style="height: 100%; width: <?= min(100, ($ts['total'] / max(1, $topServicos[0]['total'])) * 100) ?>%; background: var(--primary-gradient); border-radius: 4px;"></div>
                    </div>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-calendar-alt"></i> Próximos Agendamentos</h3>
            <a href="agenda.php" class="btn btn-primary btn-sm">Ver Agenda</a>
        </div>

        <?php if (empty($proximosAgendamentos)): ?>
            <div style="text-align: center; padding: 60px 20px;">
                <i class="fas fa-calendar-check" style="font-size: 40px; color: var(--border-color); margin-bottom: 15px;"></i>
                <p style="color: var(--text-muted);">Nenhum agendamento futuro para mostrar.</p>
            </div>
        <?php else: ?>
            <div class="grid-3" style="padding: 10px 0;">
                <?php foreach ($proximosAgendamentos as $a): ?>
                <div style="border: 1px solid var(--border-color); border-radius: 14px; padding: 16px; background: #fafbfc; transition: all 0.2s;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                        <div style="flex: 1; min-width: 0;">
                            <div style="font-size: 15px; font-weight: 700; color: var(--text-color); margin-bottom: 4px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                <?= $a['cliente_nome'] ?>
                            </div>
                            <div style="font-size: 13px; color: var(--primary-color); font-weight: 500;">
                                <i class="fas fa-cut"></i> <?= $a['servico_nome'] ?>
                            </div>
                        </div>
                        <div style="background: white; padding: 4px 8px; border-radius: 8px; border: 1px solid var(--border-color); text-align: center;">
                            <div style="font-size: 14px; font-weight: 800; color: var(--text-color);"><?= date('H:i', strtotime($a['data_hora'])) ?></div>
                            <div style="font-size: 10px; color: var(--text-muted); font-weight: 700;"><?= date('d/m', strtotime($a['data_hora'])) ?></div>
                        </div>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 12px; border-top: 1px dashed var(--border-color);">
                        <span class="agendamento-status <?= $a['status'] ?>" style="font-size: 10px;">
                            <?= ucfirst($a['status']) ?>
                        </span>
                        <a href="agenda.php?data=<?= date('Y-m-d', strtotime($a['data_hora'])) ?>" style="font-size: 12px; color: var(--primary-color); text-decoration: none; font-weight: 600;">
                            Ver detalhes <i class="fas fa-chevron-right" style="font-size: 10px;"></i>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
