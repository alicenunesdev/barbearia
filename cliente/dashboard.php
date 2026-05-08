<?php
/**
 * Dashboard do Cliente
 */
require_once '../includes/auth.php';
requireLogin();

$pageTitle = 'Início';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

$usuario_id = $_SESSION['usuario_id'];

// Buscar próximo agendamento
$proximoAgendamento = fetch("
    SELECT a.*, s.nome as servico_nome, s.preco
    FROM agendamentos a
    JOIN servicos s ON a.servico_id = s.id
    WHERE a.usuario_id = ? AND a.data_hora >= NOW() AND a.status IN ('pendente', 'confirmado')
    ORDER BY a.data_hora ASC
    LIMIT 1
", [$usuario_id]);

// Buscar estatísticas
$stats = fetch("
    SELECT
        COUNT(*) as total,
        SUM(CASE WHEN status = 'concluido' THEN 1 ELSE 0 END) as concluidos,
        SUM(CASE WHEN status = 'cancelado' THEN 1 ELSE 0 END) as cancelados
    FROM agendamentos
    WHERE usuario_id = ?
", [$usuario_id]);

// Buscar histórico recente (últimos 5)
$historico = fetchAll("
    SELECT a.*, s.nome as servico_nome
    FROM agendamentos a
    JOIN servicos s ON a.servico_id = s.id
    WHERE a.usuario_id = ?
    ORDER BY a.data_hora DESC
    LIMIT 5
", [$usuario_id]);

// Buscar configurações
$configs = fetchAll("SELECT * FROM configuracoes");
$config = [];
foreach ($configs as $c) {
    $config[$c['chave']] = $c['valor'];
}
$nomeBarbearia = $config['nome_barbearia'] ?? 'Barbearia';
?>

<div class="main-content fade-in">
    <div class="welcome-section" style="margin-bottom: 30px;">
        <h2 class="page-title" style="margin-bottom: 5px;">Olá, <?= explode(' ', $_SESSION['usuario_nome'])[0] ?>! 👋</h2>
        <p style="color: var(--text-muted);">Bem-vindo à <?= $nomeBarbearia ?>. O que vamos fazer hoje?</p>
    </div>

    <!-- Stats Grid -->
    <div class="dashboard-stats">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="stat-label">Total de Visitas</div>
            <div class="stat-number"><?= $stats['total'] ?? 0 ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="color: var(--success-color); background: rgba(16, 185, 129, 0.1);">
                <i class="fas fa-check-double"></i>
            </div>
            <div class="stat-label">Concluídos</div>
            <div class="stat-number"><?= $stats['concluidos'] ?? 0 ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="color: var(--primary-color); background: var(--primary-light);">
                <i class="fas fa-star"></i>
            </div>
            <div class="stat-label">Pontos Fidelidade</div>
            <div class="stat-number"><?= ($stats['concluidos'] ?? 0) * 10 ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="color: var(--danger-color); background: rgba(239, 68, 68, 0.1);">
                <i class="fas fa-times-circle"></i>
            </div>
            <div class="stat-label">Cancelados</div>
            <div class="stat-number"><?= $stats['cancelados'] ?? 0 ?></div>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 24px;">
        <!-- Lado Esquerdo -->
        <div class="left-column">
            <!-- Próximo Agendamento -->
            <div class="card" style="border-left: 5px solid var(--primary-color);">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-clock"></i> Próximo Agendamento</h3>
                    <?php if ($proximoAgendamento): ?>
                        <span class="agendamento-status <?= $proximoAgendamento['status'] ?>">
                            <?= ucfirst($proximoAgendamento['status']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <?php if ($proximoAgendamento): ?>
                    <div style="display: flex; align-items: center; gap: 20px; padding: 10px 0;">
                        <div style="background: var(--primary-light); padding: 15px; border-radius: 12px; text-align: center; min-width: 80px;">
                            <div style="font-size: 12px; font-weight: 700; color: var(--primary-color); text-transform: uppercase;">
                                <?= date('M', strtotime($proximoAgendamento['data_hora'])) ?>
                            </div>
                            <div style="font-size: 24px; font-weight: 800; color: var(--primary-color);">
                                <?= date('d', strtotime($proximoAgendamento['data_hora'])) ?>
                            </div>
                        </div>
                        <div>
                            <h4 style="font-size: 18px; margin-bottom: 5px;"><?= $proximoAgendamento['servico_nome'] ?></h4>
                            <p style="color: var(--text-muted); font-size: 14px;">
                                <i class="far fa-clock"></i> <?= date('H:i', strtotime($proximoAgendamento['data_hora'])) ?>
                                <span style="margin: 0 10px;">•</span>
                                <i class="fas fa-coins"></i> R$ <?= number_format($proximoAgendamento['preco'], 2, ',', '.') ?>
                            </p>
                        </div>
                    </div>
                    <div style="margin-top: 20px; display: flex; gap: 10px;">
                        <a href="meus-agendamentos.php" class="btn btn-outline btn-block">Ver Detalhes</a>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 30px 0;">
                        <i class="far fa-calendar-times" style="font-size: 40px; color: var(--text-muted); margin-bottom: 15px; display: block;"></i>
                        <p style="color: var(--text-muted);">Você não possui agendamentos futuros.</p>
                        <a href="agenda.php" class="btn btn-primary" style="margin-top: 20px;">
                            <i class="fas fa-plus"></i> Agendar Agora
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Ações Rápidas -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-bolt"></i> Ações Rápidas</h3>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px;">
                    <a href="agenda.php" class="btn btn-primary btn-block" style="height: auto; padding: 20px; flex-direction: column;">
                        <i class="fas fa-calendar-plus" style="font-size: 24px; margin-bottom: 10px;"></i>
                        Novo Agendamento
                    </a>
                    <a href="meus-agendamentos.php" class="btn btn-outline btn-block" style="height: auto; padding: 20px; flex-direction: column; border-color: var(--border-color); color: var(--text-color);">
                        <i class="fas fa-history" style="font-size: 24px; margin-bottom: 10px; color: var(--primary-color);"></i>
                        Ver Histórico
                    </a>
                    <a href="perfil.php" class="btn btn-outline btn-block" style="height: auto; padding: 20px; flex-direction: column; border-color: var(--border-color); color: var(--text-color);">
                        <i class="fas fa-user-cog" style="font-size: 24px; margin-bottom: 10px; color: var(--primary-color);"></i>
                        Meu Perfil
                    </a>
                </div>
            </div>
        </div>

        <!-- Lado Direito -->
        <div class="right-column">
            <!-- Histórico Recente -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-history"></i> Atividades Recentes</h3>
                </div>
                <div class="recent-activities">
                    <?php if (empty($historico)): ?>
                        <p style="color: var(--text-muted); text-align: center; padding: 20px;">Nenhuma atividade recente.</p>
                    <?php else: ?>
                        <?php foreach ($historico as $h): ?>
                            <div style="display: flex; gap: 15px; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid var(--border-color);">
                                <div style="width: 40px; height: 40px; border-radius: 10px; background: var(--bg-color); display: flex; align-items: center; justify-content: center; color: var(--primary-color);">
                                    <i class="fas fa-cut"></i>
                                </div>
                                <div>
                                    <p style="font-size: 14px; font-weight: 600;"><?= $h['servico_nome'] ?></p>
                                    <p style="font-size: 12px; color: var(--text-muted);">
                                        <?= date('d/m/Y H:i', strtotime($h['data_hora'])) ?>
                                    </p>
                                    <span class="agendamento-status <?= $h['status'] ?>" style="font-size: 9px; padding: 2px 8px; margin-top: 5px;">
                                        <?= ucfirst($h['status']) ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Informações da Barbearia -->
            <div class="card" style="background: var(--primary-gradient); color: white;">
                <h3 style="font-size: 18px; margin-bottom: 15px;">Horário de Funcionamento</h3>
                <div style="font-size: 14px; opacity: 0.9;">
                    <p style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <span>Segunda - Sexta</span>
                        <span><?= $config['horario_inicio'] ?? '09:00' ?> - <?= $config['horario_fim'] ?? '20:00' ?></span>
                    </p>
                    <p style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <span>Sábado</span>
                        <span>09:00 - 18:00</span>
                    </p>
                    <p style="display: flex; justify-content: space-between;">
                        <span>Domingo</span>
                        <span>Fechado</span>
                    </p>
                </div>
                <hr style="margin: 20px 0; border: none; border-top: 1px solid rgba(255,255,255,0.2);">
                <p style="font-size: 13px; text-align: center;">
                    <i class="fas fa-location-dot"></i> <?= $config['endereco'] ?? 'Rua da Barbearia, 123' ?>
                </p>
            </div>
        </div>
    </div>
</div>

<style>
@media (max-width: 992px) {
    div[style*="grid-template-columns: 1.5fr 1fr"] {
        grid-template-columns: 1fr !important;
    }
}
</style>

<?php require_once '../includes/footer.php'; ?>
