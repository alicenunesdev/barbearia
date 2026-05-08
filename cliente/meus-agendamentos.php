<?php
/**
 * Meus Agendamentos - Cliente
 */
require_once '../includes/auth.php';
requireLogin();

$pageTitle = 'Meus Agendamentos';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

$usuario_id = $_SESSION['usuario_id'];

// Buscar agendamentos do cliente
$agendamentos = fetchAll("
    SELECT a.*, s.nome as servico_nome, s.preco, s.duracao_minutos
    FROM agendamentos a
    INNER JOIN servicos s ON a.servico_id = s.id
    WHERE a.usuario_id = ?
    ORDER BY a.data_hora DESC
", [$usuario_id]);

// Categorizar agendamentos
$pendentes = array_filter($agendamentos, fn($a) => $a['status'] === 'pendente');
$ativos = array_filter($agendamentos, fn($a) => in_array($a['status'], ['confirmado', 'em_execucao', 'aguardando_pagamento']));
$arquivados = array_filter($agendamentos, fn($a) => in_array($a['status'], ['concluido', 'cancelado', 'faltou', 'desmarcou']));
?>

<div class="main-content fade-in">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <div>
            <h2 class="page-title" style="margin-bottom: 0;">Meus Horários</h2>
            <p style="font-size: 13px; color: var(--text-muted);">Gerencie seus compromissos na barbearia</p>
        </div>
        <a href="agenda.php" class="btn btn-primary" style="border-radius: 12px; box-shadow: 0 4px 12px rgba(0, 86, 179, 0.2);">
            <i class="fas fa-calendar-plus"></i> Novo Agendamento
        </a>
    </div>

    <?php if (empty($agendamentos)): ?>
        <div class="card" style="border-radius: 20px;">
            <div style="text-align: center; padding: 60px 20px;">
                <div style="width: 100px; height: 100px; background: var(--bg-color); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 24px; color: var(--text-muted);">
                    <i class="fas fa-calendar-times" style="font-size: 40px;"></i>
                </div>
                <h3 style="margin-bottom: 10px; color: var(--text-color);">Nenhum agendamento encontrado</h3>
                <p style="color: var(--text-muted); max-width: 300px; margin: 0 auto 24px;">Você ainda não realizou nenhum agendamento. Que tal marcar um horário agora?</p>
                <a href="agenda.php" class="btn btn-primary">
                    <i class="fas fa-calendar-plus"></i> Agendar Primeiro Horário
                </a>
            </div>
        </div>
    <?php else: ?>
        
        <!-- SEÇÃO: PENDENTES -->
        <?php if (!empty($pendentes)): ?>
        <div class="section-container">
            <h3 class="section-title"><i class="fas fa-clock" style="color: var(--warning-color);"></i> Aguardando Aprovação</h3>
            <div class="agendamentos-grid">
                <?php foreach ($pendentes as $a): ?>
                    <?php renderAgendamentoCard($a); ?>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- SEÇÃO: ATIVOS -->
        <?php if (!empty($ativos)): ?>
        <div class="section-container" style="margin-top: 30px;">
            <h3 class="section-title"><i class="fas fa-check-circle" style="color: var(--success-color);"></i> Próximos Horários</h3>
            <div class="agendamentos-grid">
                <?php foreach ($ativos as $a): ?>
                    <?php renderAgendamentoCard($a); ?>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- SEÇÃO: ARQUIVADOS (MINIMALISTA) -->
        <?php if (!empty($arquivados)): ?>
        <div class="section-container" style="margin-top: 40px;">
            <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--border-color); padding-bottom: 10px; margin-bottom: 15px;">
                <h3 class="section-title" style="margin-bottom: 0; font-size: 15px; color: var(--text-muted);">
                    <i class="fas fa-history"></i> Histórico & Cancelados
                </h3>
                <button class="btn-toggle-archive" onclick="toggleArchive()">
                    <span id="btnText">Mostrar</span> <i class="fas fa-chevron-down" id="btnIcon"></i>
                </button>
            </div>
            
            <div id="archiveContent" style="display: none;">
                <div class="archive-list">
                    <?php foreach ($arquivados as $a): ?>
                    <div class="archive-item">
                        <div class="archive-date">
                            <span class="day"><?= date('d', strtotime($a['data_hora'])) ?></span>
                            <span class="month"><?= date('M', strtotime($a['data_hora'])) ?></span>
                        </div>
                        <div class="archive-info">
                            <div class="name"><?= $a['servico_nome'] ?></div>
                            <div class="time"><?= date('H:i', strtotime($a['data_hora'])) ?></div>
                        </div>
                        <div class="archive-status">
                            <span class="badge-mini <?= $a['status'] ?>"><?= ucfirst($a['status']) ?></span>
                        </div>
                        <div class="archive-price">R$ <?= number_format($a['preco'], 2, ',', '.') ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

    <?php endif; ?>
</div>

<?php
/**
 * Helper para renderizar card de agendamento
 */
