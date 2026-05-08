<?php
/**
 * Painel do Barbeiro - Gestão Completa de Cortes
 */
require_once '../includes/auth.php';
requireAdmin();

$pageTitle = 'Painel do Barbeiro';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

$dataHoje = date('Y-m-d');

// Buscar apenas agendamentos do dia (exceto cancelados)
$agendamentosHoje = fetchAll("
    SELECT a.*, u.nome as cliente_nome, u.telefone, s.nome as servico_nome, s.preco,
           (SELECT id FROM caixa WHERE agendamento_id = a.id LIMIT 1) as caixa_id
    FROM agendamentos a
    INNER JOIN usuarios u ON a.usuario_id = u.id
    INNER JOIN servicos s ON a.servico_id = s.id
    WHERE DATE(a.data_hora) = ? AND a.status NOT IN ('cancelado', 'faltou', 'desmarcou')
    ORDER BY a.data_hora
", [$dataHoje]);

// Separar por status
$emExecucao = array_filter($agendamentosHoje, fn($a) => $a['status'] === 'em_execucao');
$aguardandoPagto = array_filter($agendamentosHoje, fn($a) => $a['status'] === 'aguardando_pagamento');
$pendentes = array_filter($agendamentosHoje, fn($a) => !in_array($a['status'], ['em_execucao', 'aguardando_pagamento', 'concluido']));
$emExecucao = array_values($emExecucao);
$aguardandoPagto = array_values($aguardandoPagto);
$pendentes = array_values($pendentes);

// Totais
$totalConcluidos = fetch("SELECT COUNT(*) as total FROM agendamentos WHERE DATE(data_hora) = ? AND status = 'concluido'", [$dataHoje])['total'];
$faturamentoDia = fetch("SELECT COALESCE(SUM(s.preco), 0) as total FROM agendamentos a INNER JOIN servicos s ON a.servico_id = s.id WHERE DATE(a.data_hora) = ? AND a.status = 'concluido'", [$dataHoje])['total'];
?>

<div class="main-content fade-in" style="padding: 15px; max-width: 850px; margin: 0 auto; padding-bottom: 90px;">
    <!-- Header Profissional -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; background: white; padding: 15px 20px; border-radius: 18px; border: 1px solid #e5e7eb; box-shadow: 0 4px 12px rgba(0,0,0,0.02);">
        <div>
            <h2 style="margin: 0; font-size: 18px; font-weight: 800; color: #1f2937;">
                Painel do Barbeiro
            </h2>
            <div style="font-size: 12px; color: var(--text-muted); font-weight: 600;">
                <i class="fas fa-calendar-alt" style="margin-right: 4px;"></i> <?= date('d/m/Y') ?>
            </div>
        </div>
        <div style="text-align: right;">
            <div style="font-size: 10px; text-transform: uppercase; font-weight: 800; color: #6b7280; letter-spacing: 0.5px; margin-bottom: 2px;">Cortes Hoje</div>
            <div style="font-size: 24px; font-weight: 800; color: var(--primary-color); line-height: 1;"><?= $totalConcluidos ?></div>
        </div>
    </div>

    <!-- AGUARDANDO PAGAMENTO -->
    <?php if (!empty($aguardandoPagto)): ?>
    <div style="margin-bottom: 25px;">
        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 15px;">
            <div style="width: 8px; height: 8px; background: #8b5cf6; border-radius: 50%; box-shadow: 0 0 10px rgba(139, 92, 246, 0.4);"></div>
            <span style="font-size: 12px; font-weight: 800; color: #6d28d9; text-transform: uppercase; letter-spacing: 0.5px;">Aguardando Pagamento</span>
        </div>
        <?php foreach ($aguardandoPagto as $a): ?>
        <div style="background: white; border: 2px solid #ddd6fe; border-radius: 20px; padding: 20px; margin-bottom: 12px; box-shadow: 0 4px 15px rgba(139, 92, 246, 0.08);">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div style="flex: 1; min-width: 0;">
                    <div style="font-weight: 800; font-size: 18px; color: #1f2937; margin-bottom: 4px;"><?= $a['cliente_nome'] ?></div>
                    <div style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
                        <span style="font-size: 13px; color: #6b7280; font-weight: 600;"><i class="fas fa-cut" style="margin-right: 5px; color: #8b5cf6;"></i><?= $a['servico_nome'] ?></span>
                        <span style="font-size: 13px; color: #8b5cf6; font-weight: 700;"><i class="fas fa-clock" style="margin-right: 5px;"></i><?= date('H:i', strtotime($a['data_hora'])) ?></span>
                    </div>
                </div>
                <div style="text-align: right; margin-left: 20px;">
                    <div style="font-weight: 800; color: #7c3aed; font-size: 20px; margin-bottom: 10px;">R$ <?= number_format($a['preco'], 2, ',', '.') ?></div>
                    <button class="btn" onclick="finalizarCorte(<?= $a['id'] ?>, <?= $a['preco'] ?>, '<?= addslashes($a['cliente_nome']) ?>', '<?= addslashes($a['servico_nome']) ?>', <?= $a['caixa_id'] ? 'true' : 'false' ?>, 'aguardando_pagamento')"
                            style="background: #8b5cf6; color: white; padding: 12px 20px; border-radius: 12px; font-weight: 700; font-size: 14px; border: none; box-shadow: 0 4px 12px rgba(139, 92, 246, 0.3);">
                        <i class="fas fa-dollar-sign"></i> Pagar
                    </button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- EM EXECUÇÃO -->
    <?php if (!empty($emExecucao)): ?>
    <div style="margin-bottom: 25px;">
        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 15px;">
            <div style="width: 8px; height: 8px; background: #f59e0b; border-radius: 50%; animation: pulseAnim 1.5s infinite;"></div>
            <span style="font-size: 12px; font-weight: 800; color: #b45309; text-transform: uppercase; letter-spacing: 0.5px;">Atendimento Atual</span>
        </div>
        <?php foreach ($emExecucao as $a): ?>
        <div style="background: white; border: 2px solid #fde68a; border-radius: 20px; padding: 20px; margin-bottom: 12px; box-shadow: 0 4px 15px rgba(245, 158, 11, 0.08);">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div style="flex: 1; min-width: 0;">
                    <div style="font-weight: 800; font-size: 18px; color: #1f2937; margin-bottom: 4px;"><?= $a['cliente_nome'] ?></div>
                    <div style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
                        <span style="font-size: 13px; color: #6b7280; font-weight: 600;"><i class="fas fa-cut" style="margin-right: 5px; color: #f59e0b;"></i><?= $a['servico_nome'] ?></span>
                        <span style="font-size: 13px; color: #d97706; font-weight: 700;"><i class="fas fa-clock" style="margin-right: 5px;"></i><?= date('H:i', strtotime($a['data_hora'])) ?></span>
                    </div>
                </div>
                <button class="btn" onclick="finalizarCorte(<?= $a['id'] ?>, <?= $a['preco'] ?>, '<?= addslashes($a['cliente_nome']) ?>', '<?= addslashes($a['servico_nome']) ?>', <?= $a['caixa_id'] ? 'true' : 'false' ?>, 'em_execucao')"
                        style="background: #10b981; color: white; padding: 12px 20px; border-radius: 12px; font-weight: 700; font-size: 14px; border: none; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);">
                    <i class="fas fa-dollar-sign"></i> Finalizar
                </button>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- PRÓXIMOS ATENDIMENTOS -->
    <div>
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 15px;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <div style="width: 8px; height: 8px; background: #3b82f6; border-radius: 50%;"></div>
                <span style="font-size: 12px; font-weight: 800; color: #1e40af; text-transform: uppercase; letter-spacing: 0.5px;">Lista de Espera</span>
            </div>
            <span style="background: #dbeafe; color: #3b82f6; padding: 2px 10px; border-radius: 20px; font-size: 11px; font-weight: 800;"><?= count($pendentes) ?></span>
        </div>

        <?php if (empty($pendentes)): ?>
            <div style="text-align: center; padding: 50px 20px; background: white; border-radius: 20px; border: 2px dashed #e2e8f0;">
                <i class="fas fa-smile-beam" style="font-size: 40px; color: #cbd5e1; margin-bottom: 15px;"></i>
                <p style="color: #64748b; font-size: 14px; font-weight: 600;">Nenhum corte na fila agora!</p>
            </div>
        <?php else: ?>
            <div style="display: flex; flex-direction: column; gap: 10px;">
                <?php foreach ($pendentes as $a): ?>
                <div style="background: white; border: 1px solid #e2e8f0; border-radius: 18px; padding: 16px; transition: all 0.2s; box-shadow: 0 2px 5px rgba(0,0,0,0.02);">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div style="display: flex; align-items: center; gap: 15px; flex: 1; min-width: 0;">
                            <div style="width: 48px; height: 48px; background: #f8fafc; border-radius: 12px; display: flex; flex-direction: column; align-items: center; justify-content: center; border: 1px solid #e2e8f0;">
                                <div style="font-size: 14px; font-weight: 800; color: #3b82f6;"><?= date('H:i', strtotime($a['data_hora'])) ?></div>
                            </div>
                            <div style="min-width: 0;">
                                <div style="font-weight: 700; font-size: 16px; color: #1e293b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= $a['cliente_nome'] ?></div>
                                <div style="font-size: 13px; color: #64748b; font-weight: 500;"><?= $a['servico_nome'] ?></div>
                            </div>
                        </div>
                        <div style="display: flex; gap: 8px; margin-left: 15px;">
                            <button class="btn-action-mini" onclick="mudarStatus(<?= $a['id'] ?>, 'em_execucao')" title="Iniciar" 
                                    style="background: #eff6ff; color: #3b82f6; width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; border: none; cursor: pointer; transition: all 0.2s;">
                                <i class="fas fa-play" style="font-size: 12px;"></i>
                            </button>
                            <button class="btn-action-mini" onclick="finalizarCorteDireto(<?= $a['id'] ?>, <?= $a['preco'] ?>, '<?= addslashes($a['cliente_nome']) ?>', '<?= addslashes($a['servico_nome']) ?>', <?= $a['caixa_id'] ? 'true' : 'false' ?>)" 
                                    title="Pagar Direto" 
                                    style="background: #f0fdf4; color: #10b981; width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; border: none; cursor: pointer; transition: all 0.2s;">
                                <i class="fas fa-dollar-sign" style="font-size: 14px;"></i>
                            </button>
                            <button class="btn-action-mini" onclick="cancelar(<?= $a['id'] ?>, '<?= addslashes($a['cliente_nome']) ?>')" title="Cancelar" 
                                    style="background: #fef2f2; color: #ef4444; width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; border: none; cursor: pointer; transition: all 0.2s;">
                                <i class="fas fa-times" style="font-size: 14px;"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
@keyframes pulseAnim {
    0% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.2); opacity: 0.7; }
    100% { transform: scale(1); opacity: 1; }
}
.btn-action-mini:hover { transform: scale(1.1); filter: brightness(0.95); }
.btn:hover { filter: brightness(0.95); transform: translateY(-1px); }

