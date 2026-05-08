<?php
/**
 * Agenda para Clientes - Redesign em Modal
 */
require_once '../includes/auth.php';
requireLogin();

$pageTitle = 'Agendar Horário';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

// Buscar serviços disponíveis
$servicos = fetchAll("SELECT * FROM servicos WHERE ativo = 1 ORDER BY nome");

// Buscar configurações
$config = [];
$configs = fetchAll("SELECT * FROM configuracoes");
foreach ($configs as $c) {
    $config[$c['chave']] = $c['valor'];
}

$nomeBarbearia = $config['nome_barbearia'] ?? 'Barbearia';
$diasFuncionamento = $config['dias_funcionamento'] ?? '1,2,3,4,5,6';
?>

<div class="main-content fade-in">
    <script>
        const diasFuncionamento = "<?= $diasFuncionamento ?>".split(',').map(Number);
    </script>
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
        <h2 class="page-title" style="margin-bottom: 0;">Agendar Horário</h2>
    </div>

    <!-- Container do Agendamento (Estilo App/Modal) -->
    <div class="booking-container">
        
        <!-- Header fixo do agendamento -->
        <div class="booking-header">
            <div class="stepper-modern">
                <div class="step-modern active" id="step-1-nav" onclick="goToStep(1)">
                    <div class="step-dot"></div>
                    <span>Serviço</span>
                </div>
                <div class="step-modern" id="step-2-nav">
                    <div class="step-dot"></div>
                    <span>Dia</span>
                </div>
                <div class="step-modern" id="step-3-nav">
                    <div class="step-dot"></div>
                    <span>Horário</span>
                </div>
                <div class="step-modern" id="step-4-nav">
                    <div class="step-dot"></div>
                    <span>Confirmação</span>
                </div>
            </div>
        </div>

        <!-- Área de conteúdo com transição lateral -->
        <div class="booking-content">
            <div class="booking-slider" id="bookingSlider">
                
                <!-- Passo 1: Serviço -->
                <div class="booking-step" id="step-1">
                    <div class="step-title">
                        <h3>O que vamos fazer hoje?</h3>
                        <p>Selecione um ou mais serviços</p>
                    </div>
                    
                    <div class="search-box-modern">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchServico" placeholder="Procurar serviço..." oninput="filterServicos()">
                    </div>

                    <div class="servicos-scroll">
                        <?php 
                        $categorias = [];
                        foreach ($servicos as $s) {
                            $categorias[$s['categoria']][] = $s;
                        }
                        foreach ($categorias as $cat => $itens): 
                        ?>
                        <div class="categoria-section" data-categoria="<?= $cat ?>">
                            <h4 class="categoria-label"><?= $cat ?></h4>
                            <div class="servicos-list-modern">
                                <?php foreach ($itens as $servico): ?>
                                <div class="servico-card-modern" data-nome="<?= strtolower($servico['nome']) ?>" onclick="selectServico(<?= $servico['id'] ?>, '<?= $servico['nome'] ?>', <?= $servico['preco'] ?>)">
                                    <div class="servico-icon-box">
                                        <i class="fas fa-cut"></i>
                                    </div>
                                    <div class="servico-details">
                                        <span class="servico-name"><?= $servico['nome'] ?></span>
                                        <span class="servico-meta"><?= $servico['duracao_minutos'] ?> min • R$ <?= number_format($servico['preco'], 2, ',', '.') ?></span>
                                    </div>
                                    <div class="servico-select-indicator">
                                        <i class="fas fa-chevron-right"></i>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Passo 2: Dia -->
                <div class="booking-step" id="step-2">
                    <div class="step-title">
                        <button class="btn-back" onclick="prevStep()"><i class="fas fa-arrow-left"></i></button>
                        <h3>Quando prefere vir?</h3>
                        <p>Selecione o melhor dia para você</p>
                    </div>

                    <div class="calendar-modern">
                        <div class="calendar-header" style="display: flex; justify-content: space-between; align-items: center;">
                            <button class="btn-cal-nav" onclick="changeMonth(-1)"><i class="fas fa-chevron-left"></i></button>
                            <span id="calendarMonth">Maio 2026</span>
                            <button class="btn-cal-nav" onclick="changeMonth(1)"><i class="fas fa-chevron-right"></i></button>
                        </div>
                        <div class="calendar-days-grid" id="calendarGrid">
                            <!-- Gerado via JS -->
                        </div>
                    </div>
                    
                    <div class="selection-preview" id="previewService">
                        <!-- Preview do serviço selecionado -->
                    </div>
                </div>

                <!-- Passo 3: Horário -->
                <div class="booking-step" id="step-3">
                    <div class="step-title">
                        <button class="btn-back" onclick="prevStep()"><i class="fas fa-arrow-left"></i></button>
                        <h3>Qual horário?</h3>
                        <p id="labelDataSelecionada">Selecione um horário disponível</p>
                    </div>

                    <div class="horarios-container-modern">
                        <div class="horarios-grid-modern" id="horariosGridModern">
                            <!-- Gerado via JS -->
                        </div>
                    </div>
                </div>

                <!-- Passo 4: Confirmação -->
                <div class="booking-step" id="step-4">
                    <div class="step-title">
                        <button class="btn-back" onclick="prevStep()"><i class="fas fa-arrow-left"></i></button>
                        <h3>Tudo pronto!</h3>
                        <p>Confirme os detalhes do seu agendamento</p>
                    </div>

                    <div id="resumoFinal" class="resumo-final-modern">
                        <!-- Gerado via JS -->
                    </div>

                    <div style="padding: 0 25px 20px;">
                        <div class="form-group" style="margin-bottom: 20px;">
                            <label class="form-label" style="font-size: 12px; color: var(--text-muted);"><i class="fas fa-user-friends"></i> Agendar para outra pessoa? (Opcional)</label>
                            <input type="text" id="nomeParaQuem" class="form-control" placeholder="Nome da pessoa" style="border-radius: 12px; background: #f8fbff; border: 1px solid #eef4ff; padding: 12px;">
                        </div>
                        <button class="btn-confirm-final" onclick="confirmarAgendamento()">
                            <span>Confirmar Agendamento</span>
                            <i class="fas fa-calendar-check"></i>
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<style>
/* Reset e Base do Container */
.booking-container {
    background: white;
    border-radius: 30px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.1);
    max-width: 500px;
    margin: 0 auto;
    overflow: hidden;
    height: 750px;
    display: flex;
    flex-direction: column;
    position: relative;
    border: 1px solid var(--border-color);
}