function renderAgendamentoCard($a) {
    ?>
    <div class="card agendamento-card-modern" style="padding: 0; overflow: hidden; border-radius: 18px; border: 1px solid #edf2f7; box-shadow: 0 4px 6px rgba(0,0,0,0.02);">
        <div style="display: flex; height: 100%;">
            <div class="date-strip <?= $a['status'] ?>">
                <span class="month"><?= date('M', strtotime($a['data_hora'])) ?></span>
                <span class="day"><?= date('d', strtotime($a['data_hora'])) ?></span>
            </div>
            <div style="flex: 1; padding: 20px;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                    <div>
                        <h4 style="font-size: 16px; font-weight: 700; color: #2d3748; margin-bottom: 2px;"><?= $a['servico_nome'] ?></h4>
                        <div style="font-size: 13px; color: var(--text-muted); display: flex; align-items: center; gap: 10px;">
                            <span><i class="far fa-clock"></i> <?= date('H:i', strtotime($a['data_hora'])) ?></span>
                            <span><i class="fas fa-coins"></i> R$ <?= number_format($a['preco'], 2, ',', '.') ?></span>
                        </div>
                    </div>
                    <span class="agendamento-status <?= $a['status'] ?>" style="font-size: 10px; padding: 4px 10px;">
                        <?= ucfirst($a['status']) ?>
                    </span>
                </div>

                <?php if (isset($a['nome_para_quem']) && $a['nome_para_quem']): ?>
                    <div style="background: var(--bg-color); padding: 8px 12px; border-radius: 10px; font-size: 12px; margin-bottom: 15px; display: inline-flex; align-items: center; gap: 8px; border: 1px solid #edf2f7;">
                        <i class="fas fa-user-friends" style="color: var(--primary-color);"></i> 
                        <span>Para: <strong><?= $a['nome_para_quem'] ?></strong></span>
                    </div>
                <?php endif; ?>

                <?php if ($a['status'] === 'pendente' || $a['status'] === 'confirmado'): ?>
                <div style="margin-top: 15px;">
                    <button class="btn-cancel-mini" onclick="cancelarAgendamento(<?= $a['id'] ?>)">
                        <i class="fas fa-times-circle"></i> Cancelar Agendamento
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php
}
?>

<style>
.section-title {
    font-size: 17px;
    font-weight: 700;
    color: #1a202c;
    margin-bottom: 18px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.agendamentos-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 20px;
}

.date-strip {
    width: 75px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    border-right: 1px solid #f0f0f5;
    background: #f8fafc;
}

.date-strip.confirmado { background: #eef4ff; }
.date-strip.confirmado .day, .date-strip.confirmado .month { color: var(--primary-color); }
.date-strip.pendente { background: #fffcf0; }
.date-strip.pendente .day, .date-strip.pendente .month { color: #b7791f; }

.date-strip .month { font-size: 11px; font-weight: 800; text-transform: uppercase; opacity: 0.7; }
.date-strip .day { font-size: 24px; font-weight: 800; }

.btn-cancel-mini {
    width: 100%;
    padding: 10px;
    background: #fff5f5;
    border: 1px solid #feb2b2;
    border-radius: 10px;
    color: #c53030;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}

.btn-cancel-mini:hover {
    background: #feb2b2;
    color: white;
}

/* Estilo Arquivo Minimalista */
.btn-toggle-archive {
    background: none;
    border: none;
    color: var(--primary-color);
    font-weight: 700;
    font-size: 13px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 5px;
}

.archive-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.archive-item {
    display: flex;
    align-items: center;
    padding: 12px 15px;
    background: white;
    border-radius: 12px;
    border: 1px solid #f0f0f5;
    gap: 15px;
}

.archive-date {
    display: flex;
    flex-direction: column;
    align-items: center;
    min-width: 40px;
    border-right: 1px solid #f0f0f5;
    padding-right: 15px;
}

.archive-date .day { font-weight: 800; font-size: 16px; color: #4a5568; }
.archive-date .month { font-size: 9px; text-transform: uppercase; font-weight: 700; color: #a0aec0; }

.archive-info { flex: 1; }
.archive-info .name { font-weight: 700; font-size: 14px; color: #2d3748; }
.archive-info .time { font-size: 12px; color: #a0aec0; }

.badge-mini {
    font-size: 9px;
    padding: 2px 8px;
    border-radius: 20px;
    font-weight: 700;
    text-transform: uppercase;
    background: #edf2f7;
    color: #4a5568;
}

.badge-mini.concluido { background: #f0fff4; color: #276749; }
.badge-mini.cancelado, .badge-mini.faltou, .badge-mini.desmarcou { background: #fff5f5; color: #c53030; }

.archive-price {
    font-size: 13px;
    font-weight: 700;
    color: #718096;
}

@media (max-width: 480px) {
    .agendamentos-grid { grid-template-columns: 1fr; }
    .archive-item { flex-wrap: wrap; }
    .archive-price { width: 100%; text-align: right; border-top: 1px solid #f0f0f5; padding-top: 5px; }
}
</style>

<script>
function toggleArchive() {
    const content = document.getElementById('archiveContent');
    const text = document.getElementById('btnText');
    const icon = document.getElementById('btnIcon');
    
    if (content.style.display === 'none') {
        content.style.display = 'block';
        text.textContent = 'Ocultar';
        icon.classList.remove('fa-chevron-down');
        icon.classList.add('fa-chevron-up');
    } else {
        content.style.display = 'none';
        text.textContent = 'Mostrar';
        icon.classList.remove('fa-chevron-up');
        icon.classList.add('fa-chevron-down');
    }
}

async function cancelarAgendamento(id) {
    Swal.fire({
        title: 'Cancelar Agendamento?',
        text: "Deseja realmente cancelar este horário?",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Sim, cancelar!',
        cancelButtonText: 'Não, manter',
        customClass: { popup: 'rounded-popup' }
    }).then(async (result) => {
        if (result.isConfirmed) {
            Swal.showLoading();
            try {
                const result = await apiRequest('/barbearia/api/cancelar.php', 'POST', { agendamento_id: id });

                if (result.sucesso) {
                    Swal.fire({
                        title: 'Cancelado!',
                        text: 'Seu agendamento foi cancelado.',
                        icon: 'success'
                    }).then(() => location.reload());
                } else {
                    Swal.fire('Erro!', result.erro, 'error');
                }
            } catch (e) {
                Swal.fire('Erro!', 'Não foi possível cancelar o agendamento.', 'error');
            }
        }
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>