@media (max-width: 480px) {
    .main-content { padding: 12px !important; padding-bottom: 90px !important; }
    .btn-action-mini { width: 42px !important; height: 42px !important; }
}
</style>

<!-- Modal Cancelar -->
<div class="modal" id="modalCancelar">
    <div class="modal-content" style="max-width: 350px; border-radius: 20px;">
        <div class="modal-header" style="border-bottom: 2px solid #f0f2f5; padding-bottom: 15px;">
            <h3 style="font-size: 16px; color: #1f2937;"><i class="fas fa-times-circle" style="color: #ef4444;"></i> Cancelar</h3>
            <button class="modal-close" onclick="closeModal('modalCancelar')">&times;</button>
        </div>
        <input type="hidden" id="can_id">
        <div style="padding: 10px 0;">
            <div id="can_cliente" style="font-weight: 500; margin-bottom: 15px; color: #374151;"></div>
            <label class="form-label" style="font-size: 12px; color: #6b7280;">Motivo</label>
            <select id="can_motivo" class="form-control" style="border-radius: 10px;">
                <option value="faltou">😞 Cliente faltou</option>
                <option value="desmarcou">📅 Cliente desmarcou</option>
                <option value="cancelado">⚠️ Outro motivo</option>
            </select>
        </div>
        <button class="btn" onclick="confirmarCancelamento()"
                style="background: #ef4444; color: white; width: 100%; padding: 12px; border-radius: 10px; font-weight: 600;">
            <i class="fas fa-check"></i> Confirmar
        </button>
    </div>