/* Header e Stepper */
.booking-header {
    padding: 25px 20px;
    background: #fcfcfd;
    border-bottom: 1px solid #f0f0f5;
}

.stepper-modern {
    display: flex;
    justify-content: space-between;
    position: relative;
}

.stepper-modern::before {
    content: '';
    position: absolute;
    top: 6px;
    left: 12.5%;
    right: 12.5%;
    height: 2px;
    background: #eef0f3;
    z-index: 1;
}

.step-modern {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    z-index: 2;
    flex: 1;
    cursor: pointer;
    transition: all 0.3s;
}

.step-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #eef0f3;
    border: 3px solid white;
    box-shadow: 0 0 0 1px #eef0f3;
    transition: all 0.3s;
}

.step-modern span {
    font-size: 10px;
    font-weight: 700;
    color: #a0aec0;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.step-modern.active .step-dot {
    background: var(--primary-color);
    box-shadow: 0 0 0 4px var(--primary-light);
}

.step-modern.active span {
    color: var(--primary-color);
}

.step-modern.completed .step-dot {
    background: var(--success-color);
    box-shadow: 0 0 0 1px var(--success-color);
}

/* Slider e Steps */
.booking-content {
    flex: 1;
    position: relative;
    overflow: hidden;
}

.booking-slider {
    display: flex;
    width: 400%; /* 4 passos */
    height: 100%;
    transition: transform 0.5s cubic-bezier(0.645, 0.045, 0.355, 1);
}

.booking-step {
    width: 25%;
    height: 100%;
    display: flex;
    flex-direction: column;
    padding: 20px 0;
}

.step-title {
    padding: 0 25px 20px;
    position: relative;
}

.step-title h3 {
    font-size: 22px;
    font-weight: 800;
    color: #1a202c;
    margin-bottom: 5px;
}

.step-title p {
    font-size: 14px;
    color: #718096;
}

.btn-back {
    position: absolute;
    left: 20px;
    top: -10px;
    background: none;
    border: none;
    color: var(--text-muted);
    font-size: 18px;
    cursor: pointer;
    padding: 10px;
    transition: all 0.2s;
}

.btn-back:hover { color: var(--primary-color); transform: translateX(-3px); }

/* Passo 1: Serviços */
.search-box-modern {
    margin: 0 25px 20px;
    position: relative;
}

.search-box-modern i {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #a0aec0;
}

