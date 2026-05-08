<?php
/**
 * Agenda Administrativa - Visual Calendário
 */
require_once '../includes/auth.php';
requireAdmin();

$pageTitle = 'Agenda';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

// Filtro de data
$dataFiltro = $_GET['data'] ?? date('Y-m-d');
$anoMes = $_GET['ano_mes'] ?? date('Y-m');

// Dados do calendário
$primeiroDia = date('Y-m-01', strtotime($anoMes));
$ultimoDia = date('Y-m-t', strtotime($anoMes));
$diaSemanaPrimeiro = date('w', strtotime($primeiroDia));
$totalDias = date('t', strtotime($anoMes));

$meses = [
    1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
    5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
    9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
];
$nomeMes = $meses[(int)date('n', strtotime($anoMes))];

// Buscar todos agendamentos do mês
$agendamentosMes = fetchAll("
    SELECT a.*, u.nome as cliente_nome, u.id as cliente_id, s.nome as servico_nome, s.preco, s.duracao_minutos,
           (SELECT id FROM caixa WHERE agendamento_id = a.id LIMIT 1) as caixa_id
    FROM agendamentos a
    INNER JOIN usuarios u ON a.usuario_id = u.id
    INNER JOIN servicos s ON a.servico_id = s.id
    WHERE DATE(a.data_hora) BETWEEN ? AND ?
    ORDER BY a.data_hora
", [$primeiroDia, $ultimoDia]);

// Calcular faturamento por cliente no mês
$faturamentoPorCliente = [];
foreach ($agendamentosMes as $a) {
    if ($a['status'] === 'concluido' || $a['status'] === 'confirmado') {
        $clienteId = $a['cliente_id'];
        if (!isset($faturamentoPorCliente[$clienteId])) {
            $faturamentoPorCliente[$clienteId] = ['nome' => $a['cliente_nome'], 'total' => 0, 'qtd' => 0];
        }
        $faturamentoPorCliente[$clienteId]['total'] += $a['preco'];
        $faturamentoPorCliente[$clienteId]['qtd']++;
    }
}

// Agrupar agendamentos por dia
$agendamentosPorDia = [];
foreach ($agendamentosMes as $a) {
    $dia = date('Y-m-d', strtotime($a['data_hora']));
    if (!isset($agendamentosPorDia[$dia])) {
        $agendamentosPorDia[$dia] = [];
    }
    $agendamentosPorDia[$dia][] = $a;
}

// Buscar agendamentos do dia selecionado
$agendamentosDia = $agendamentosPorDia[$dataFiltro] ?? [];

// Buscar serviços
$servicos = fetchAll("SELECT * FROM servicos WHERE ativo = 1 ORDER BY nome");

// Horários ocupados no dia selecionado
$horariosOcupados = [];
foreach ($agendamentosDia as $a) {
    $horariosOcupados[] = date('H:i', strtotime($a['data_hora']));
}
?>

<div class="main-content fade-in" style="padding: 15px; max-width: 1200px; margin: 0 auto;">
    <!-- Header Minimalista -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2 class="page-title" style="margin: 0; font-size: 20px;">
            <i class="fas fa-calendar-alt" style="color: var(--primary-color);"></i> Agenda
        </h2>
        <button class="btn btn-primary" onclick="openModal('modalAgendamento')" style="padding: 10px 18px; border-radius: 10px; font-size: 14px;">
            <i class="fas fa-plus"></i> Novo
        </button>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 350px; gap: 20px; align-items: start;">
        <!-- Coluna Esquerda: Calendário e Resumo -->
        <div style="display: flex; flex-direction: column; gap: 20px;">
            
            <!-- Calendário Compacto -->
            <div class="card" style="border-radius: 16px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
                <div class="card-header" style="background: white; border-bottom: 1px solid #edf2f7; padding: 15px 20px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <h3 style="margin: 0; color: #1a202c; font-size: 16px; font-weight: 700;">
                                <?= $nomeMes ?> <?= date('Y', strtotime($anoMes)) ?>
                            </h3>
                            <div style="display: flex; gap: 5px;">
                                <a href="?ano_mes=<?= date('Y-m', strtotime($anoMes . ' -1 month')) ?>&data=<?= $dataFiltro ?>"
                                   class="btn-nav-cal"><i class="fas fa-chevron-left"></i></a>
                                <a href="?ano_mes=<?= date('Y-m', strtotime($anoMes . ' +1 month')) ?>&data=<?= $dataFiltro ?>"
                                   class="btn-nav-cal"><i class="fas fa-chevron-right"></i></a>
                            </div>
                        </div>
                        <a href="?data=<?= date('Y-m-d') ?>&ano_mes=<?= date('Y-m') ?>" class="btn-today">Hoje</a>
                    </div>
                </div>

                <div class="calendar-grid-compact">
                    <div class="calendar-weekday">DOM</div>
                    <div class="calendar-weekday">SEG</div>
                    <div class="calendar-weekday">TER</div>
                    <div class="calendar-weekday">QUA</div>
                    <div class="calendar-weekday">QUI</div>
                    <div class="calendar-weekday">SEX</div>
                    <div class="calendar-weekday">SÁB</div>

                    <?php for ($i = 0; $i < $diaSemanaPrimeiro; $i++): ?>
                        <div class="calendar-day-empty"></div>
                    <?php endfor; ?>

                    <?php for ($dia = 1; $dia <= $totalDias; $dia++):
                        $dataCompleta = sprintf('%s-%02d', $anoMes, $dia);
                        $agendamentosNoDia = $agendamentosPorDia[$dataCompleta] ?? [];
                        $totalAgendamentos = count($agendamentosNoDia);
                        $isToday = ($dataCompleta === date('Y-m-d'));
                        $isSelected = ($dataCompleta === $dataFiltro);
                        $valorTotalDia = array_sum(array_column($agendamentosNoDia, 'preco'));
                    ?>
                        <a href="?data=<?= $dataCompleta ?>&ano_mes=<?= $anoMes ?>" 
                           class="calendar-day-compact <?= $isToday ? 'today' : '' ?> <?= $isSelected ? 'selected' : '' ?> <?= $totalAgendamentos > 0 ? 'has-data' : '' ?>"
                           title="<?= $totalAgendamentos ?> agendamentos - R$ <?= number_format($valorTotalDia, 2, ',', '.') ?>">
                            <span class="day-num"><?= $dia ?></span>
                            <?php if ($totalAgendamentos > 0): ?>
                                <span class="day-dot"></span>
                            <?php endif; ?>
                        </a>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- Resumo do Dia Selecionado -->
            <div class="card" style="border-radius: 16px; padding: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
                <h4 style="margin: 0 0 15px 0; font-size: 14px; color: #4a5568; text-transform: uppercase; letter-spacing: 0.5px;">
                    Resumo de <?= date('d/m', strtotime($dataFiltro)) ?>
                </h4>
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px;">
                    <?php
                    $resumoStatus = ['pendente' => 0, 'em_execucao' => 0, 'concluido' => 0, 'cancelado' => 0];
                    $totalFaturamento = 0;
                    foreach ($agendamentosDia as $a) {
                        if (isset($resumoStatus[$a['status']])) $resumoStatus[$a['status']]++;
                        if ($a['status'] !== 'cancelado' && $a['status'] !== 'faltou') $totalFaturamento += $a['preco'];
                    }
                    ?>
                    <div class="stat-mini">
                        <span class="label">A Fazer</span>
                        <span class="value"><?= $resumoStatus['pendente'] + $resumoStatus['em_execucao'] ?></span>
                    </div>
                    <div class="stat-mini">
                        <span class="label">Faturamento</span>
                        <span class="value" style="color: #10b981;">R$ <?= number_format($totalFaturamento, 0, ',', '.') ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Coluna Direita: Lista de Agendamentos -->
        <div class="card" style="border-radius: 16px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); min-height: 500px; display: flex; flex-direction: column;">
            <div class="card-header" style="background: white; border-bottom: 1px solid #edf2f7; padding: 15px 20px;">
                <h3 style="margin: 0; font-size: 16px; font-weight: 700; color: #1a202c;">
                    Horários do Dia
                </h3>
            </div>
            
            <div style="flex: 1; padding: 15px; overflow-y: auto;">
                <?php if (empty($agendamentosDia)): ?>
                    <div style="text-align: center; padding: 40px 20px; color: #a0aec0;">
                        <i class="fas fa-calendar-check" style="font-size: 40px; margin-bottom: 15px; opacity: 0.3;"></i>
                        <p style="font-size: 14px;">Nenhum horário agendado.</p>
                    </div>
                <?php else: ?>
                    <div class="timeline-compact">
                        <?php foreach ($agendamentosDia as $a): 
                            $statusMap = [
                                'pendente' => ['color' => '#f59e0b', 'icon' => 'clock'],
                                'em_execucao' => ['color' => '#3b82f6', 'icon' => 'cut'],
                                'concluido' => ['color' => '#10b981', 'icon' => 'check-circle'],
                                'cancelado' => ['color' => '#ef4444', 'icon' => 'times-circle'],
                                'aguardando_pagamento' => ['color' => '#8b5cf6', 'icon' => 'wallet']
                            ];
                            $s = $statusMap[$a['status']] ?? ['color' => '#94a3b8', 'icon' => 'circle'];
                        ?>
                        <div class="timeline-item-compact">
                            <div class="time-col"><?= date('H:i', strtotime($a['data_hora'])) ?></div>
                            <div class="marker" style="background: <?= $s['color'] ?>;"></div>
                            <div class="content-col">
                                <div class="client-name"><?= $a['cliente_nome'] ?></div>
                                <div class="service-info"><?= $a['servico_nome'] ?> • R$ <?= number_format($a['preco'], 0, ',', '.') ?></div>
                                
                                <div class="actions-mini">
                                    <?php if ($a['status'] === 'pendente' || $a['status'] === 'confirmado'): ?>
                                        <button onclick="iniciarCorte(<?= $a['id'] ?>)" class="btn-action-mini play" title="Iniciar"><i class="fas fa-play"></i></button>
                                    <?php endif; ?>

                                    <?php if ($a['status'] === 'em_execucao' || $a['status'] === 'aguardando_pagamento' || ($a['status'] !== 'concluido' && $a['status'] !== 'cancelado')): ?>
                                        <button onclick="finalizarCorte(<?= $a['id'] ?>, '<?= $a['preco'] ?>', '<?= addslashes($a['cliente_nome']) ?>', '<?= addslashes($a['servico_nome']) ?>', <?= $a['caixa_id'] ? 'true' : 'false' ?>, '<?= $a['status'] ?>')" 
                                                class="btn-action-mini check" title="Finalizar"><i class="fas fa-dollar-sign"></i></button>
                                    <?php endif; ?>

                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
/* Estilos Compactos e Modernos */
.btn-nav-cal {
    width: 28px;
    height: 28px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 6px;
    background: #f7fafc;
    color: #4a5568;
    font-size: 12px;
    border: 1px solid #e2e8f0;
    transition: all 0.2s;
}
.btn-nav-cal:hover { background: #edf2f7; color: var(--primary-color); }

.btn-today {
    font-size: 12px;
    font-weight: 700;
    color: var(--primary-color);
    background: #ebf4ff;
    padding: 5px 12px;
    border-radius: 6px;
    text-decoration: none;
}

.calendar-grid-compact {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    padding: 10px;
    background: white;
}
.calendar-weekday {
    text-align: center;
    font-size: 10px;
    font-weight: 800;
    color: #a0aec0;
    padding: 10px 0;
}
.calendar-day-compact {
    aspect-ratio: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    color: #4a5568;
    text-decoration: none;
    position: relative;
    transition: all 0.2s;
}
.calendar-day-compact:hover { background: #f7fafc; color: var(--primary-color); }
.calendar-day-compact.selected { background: var(--primary-color); color: white; }
.calendar-day-compact.today { border: 2px solid var(--primary-color); }
.calendar-day-compact.has-data .day-dot {
    width: 4px;
    height: 4px;
    background: #10b981;
    border-radius: 50%;
    position: absolute;
    bottom: 6px;
}
.calendar-day-compact.selected .day-dot { background: white; }

.stat-mini {
    background: #f8fafc;
    padding: 12px;
    border-radius: 12px;
    display: flex;
    flex-direction: column;
}
.stat-mini .label { font-size: 10px; color: #718096; text-transform: uppercase; font-weight: 700; }
.stat-mini .value { font-size: 16px; font-weight: 800; color: #2d3748; }

/* Timeline Compacta */
.timeline-compact {
    display: flex;
    flex-direction: column;
    gap: 0;
}
.timeline-item-compact {
    display: flex;
    gap: 15px;
    padding: 12px 0;
}
.timeline-item-compact:not(:last-child) { border-bottom: 1px solid #f7fafc; }
.time-col {
    font-size: 13px;
    font-weight: 700;
    color: #4a5568;
    width: 45px;
}
.marker {
    width: 4px;
    border-radius: 2px;
    height: 35px;
}
.content-col {
    flex: 1;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.client-name { font-size: 14px; font-weight: 700; color: #2d3748; }
.service-info { font-size: 12px; color: #718096; }

.actions-mini { display: flex; gap: 5px; }
.btn-action-mini {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    border: none;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    cursor: pointer;
    transition: all 0.2s;
}
.btn-action-mini.play { background: #fffbeb; color: #d97706; }
.btn-action-mini.check { background: #f0fdf4; color: #16a34a; }
.btn-action-mini:hover { transform: scale(1.1); }

@media (max-width: 900px) {
    .main-content { grid-template-columns: 1fr !important; }
}
</style>


<!-- Modal Novo Agendamento -->
<div class="modal" id="modalAgendamento">
    <div class="modal-content" style="max-width: 450px; border-radius: 20px;">
        <div class="modal-header" style="border-bottom: 2px solid #f0f2f5;">
            <h3 style="font-size: 18px; color: var(--primary-color);">
                <i class="fas fa-calendar-plus"></i> Novo Agendamento
            </h3>
            <button class="modal-close" onclick="closeModal('modalAgendamento')">&times;</button>
        </div>
        <form id="formNovoAgendamento" method="POST" action="/barbearia/api/admin-agendar.php" style="padding: 20px 0;">
            <input type="hidden" name="data" value="<?= $dataFiltro ?>">
            <input type="hidden" name="usuario_id" id="usuario_id_selecionado">

            <div class="form-group" style="margin-bottom: 16px;">
                <label class="form-label" style="font-size: 13px; font-weight: 600; color: #374151;">
                    Cliente <span style="color: #6b7280; font-size: 11px;">(digite para filtrar ou selecione na lista)</span>
                </label>
                <div style="position: relative;">
                    <input type="text" id="cliente_busca" class="form-control"
                           placeholder="Digite o nome ou CPF do cliente..."
                           style="border-radius: 10px; padding: 12px; width: 100%;"
                           autocomplete="off">
                    <div id="cliente_lista" style="position: absolute; top: 100%; left: 0; right: 0;
                           background: white; border: 1px solid #e5e7eb; border-radius: 10px;
                           max-height: 200px; overflow-y: auto; z-index: 1000;
                           box-shadow: 0 4px 12px rgba(0,0,0,0.15); display: none; margin-top: 4px;">
                    </div>
                </div>
                <div id="cliente_selecionado" style="display: none; margin-top: 8px;
                       background: #eff6ff; border: 1px solid #3b82f6; border-radius: 8px;
                       padding: 10px; font-size: 13px; color: #1e40af;">
                    <i class="fas fa-check-circle"></i> <span id="cliente_nome_selecionado"></span>
                    <button type="button" onclick="limparCliente()"
                            style="float: right; background: none; border: none; color: #dc2626;
                                   cursor: pointer; font-size: 16px; padding: 0; line-height: 1;">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 16px;">
                <label class="form-label" style="font-size: 13px; font-weight: 600; color: #374151;">Serviço</label>
                <select name="servico_id" class="form-control" required style="border-radius: 10px; padding: 12px;">
                    <option value="">Selecione...</option>
                    <?php foreach ($servicos as $s): ?>
                    <option value="<?= $s['id'] ?>"><?= $s['nome'] ?> - R$ <?= number_format($s['preco'], 2, ',', '.') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 20px;">
                <label class="form-label" style="font-size: 13px; font-weight: 600; color: #374151;">Horário</label>
                <select name="hora" class="form-control" required style="border-radius: 10px; padding: 12px;">
                    <option value="">Selecione...</option>
                    <?php
                    for ($h = 9; $h <= 20; $h++) {
                        for ($m = 0; $m < 60; $m += 30) {
                            $hora = sprintf('%02d:%02d', $h, $m);
                            if (!in_array($hora, $horariosOcupados)) {
                                echo "<option value='$hora'>$hora</option>";
                            }
                        }
                    }
                    ?>
                </select>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px; border-radius: 12px; font-weight: 600; font-size: 15px;">
                <i class="fas fa-check"></i> Confirmar Agendamento
            </button>
        </form>
    </div>
</div>

<script>
let clienteSelecionadoId = null;

// Filtrar clientes ao digitar
document.getElementById('cliente_busca')?.addEventListener('input', function(e) {
    const termo = e.target.value.trim();
    const lista = document.getElementById('cliente_lista');

    if (termo.length < 2) {
        lista.style.display = 'none';
        return;
    }

    fetch('/barbearia/api/clientes-lista.php?termo=' + encodeURIComponent(termo))
        .then(r => r.json())
        .then(clientes => {
            lista.innerHTML = '';
            if (clientes.length === 0) {
                lista.innerHTML = '<div style="padding: 12px; color: #6b7280; font-size: 13px; text-align: center;">Nenhum cliente encontrado</div>';
            } else {
                clientes.forEach(c => {
                    const item = document.createElement('div');
                    item.style.cssText = 'padding: 10px 12px; cursor: pointer; border-bottom: 1px solid #f0f2f5; font-size: 13px; display: flex; justify-content: space-between; align-items: center;';
                    item.onmouseover = function() { this.style.background = '#eff6ff'; };
                    item.onmouseout = function() { this.style.background = 'white'; };
                    item.onclick = () => selecionarCliente(c.id, c.nome, c.cpf);
                    item.innerHTML = `
                        <div>
                            <div style="font-weight: 600; color: #1f2937;">${c.nome}</div>
                            <div style="font-size: 11px; color: #6b7280;">${c.cpf || 'CPF não informado'}</div>
                        </div>
                        <i class="fas fa-chevron-right" style="color: #9ca3af; font-size: 12px;"></i>
                    `;
                    lista.appendChild(item);
                });
            }
            lista.style.display = 'block';
        });
});

function selecionarCliente(id, nome, cpf) {
    clienteSelecionadoId = id;
    document.getElementById('usuario_id_selecionado').value = id;
    document.getElementById('cliente_busca').value = `${nome} ${cpf ? '(' + cpf + ')' : ''}`;
    document.getElementById('cliente_nome_selecionado').textContent = nome + (cpf ? ' - CPF: ' + cpf : '');
    document.getElementById('cliente_selecionado').style.display = 'block';
    document.getElementById('cliente_lista').style.display = 'none';
}

function limparCliente() {
    clienteSelecionadoId = null;
    document.getElementById('usuario_id_selecionado').value = '';
    document.getElementById('cliente_busca').value = '';
    document.getElementById('cliente_selecionado').style.display = 'none';
    document.getElementById('cliente_busca').focus();
}

// Fechar lista ao clicar fora
document.addEventListener('click', function(e) {
    if (!e.target.closest('#cliente_busca') && !e.target.closest('#cliente_lista')) {
        document.getElementById('cliente_lista').style.display = 'none';
    }
});

// Validar formulário antes de enviar
document.getElementById('formNovoAgendamento')?.addEventListener('submit', function(e) {
    if (!clienteSelecionadoId) {
        e.preventDefault();
        alert('Por favor, selecione um cliente.');
        document.getElementById('cliente_busca').focus();
        return false;
    }
});
</script>

<style>
.calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 4px;
    padding: 16px;
    background: #fafbfc;
}

.calendar-weekday {
    text-align: center;
    font-weight: 700;
    padding: 12px 4px;
    color: #6b7280;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.calendar-day {
    min-height: 80px;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 8px;
    transition: all 0.2s;
    cursor: pointer;
    background: white;
    display: flex;
    flex-direction: column;
    text-decoration: none;
    color: inherit;
}

.calendar-day:hover {
    border-color: var(--primary-color);
    box-shadow: 0 4px 12px rgba(0, 86, 179, 0.15);
    transform: translateY(-2px);
}

.calendar-day.today {
    border-color: var(--primary-color);
    background: linear-gradient(135deg, var(--primary-color), #004494);
    color: white;
}

.calendar-day.selected {
    border-color: #10b981;
    box-shadow: 0 0 0 2px #10b981;
}

.calendar-day.has-agendamentos {
    background: linear-gradient(135deg, #ecfdf5, #d1fae5);
    border-color: #10b981;
}

.calendar-day-number {
    font-size: 14px;
    font-weight: 700;
    margin-bottom: 6px;
}

.calendar-day-info {
    display: flex;
    flex-direction: column;
    gap: 3px;
    margin-top: auto;
}

.calendar-agendamentos-count {
    font-size: 9px;
    color: #10b981;
    font-weight: 600;
}

.calendar-valor-total {
    font-size: 8px;
    color: #059669;
    font-weight: 600;
}

.calendar-day-empty {
    min-height: 80px;
    background: transparent;
}

.today .calendar-day-number,
.today .calendar-agendamentos-count,
.today .calendar-valor-total {
    color: white;
}

.calendar-day.today .calendar-agendamentos-count {
    color: rgba(255,255,255,0.9);
}

@media (max-width: 768px) {
    .calendar-grid {
        gap: 3px;
        padding: 10px;
    }
    .calendar-weekday {
        font-size: 8px;
        padding: 8px 2px;
    }
    .calendar-day {
        min-height: 60px;
        padding: 6px;
        border-radius: 8px;
    }
    .calendar-day-number {
        font-size: 12px;
        margin-bottom: 4px;
    }
    .calendar-agendamentos-count,
    .calendar-valor-total {
        font-size: 7px;
    }
}

@media (max-width: 480px) {
    .calendar-grid {
        gap: 2px;
        padding: 6px;
    }
    .calendar-day {
        min-height: 50px;
        padding: 4px;
    }
    .calendar-day-number {
        font-size: 11px;
    }
}
</style>

<script>
// Iniciar Corte - muda status para em_execucao
function iniciarCorte(id) {
    Swal.fire({
        title: 'Iniciar Atendimento?',
        text: 'O status será alterado para "Em Execução"',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sim, iniciar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#f59e0b',
        buttonsStyling: true,
        customClass: {
            popup: 'rounded-popup'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            apiRequest('/barbearia/api/mudar-status.php', 'POST', { agendamento_id: id, status: 'em_execucao' })
            .then(result => {
                if (result.sucesso) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Corte Iniciado!',
                        text: 'O atendimento está em andamento.',
                        showConfirmButton: false,
                        timer: 1500,
                        customClass: {
                            popup: 'rounded-popup'
                        }
                    }).then(() => location.reload());
                } else {
                    Swal.fire('Erro', result.erro, 'error');
                }
            });
        }
    });
}

// Finalizar Corte - abre popup de pagamento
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

        <style>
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
        </style>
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

// Selecionar forma de pagamento
function selectPay(el) {
    document.querySelectorAll('.pay-option').forEach(i => i.classList.remove('selected'));
    el.classList.add('selected');
    el.closest('label').querySelector('input').checked = true;
}
</script>

<?php require_once '../includes/footer.php'; ?>