</div>

<style>
@keyframes pulse {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.5; transform: scale(1.2); }
}

.rounded-popup {
    border-radius: 24px !important;
}
.finalize-container {
    text-align: center;
}
.info-box {
    background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
    border-radius: 16px;
    padding: 20px;
    margin-bottom: 20px;
    border: 1px solid #e5e7eb;
}
.info-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 0;
    font-size: 15px;
    color: #374151;
}
.info-item:not(:last-child) {
    border-bottom: 1px solid #e5e7eb;
}
.already-paid-badge {
    background: #ecfdf5;
    border: 2px solid #10b981;
    border-radius: 16px;
    padding: 25px 20px;
    color: #10b981;
}
.payment-section {
    text-align: center;
}
.payment-title {
    font-weight: 700;
    font-size: 16px;
    color: #374151;
    margin-bottom: 20px;
}
.payment-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
}
.payment-option {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    padding: 20px 15px;
    border: 2px solid #e5e7eb;
    border-radius: 16px;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    background: white;
}
.payment-option:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
}
.payment-option.selected {
    transform: scale(1.05);
    box-shadow: 0 12px 24px rgba(0, 0, 0, 0.12);
}
.payment-option.pix.selected {
    border-color: #32bcad;
    background: linear-gradient(135deg, #e6f7f6 0%, #d1f0ed 100%);
}
.payment-option.pix.selected .payment-icon {
    background: #32bcad;
    color: white;
}
.payment-option.dinheiro.selected {
    border-color: #10b981;
    background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
}
.payment-option.dinheiro.selected .payment-icon {
    background: #10b981;
    color: white;
}
.payment-option.credito.selected {
    border-color: #3b82f6;
    background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
}
.payment-option.credito.selected .payment-icon {
    background: #3b82f6;
    color: white;
}
.payment-option.debito.selected {
    border-color: #6366f1;
    background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%);
}
.payment-option.debito.selected .payment-icon {
    background: #6366f1;
    color: white;
}
.payment-icon {
    width: 56px;
    height: 56px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    transition: all 0.3s;
}
.payment-option.pix .payment-icon {
    background: #e6f7f6;
    color: #32bcad;
}
.payment-option.dinheiro .payment-icon {
    background: #ecfdf5;
    color: #10b981;
}
.payment-option.credito .payment-icon {
    background: #eff6ff;
    color: #3b82f6;
}
.payment-option.debito .payment-icon {
    background: #eef2ff;
    color: #6366f1;
}
.payment-option span {
    font-size: 14px;
    font-weight: 700;
    color: #6b7280;
}
.payment-option.selected span {
    color: #374151;
}