.search-box-modern input {
    width: 100%;
    padding: 12px 15px 12px 45px;
    border-radius: 15px;
    border: 1px solid #e2e8f0;
    background: #f7fafc;
    font-size: 14px;
    transition: all 0.2s;
}

.search-box-modern input:focus {
    background: white;
    border-color: var(--primary-color);
    outline: none;
    box-shadow: 0 0 0 4px var(--primary-light);
}

.servicos-scroll {
    flex: 1;
    overflow-y: auto;
    padding: 0 25px;
}

.categoria-label {
    font-size: 11px;
    text-transform: uppercase;
    font-weight: 700;
    color: #a0aec0;
    margin: 20px 0 10px;
    letter-spacing: 1px;
}

.servicos-list-modern {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.servico-card-modern {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    background: white;
    border: 1px solid #edf2f7;
    border-radius: 18px;
    cursor: pointer;
    transition: all 0.2s;
}

.servico-card-modern:hover {
    border-color: var(--primary-color);
    background: #f8fbff;
    transform: scale(1.02);
}

.servico-icon-box {
    width: 45px;
    height: 45px;
    background: #f0f4ff;
    color: var(--primary-color);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
}

.servico-details {
    flex: 1;
}

.servico-name {
    display: block;
    font-weight: 700;
    font-size: 15px;
    color: #2d3748;
}

.servico-meta {
    font-size: 12px;
    color: #718096;
}

.servico-select-indicator {
    color: #cbd5e0;
    font-size: 14px;
}

/* Passo 2: Calendário */
.calendar-modern {
    margin: 0 25px 20px;
    background: #fcfcfd;
    border-radius: 20px;
    padding: 20px;
    border: 1px solid #edf2f7;
}

.calendar-header {
    text-align: center;
    font-weight: 800;
    color: #1a202c;
    margin-bottom: 20px;
}

.btn-cal-nav {
    background: white;
    border: 1px solid #edf2f7;
    width: 32px;
    height: 32px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary-color);
    cursor: pointer;
    transition: all 0.2s;
}

.btn-cal-nav:hover {
    background: var(--primary-light);
    transform: scale(1.1);
}

.calendar-days-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 8px;
}

.cal-day-label {
    text-align: center;
    font-size: 10px;
    font-weight: 700;
    color: #a0aec0;
    text-transform: uppercase;
    margin-bottom: 10px;
}

.cal-day {
    aspect-ratio: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s;
    border: 1px solid transparent;
}

.cal-day:hover:not(.empty):not(.disabled) {
    background: var(--primary-light);
    color: var(--primary-color);
}

.cal-day.active {
    background: var(--primary-gradient);
    color: white;
    box-shadow: 0 8px 15px rgba(0, 86, 179, 0.25);
}

.cal-day.disabled {
    opacity: 0.3;
    cursor: not-allowed;
    text-decoration: line-through;
}

/* Passo 3: Horários */
.horarios-container-modern {
    flex: 1;
    overflow-y: auto;
    padding: 0 25px;
}

.horarios-grid-modern {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
}

.horario-btn-modern {
    padding: 20px 10px;
    background: white;
    border: 1px solid #edf2f7;
    border-radius: 18px;
    text-align: center;
    cursor: pointer;
    transition: all 0.2s;
}

.horario-btn-modern:hover:not(.disabled) {
    border-color: var(--primary-color);
    background: var(--primary-light);
    transform: translateY(-3px);
}

.horario-btn-modern.active {
    background: var(--primary-gradient);
    border-color: var(--primary-color);
    color: white;
    box-shadow: 0 8px 15px rgba(0, 86, 179, 0.25);
}

.horario-btn-modern span {
    font-size: 16px;
    font-weight: 800;
}

.horario-btn-modern.disabled {
    opacity: 0.4;
    background: #f7fafc;
    cursor: not-allowed;
    border-style: dashed;
}

/* Passo 4: Resumo */
.resumo-final-modern {
    flex: 1;
    padding: 0 25px;
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.resumo-item-modern {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
    background: #f8fbff;
    border-radius: 20px;
    border: 1px solid #eef4ff;
}

.resumo-icon-box {
    width: 50px;
    height: 50px;
    background: white;
    border-radius: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary-color);
    font-size: 20px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.05);
}

.resumo-info-box label {
    display: block;
    font-size: 11px;
    text-transform: uppercase;
    font-weight: 700;
    color: #a0aec0;
    margin-bottom: 2px;
}

.resumo-info-box span {
    font-weight: 800;
    font-size: 16px;
    color: #2d3748;
}

.btn-confirm-final {
    width: 100%;
    padding: 20px;
    background: var(--primary-gradient);
    border: none;
    border-radius: 20px;
    color: white;
    font-weight: 800;
    font-size: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    cursor: pointer;
    transition: all 0.3s;
    box-shadow: 0 10px 30px rgba(0, 86, 179, 0.3);
}

.btn-confirm-final:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 40px rgba(0, 86, 179, 0.4);
}

@media (max-width: 480px) {
    .booking-container {
        height: 100%;
        max-width: 100%;
        border-radius: 0;
        border: none;
    }
    .main-content { padding: 0 !important; }
}
</style>

<script>
let servicoSelecionado = null;
let dataSelecionada = null;
let horarioSelecionado = null;
let currentStep = 1;
let currentCalendarDate = new Date();

function changeMonth(offset) {
    currentCalendarDate.setMonth(currentCalendarDate.getMonth() + offset);
    gerarCalendario();
}

function goToStep(step) {
    if (step > currentStep && !canAdvance(currentStep)) return;
    
    currentStep = step;
    const slider = document.getElementById('bookingSlider');
    slider.style.transform = `translateX(-${(step - 1) * 25}%)`;
    
    // Update nav
    document.querySelectorAll('.step-modern').forEach((el, idx) => {
        el.classList.remove('active', 'completed');
        if (idx + 1 < step) el.classList.add('completed');
        if (idx + 1 === step) el.classList.add('active');
    });

    if (step === 2) gerarCalendario();
    if (step === 3) carregarHorarios();
    if (step === 4) mostrarResumo();
}

function nextStep() { goToStep(currentStep + 1); }
function prevStep() { goToStep(currentStep - 1); }

function canAdvance(step) {
    if (step === 1) return servicoSelecionado !== null;
    if (step === 2) return dataSelecionada !== null;
    if (step === 3) return horarioSelecionado !== null;
    return true;
}

function selectServico(id, nome, preco) {
    servicoSelecionado = { id, nome, preco };
    document.querySelectorAll('.servico-card-modern').forEach(el => el.classList.remove('active'));
    event.currentTarget.classList.add('active');
    setTimeout(nextStep, 300);
}

function filterServicos() {
    const termo = document.getElementById('searchServico').value.toLowerCase();
    const items = document.querySelectorAll('.servico-card-modern');
    const sections = document.querySelectorAll('.categoria-section');

    items.forEach(item => {
        const nome = item.getAttribute('data-nome');
        item.style.display = nome.includes(termo) ? 'flex' : 'none';
    });

    sections.forEach(sec => {
        const hasVisible = Array.from(sec.querySelectorAll('.servico-card-modern'))
            .some(i => i.style.display !== 'none');
        sec.style.display = hasVisible ? 'block' : 'none';
    });
}

function gerarCalendario() {
    const grid = document.getElementById('calendarGrid');
    const labelMes = document.getElementById('calendarMonth');
    const meses = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
    const hoje = new Date();
    hoje.setHours(0,0,0,0);
    
    const ano = currentCalendarDate.getFullYear();
    const mes = currentCalendarDate.getMonth();
    
    labelMes.textContent = `${meses[mes]} ${ano}`;
    grid.innerHTML = '';

    const diasSemana = ['D', 'S', 'T', 'Q', 'Q', 'S', 'S'];
    diasSemana.forEach(d => {
        const el = document.createElement('div');
        el.className = 'cal-day-label';
        el.textContent = d;
        grid.appendChild(el);
    });

    const primeiroDiaMes = new Date(ano, mes, 1).getDay();
    const ultimoDiaMes = new Date(ano, mes + 1, 0).getDate();

    // Espaços vazios antes do primeiro dia
    for (let i = 0; i < primeiroDiaMes; i++) {
        const el = document.createElement('div');
        el.className = 'cal-day empty';
        grid.appendChild(el);
    }

    // Dias do mês
    for (let i = 1; i <= ultimoDiaMes; i++) {
        const data = new Date(ano, mes, i);
        const el = document.createElement('div');
        el.className = 'cal-day';
        
        const isPast = data < new Date().setHours(0,0,0,0);
        const isWorkingDay = diasFuncionamento.includes(data.getDay());
        
        if (isPast || !isWorkingDay) {
            el.classList.add('disabled');
        }
        
        if (dataSelecionada && data.toDateString() === dataSelecionada.toDateString()) {
            el.classList.add('active');
        }

        el.innerHTML = `<span>${i}</span>`;
        if (!isPast && isWorkingDay) {
            el.onclick = () => {
                dataSelecionada = data;
                document.querySelectorAll('.cal-day').forEach(d => d.classList.remove('active'));
                el.classList.add('active');
                setTimeout(nextStep, 300);
            };
        }
        grid.appendChild(el);
    }
}