@media (max-width: 480px) {
    .main-content {
        padding: 60px 12px 90px !important;
    }
}
</style>

<script>
// Fluxo de finalização em 2 etapas: 1) Em execução -> Aguardando pagamento, 2) Aguardando pagamento -> Concluído

let agendamentoParaFinalizar = null;

function mudarStatus(id, status) {
    apiRequest('/barbearia/api/mudar-status.php', 'POST', { agendamento_id: id, status: status })
        .then(r => { if(r.sucesso) location.reload(); else alert(r.erro); });
}

// Finalizar corte diretamente dos pendentes - vai direto para pagamento
function finalizarCorteDireto(id, valor, cliente, servico, jaPago) {
    agendamentoParaFinalizar = { id, valor, cliente, servico, jaPago };
    abrirModalPagamento();
}

// Iniciar fluxo de finalização - pode ser chamado de "Em Execução" ou "Aguardando Pagamento"
function finalizarCorte(id, valor, cliente, servico, jaPago, statusAtual) {
    // Se estiver "em_execucao", primeiro move para "aguardando_pagamento"
    if (statusAtual === 'em_execucao') {
        Swal.fire({
            title: 'Finalizar Serviço?',
            text: 'O status será alterado para "Aguardando Pagamento"',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sim, finalizar serviço',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#f59e0b',
            cancelButtonColor: '#6b7280',
            customClass: {
                popup: 'rounded-popup'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                apiRequest('/barbearia/api/mudar-status.php', 'POST', { agendamento_id: id, status: 'aguardando_pagamento' })
                .then(res => {
                    if (res.sucesso) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Serviço Finalizado!',
                            text: 'Agora prossiga com o pagamento.',
                            timer: 1500,
                            showConfirmButton: false,
                            customClass: {
                                popup: 'rounded-popup'
                            }
                        }).then(() => location.reload());
                    } else {
                        Swal.fire('Erro', res.erro, 'error');
                    }
                });
            }
        });
        return;
    }

    // Se estiver "aguardando_pagamento" ou outro status, abre modal de pagamento
    agendamentoParaFinalizar = { id, valor, cliente, servico, jaPago };
    abrirModalPagamento();
}

// Abrir modal de pagamento
function abrirModalPagamento() {
    const { id, valor, cliente, servico, jaPago } = agendamentoParaFinalizar;
    const valorFormatado = parseFloat(valor).toLocaleString('pt-BR', {minimumFractionDigits: 2});

    let htmlContent = `
        <div class="finalize-container">
            <div class="info-box">
                <div class="info-item">
                    <i class="fas fa-user-circle" style="color: var(--primary-color); font-size: 18px;"></i>
                    <span><strong>Cliente:</strong> ${cliente}</span>
                </div>
                <div class="info-item">
                    <i class="fas fa-cut" style="color: var(--primary-color); font-size: 18px;"></i>
                    <span><strong>Serviço:</strong> ${servico}</span>
                </div>
                <div class="info-item">
                    <i class="fas fa-tag" style="color: #10b981; font-size: 18px;"></i>
                    <span><strong>Valor:</strong> <span style="color: #10b981; font-weight: 700; font-size: 18px;">R$ ${valorFormatado}</span></span>
                </div>
            </div>

            ${jaPago ? `
                <div class="already-paid-badge">
                    <i class="fas fa-check-circle" style="font-size: 24px;"></i>
                    <p style="margin: 10px 0 5px; font-weight: 700; color: #10b981;">Pagamento já realizado</p>
                    <p style="color: #6b7280; font-size: 13px;">Este serviço já possui lançamento no caixa.</p>
                </div>
            ` : `
                <div class="payment-section">
                    <p class="payment-title">
                        <i class="fas fa-wallet" style="margin-right: 8px;"></i>
                        Como o cliente pagou?
                    </p>
                    <div class="payment-grid">
                        <label class="payment-option-label">
                            <input type="radio" name="forma_pagamento" value="pix" style="display: none;">
                            <div class="payment-option pix">
                                <div class="payment-icon">
                                    <i class="fas fa-qrcode"></i>
                                </div>
                                <span>PIX</span>
                            </div>
                        </label>
                        <label class="payment-option-label">
                            <input type="radio" name="forma_pagamento" value="dinheiro" style="display: none;">
                            <div class="payment-option dinheiro">
                                <div class="payment-icon">
                                    <i class="fas fa-money-bill-wave"></i>
                                </div>
                                <span>Dinheiro</span>
                            </div>
                        </label>
                        <label class="payment-option-label">
                            <input type="radio" name="forma_pagamento" value="credito" style="display: none;">
                            <div class="payment-option credito">
                                <div class="payment-icon">
                                    <i class="fas fa-credit-card"></i>
                                </div>
                                <span>Crédito</span>
                            </div>
                        </label>
                        <label class="payment-option-label">
                            <input type="radio" name="forma_pagamento" value="debito" style="display: none;">
                            <div class="payment-option debito">
                                <div class="payment-icon">
                                    <i class="fas fa-credit-card"></i>
                                </div>
                                <span>Débito</span>
                            </div>
                        </label>
                    </div>
                </div>
            `}
        </div>
    `;

    Swal.fire({
        title: jaPago ? 'Finalizar Atendimento' : 'Receber e Finalizar',
        html: htmlContent,
        showCancelButton: true,
        confirmButtonText: jaPago ? 'Sim, finalizar' : 'Confirmar pagamento',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#10b981',
        cancelButtonColor: '#6b7280',
        width: '450px',
        padding: '24px',
        customClass: {
            popup: 'rounded-popup'
        },
        didOpen: () => {
            if (!jaPago) {
                document.querySelectorAll('.payment-option').forEach(option => {
                    option.addEventListener('click', function() {
                        document.querySelectorAll('.payment-option').forEach(p => p.classList.remove('selected'));
                        this.classList.add('selected');
                        const radio = this.parentElement.querySelector('input[type="radio"]');
                        radio.checked = true;
                    });
                });
                // Selecionar PIX por padrão
                const pixOption = document.querySelector('.payment-option.pix');
                if (pixOption) {
                    pixOption.classList.add('selected');
                    pixOption.parentElement.querySelector('input[type="radio"]').checked = true;
                }
            }
        },
        preConfirm: () => {
            if (jaPago) return 'ja_pago';
            const selected = document.querySelector('input[name="forma_pagamento"]:checked');
            return selected ? selected.value : 'dinheiro';
        }
    }).then((result) => {
        if (result.isConfirmed) {
            const forma = result.value;
            apiRequest('/barbearia/api/mudar-status.php', 'POST', {
                agendamento_id: id,
                status: 'concluido',
                forma_pagamento: forma === 'ja_pago' ? null : forma
            })
            .then(res => {
                if (res.sucesso) {
                    Swal.fire({
                        icon: 'success',
                        title: jaPago ? 'Atendimento Finalizado!' : 'Pagamento Recebido!',
                        text: jaPago
                            ? 'O status foi atualizado para concluído.'
                            : 'O atendimento foi concluído e o valor lançado no caixa.',
                        timer: 2000,
                        showConfirmButton: false,
                        customClass: {
                            popup: 'rounded-popup'
                        }
                    }).then(() => location.reload());
                } else {
                    Swal.fire('Erro', res.erro, 'error');
                }
            });
        }
    });
}

function cancelar(id, cliente) {
    document.getElementById('can_id').value = id;
    document.getElementById('can_cliente').textContent = cliente;
    openModal('modalCancelar');
}

function confirmarCancelamento() {
    const id = document.getElementById('can_id').value;
    const motivo = document.getElementById('can_motivo').value;
    mudarStatus(id, motivo);
}
</script>

<?php require_once '../includes/footer.php'; ?>