async function carregarHorarios() {
    const grid = document.getElementById('horariosGridModern');
    const label = document.getElementById('labelDataSelecionada');
    label.textContent = dataSelecionada.toLocaleDateString('pt-BR', { weekday: 'long', day: 'numeric', month: 'long' });
    
    grid.innerHTML = '<div class="spinner" style="grid-column: 1/-1;"></div>';
    
    const dataStr = dataSelecionada.toISOString().split('T')[0];
    try {
        const response = await fetch(`/barbearia/api/horarios.php?data=${dataStr}`);
        const horarios = await response.json();

        if (horarios.fechado) {
            grid.innerHTML = `<p style="grid-column: 1/-1; text-align: center; color: #ef4444; font-weight: 600; padding: 20px;">${horarios.mensagem}</p>`;
            return;
        }

        grid.innerHTML = '';

        horarios.forEach(h => {
            const el = document.createElement('div');
            el.className = 'horario-btn-modern' + (h.disponivel ? '' : ' disabled');
            if (horarioSelecionado === h.horario) el.classList.add('active');
            
            el.innerHTML = `<span>${h.horario}</span>`;
            if (h.disponivel) {
                el.onclick = () => {
                    horarioSelecionado = h.horario;
                    document.querySelectorAll('.horario-btn-modern').forEach(b => b.classList.remove('active'));
                    el.classList.add('active');
                    setTimeout(nextStep, 300);
                };
            }
            grid.appendChild(el);
        });
    } catch (e) {
        grid.innerHTML = '<p style="color:red; grid-column:1/-1;">Erro ao carregar horários</p>';
    }
}

function mostrarResumo() {
    const container = document.getElementById('resumoFinal');
    container.innerHTML = `
        <div class="resumo-item-modern">
            <div class="resumo-icon-box"><i class="fas fa-cut"></i></div>
            <div class="resumo-info-box">
                <label>Serviço</label>
                <span>${servicoSelecionado.nome}</span>
            </div>
        </div>
        <div class="resumo-item-modern">
            <div class="resumo-icon-box"><i class="far fa-calendar-alt"></i></div>
            <div class="resumo-info-box">
                <label>Data</label>
                <span>${dataSelecionada.toLocaleDateString('pt-BR')}</span>
            </div>
        </div>
        <div class="resumo-item-modern">
            <div class="resumo-icon-box"><i class="far fa-clock"></i></div>
            <div class="resumo-info-box">
                <label>Horário</label>
                <span>${horarioSelecionado}</span>
            </div>
        </div>
        <div class="resumo-item-modern" style="background: var(--primary-color); border-color: var(--primary-color); color: white;">
            <div class="resumo-icon-box" style="color: var(--primary-color);"><i class="fas fa-wallet"></i></div>
            <div class="resumo-info-box">
                <label style="color: rgba(255,255,255,0.7);">Total a Pagar</label>
                <span style="color: white; font-size: 20px;">R$ ${servicoSelecionado.preco.toFixed(2).replace('.', ',')}</span>
            </div>
        </div>
    `;
}

async function confirmarAgendamento() {
    const dataHora = dataSelecionada.toISOString().split('T')[0] + ' ' + horarioSelecionado;
    const nomeParaQuem = document.getElementById('nomeParaQuem').value;
    
    Swal.fire({
        title: 'Confirmar Horário?',
        text: 'O barbeiro estará te esperando!',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: 'var(--primary-color)',
        confirmButtonText: 'Sim, confirmar!',
        cancelButtonText: 'Revisar',
        customClass: { popup: 'rounded-popup' }
    }).then(async (result) => {
        if (result.isConfirmed) {
            Swal.showLoading();
            try {
                const res = await apiRequest('/barbearia/api/agendar.php', 'POST', { 
                    servico_id: servicoSelecionado.id, 
                    data_hora: dataHora,
                    nome_para_quem: nomeParaQuem
                });
                
                if (res.sucesso) {
                    Swal.fire({ title: 'Agendado!', text: 'Seu horário foi reservado.', icon: 'success' })
                        .then(() => window.location.href = 'meus-agendamentos.php');
                } else {
                    Swal.fire('Erro', res.erro, 'error');
                }
            } catch (e) {
                Swal.fire('Erro', 'Não foi possível completar o agendamento.', 'error');
            }
        }
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>
