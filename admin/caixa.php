<?php
/**
 * Controle de Caixa Manual
 */
require_once '../includes/auth.php';
requireAdmin();

// Processar Inserção (ANTES de qualquer output!)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'inserir') {
    // Validar CSRF
    if (!validateCSRF($_POST['csrf_token'] ?? '')) {
        header("Location: caixa.php?erro=security");
        exit;
    }

    $tipo = $_POST['tipo'];
    $descricao = $_POST['descricao'];
    
    // Limpar valor (remover R$, trocar vírgula por ponto)
    $valorRaw = $_POST['valor'];
    $valorRaw = str_replace('R$ ', '', $valorRaw);
    $valorRaw = str_replace('.', '', $valorRaw); // Remover separador de milhar
    $valor = str_replace(',', '.', $valorRaw);
    
    $forma_pagamento = $_POST['forma_pagamento'] ?? 'dinheiro';
    $usuario_id = $_SESSION['usuario_id'];
    $cliente_id = !empty($_POST['cliente_id']) ? $_POST['cliente_id'] : null;
    $agendamento_id = !empty($_POST['agendamento_id']) ? $_POST['agendamento_id'] : null;

    query("INSERT INTO caixa (tipo, descricao, valor, forma_pagamento, usuario_id, cliente_id, agendamento_id) VALUES (?, ?, ?, ?, ?, ?, ?)",
          [$tipo, $descricao, $valor, $forma_pagamento, $usuario_id, $cliente_id, $agendamento_id]);

    // Se vier de um agendamento, marcar como concluído
    if ($agendamento_id) {
        query("UPDATE agendamentos SET status = 'concluido' WHERE id = ?", [$agendamento_id]);
    }

    header("Location: caixa.php?sucesso=1");
    exit;
}

$pageTitle = 'Controle de Caixa';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

// Filtro de Data
$hoje = date('Y-m-d');
$dataFiltro = $_GET['data'] ?? $hoje;

// Buscar movimentações do dia com dados do cliente
$movimentacoes = fetchAll("
    SELECT c.*,
           u.nome as usuario_nome,
           cli.nome as cliente_nome,
           cli.cpf as cliente_cpf,
           cli.telefone as cliente_telefone,
           a.servico_id,
           s.nome as servico_nome,
           s.preco as servico_preco
    FROM caixa c
    LEFT JOIN usuarios u ON c.usuario_id = u.id
    LEFT JOIN usuarios cli ON c.cliente_id = cli.id
    LEFT JOIN agendamentos a ON c.agendamento_id = a.id
    LEFT JOIN servicos s ON a.servico_id = s.id
    WHERE DATE(c.data_movimentacao) = ?
    ORDER BY c.data_movimentacao DESC
", [$dataFiltro]);

// Totais do dia
$totalEntradas = fetch("SELECT SUM(valor) as total FROM caixa WHERE tipo = 'entrada' AND DATE(data_movimentacao) = ?", [$dataFiltro])['total'] ?? 0;
$totalSaidas = fetch("SELECT SUM(valor) as total FROM caixa WHERE tipo = 'saida' AND DATE(data_movimentacao) = ?", [$dataFiltro])['total'] ?? 0;
$saldoDia = $totalEntradas - $totalSaidas;
?>

<div class="main-content fade-in" style="padding: 15px; max-width: 1100px; margin: 0 auto; padding-bottom: 90px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px;">
        <h2 class="page-title" style="margin-bottom: 0; font-size: 22px;">Fluxo de Caixa</h2>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <button class="btn btn-primary" onclick="openModal('modalMovimentacao')" style="padding: 10px 16px; border-radius: 12px; font-size: 13px;">
                <i class="fas fa-plus"></i> Lançamento
            </button>
            <button class="btn" style="background: #10b981; color: white; padding: 10px 16px; border-radius: 12px; font-size: 13px;" onclick="menuFechamento()">
                <i class="fas fa-file-invoice-dollar"></i> Fechar Caixa
            </button>
        </div>
    </div>

    <div class="dashboard-stats grid-3" style="margin-bottom: 30px;">
        <div class="stat-card" style="border-left: 4px solid var(--success-color);">
            <div class="stat-label">Entradas Hoje</div>
            <div class="stat-number" style="color: var(--success-color); font-size: 22px;">R$ <?= number_format($totalEntradas, 2, ',', '.') ?></div>
        </div>
        <div class="stat-card" style="border-left: 4px solid var(--danger-color);">
            <div class="stat-label">Saídas Hoje</div>
            <div class="stat-number" style="color: var(--danger-color); font-size: 22px;">R$ <?= number_format($totalSaidas, 2, ',', '.') ?></div>
        </div>
        <div class="stat-card" style="border-left: 4px solid var(--primary-color);">
            <div class="stat-label">Saldo do Dia</div>
            <div class="stat-number" style="font-size: 22px;">R$ <?= number_format($saldoDia, 2, ',', '.') ?></div>
        </div>
    </div>

    <!-- Abas Estilizadas -->
    <div style="display: flex; gap: 5px; margin-bottom: 20px; background: #e5e7eb; padding: 4px; border-radius: 12px; width: fit-content;">
        <button class="btn-tab-modern active" id="tab-mov" onclick="switchTab('mov')">Movimentações</button>
        <button class="btn-tab-modern" id="tab-fech" onclick="switchTab('fech')">Fechamentos</button>
    </div>

    <div id="section-mov">
        <div class="card" style="border-radius: 18px; padding: 0; overflow: hidden;">
            <div class="card-header" style="padding: 15px 20px; border-bottom: 1px solid #f0f2f5;">
                <h3 class="card-title" style="font-size: 15px;"><i class="fas fa-list"></i> Histórico do Dia</h3>
                <form method="GET" style="display: flex; gap: 10px;">
                    <input type="date" name="data" class="form-control" value="<?= $dataFiltro ?>" onchange="this.form.submit()" style="padding: 6px 12px; font-size: 13px; border-radius: 8px;">
                </form>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <thead style="background: #fafbfc;">
                        <tr>
                            <th style="padding: 12px 20px;">Hora</th>
                            <th>Tipo</th>
                            <th>Descrição / Cliente</th>
                            <th>Pagto</th>
                            <th>Valor</th>
                            <th style="text-align: right; padding-right: 20px;">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($movimentacoes)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 50px;">
                                    <i class="fas fa-receipt" style="font-size: 40px; opacity: 0.2; display: block; margin-bottom: 15px;"></i>
                                    Nenhum registro hoje.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($movimentacoes as $m):
                                $isFechado = $m['fechamento_id'] !== null;
                                $iconesForma = [
                                    'pix' => 'fas fa-qrcode',
                                    'dinheiro' => 'fas fa-money-bill-wave',
                                    'credito' => 'fas fa-credit-card',
                                    'debito' => 'fas fa-credit-card'
                                ];
                                $corForma = [
                                    'pix' => '#32bcad',
                                    'dinheiro' => '#10b981',
                                    'credito' => '#3b82f6',
                                    'debito' => '#6366f1'
                                ];
                                $temCliente = !empty($m['cliente_nome']);
                            ?>
                            <tr class="<?= $isFechado ? 'row-locked' : '' ?>" style="<?= $temCliente ? 'background: rgba(59, 130, 246, 0.02);' : '' ?>">
                                <td style="padding: 15px 20px;">
                                    <div style="font-weight: 700; color: #4b5563;"><?= date('H:i', strtotime($m['data_movimentacao'])) ?></div>
                                </td>
                                <td>
                                    <span style="font-size: 10px; font-weight: 800; color: <?= $m['tipo'] == 'entrada' ? '#10b981' : '#ef4444' ?>; text-transform: uppercase;">
                                        <?= $m['tipo'] == 'entrada' ? '● Entrada' : '● Saída' ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($temCliente): ?>
                                        <div style="font-weight: 700; color: #1f2937;"><?= $m['cliente_nome'] ?></div>
                                        <div style="font-size: 11px; color: #6b7280;"><?= $m['servico_nome'] ?></div>
                                    <?php else: ?>
                                        <div style="color: #4b5563; font-weight: 500;"><?= $m['descricao'] ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($m['forma_pagamento']): ?>
                                        <div style="display: flex; align-items: center; gap: 6px; color: <?= $corForma[$m['forma_pagamento']] ?>;">
                                            <i class="<?= $iconesForma[$m['forma_pagamento']] ?>" style="font-size: 14px;"></i>
                                            <span style="font-size: 11px; font-weight: 700; text-transform: uppercase;"><?= $m['forma_pagamento'] ?></span>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: #cbd5e1;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="font-weight: 800; color: <?= $m['tipo'] == 'entrada' ? '#10b981' : '#ef4444' ?>;">
                                        R$ <?= number_format($m['valor'], 2, ',', '.') ?>
                                    </div>
                                </td>
                                <td style="text-align: right; padding-right: 20px;">
                                    <?php if ($isFechado): ?>
                                        <i class="fas fa-lock" style="color: #cbd5e1;" title="Fechado"></i>
                                    <?php else: ?>
                                        <div style="display: flex; gap: 8px; justify-content: flex-end;">
                                            <button class="btn-action-mini" onclick="editarMov(<?= htmlspecialchars(json_encode($m)) ?>)" style="color: #3b82f6;"><i class="fas fa-edit"></i></button>
                                            <button class="btn-action-mini" onclick="excluirMov(<?= $m['id'] ?>)" style="color: #ef4444;"><i class="fas fa-trash"></i></button>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="section-fech" style="display: none;">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-history"></i> Histórico de Fechamentos</h3>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Tipo</th>
                            <th>Período</th>
                            <th>Entradas</th>
                            <th>Saídas</th>
                            <th>Saldo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $fechamentos = fetchAll("SELECT * FROM fechamentos ORDER BY criado_em DESC LIMIT 20");
                        if (empty($fechamentos)):
                        ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 30px;">Nenhum fechamento realizado.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($fechamentos as $f): ?>
                            <tr>
                                <td><?= date('d/m/Y H:i', strtotime($f['criado_em'])) ?></td>
                                <td><span class="agendamento-status concluido" style="text-transform: capitalize;"><?= $f['tipo'] ?></span></td>
                                <td style="font-size: 12px;"><?= date('d/m/Y', strtotime($f['data_inicio'])) ?> - <?= date('d/m/Y', strtotime($f['data_fim'])) ?></td>
                                <td style="color: var(--success-color);">R$ <?= number_format($f['total_entradas'], 2, ',', '.') ?></td>
                                <td style="color: var(--danger-color);">R$ <?= number_format($f['total_saidas'], 2, ',', '.') ?></td>
                                <td style="font-weight: 700;">R$ <?= number_format($f['saldo'], 2, ',', '.') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Nova Movimentação -->
    <div class="modal" id="modalMovimentacao">
        <div class="modal-content" style="max-width: 500px; border-radius: 20px;">
            <div class="modal-header" style="border-bottom: 2px solid #f0f2f5;">
                <h3 style="font-size: 18px; color: var(--primary-color);">
                    <i class="fas fa-plus-circle"></i> Nova Movimentação de Caixa
                </h3>
                <button class="modal-close" onclick="closeModal('modalMovimentacao')">&times;</button>
            </div>
            <form method="POST" style="padding: 20px 0;">
                <input type="hidden" name="acao" value="inserir">
                <input type="hidden" name="csrf_token" value="<?= getCSRFToken() ?>">

                <!-- Tipo de Lançamento -->
                <div style="margin-bottom: 16px;">
                    <label class="form-label" style="font-size: 13px; font-weight: 600; color: #374151;">Tipo de Lançamento</label>
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px;">
                        <label style="cursor: pointer;">
                            <input type="radio" name="tipo" value="entrada" <?= (isset($_GET['tipo']) && $_GET['tipo'] == 'entrada') ? 'checked' : '' ?> style="display: none;" onchange="toggleClienteSelect(this.value)">
                            <div class="tipo-card entrada" style="text-align: center; padding: 14px; border: 2px solid #e5e7eb; border-radius: 12px; transition: all 0.2s;">
                                <i class="fas fa-arrow-down" style="font-size: 20px; color: #10b981; margin-bottom: 6px;"></i>
                                <div style="font-weight: 600; font-size: 13px; color: #374151;">Entrada</div>
                                <div style="font-size: 10px; color: #6b7280;">Ganho / Recebimento</div>
                            </div>
                        </label>
                        <label style="cursor: pointer;">
                            <input type="radio" name="tipo" value="saida" <?= (isset($_GET['tipo']) && $_GET['tipo'] == 'saida') ? 'checked' : '' ?> style="display: none;" onchange="toggleClienteSelect(this.value)">
                            <div class="tipo-card saida" style="text-align: center; padding: 14px; border: 2px solid #e5e7eb; border-radius: 12px; transition: all 0.2s;">
                                <i class="fas fa-arrow-up" style="font-size: 20px; color: #ef4444; margin-bottom: 6px;"></i>
                                <div style="font-weight: 600; font-size: 13px; color: #374151;">Saída</div>
                                <div style="font-size: 10px; color: #6b7280;">Gasto / Pagamento</div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Cliente (apenas para entradas) -->
                <div id="div_cliente" class="form-group" style="margin-bottom: 16px;">
                    <label class="form-label" style="font-size: 13px; font-weight: 600; color: #374151;">
                        <i class="fas fa-user"></i> Cliente <span style="color: #6b7280; font-size: 11px;">(opcional)</span>
                    </label>
                    <div style="position: relative;">
                        <input type="text" id="filtro_cliente" class="form-control"
                               placeholder="🔍 Digite nome ou CPF para filtrar..."
                               style="border-radius: 10px; padding: 12px; width: 100%;"
                               autocomplete="off">
                        <div id="cliente_lista" style="position: absolute; top: 100%; left: 0; right: 0;
                               background: white; border: 1px solid #e5e7eb; border-radius: 10px;
                               max-height: 200px; overflow-y: auto; z-index: 1000;
                               box-shadow: 0 4px 12px rgba(0,0,0,0.15); display: none; margin-top: 4px;">
                        </div>
                    </div>
                    <select name="cliente_id" id="select_cliente" class="form-control" style="display: none;">
                        <option value="">Selecione um cliente...</option>
                        <?php
                        $clientes = fetchAll("SELECT id, nome, cpf FROM usuarios WHERE tipo = 'cliente' ORDER BY nome");
                        foreach ($clientes as $c):
                            $label = $c['nome'] . ($c['cpf'] ? " - " . $c['cpf'] : "");
                        ?>
                        <option value="<?= $c['id'] ?>"
                                data-nome="<?= htmlspecialchars($c['nome']) ?>"
                                data-cpf="<?= htmlspecialchars($c['cpf'] ?? '') ?>"
                                <?= (isset($_GET['cliente_id']) && $_GET['cliente_id'] == $c['id']) ? 'selected' : '' ?>>
                            <?= $label ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <div id="cliente_selecionado" style="display: none; margin-top: 8px;
                           background: linear-gradient(135deg, #eff6ff, #dbeafe); border: 1px solid #3b82f6; border-radius: 8px;
                           padding: 10px 12px; font-size: 13px; color: #1e40af;">
                        <i class="fas fa-check-circle" style="color: #3b82f6;"></i>
                        <span id="cliente_nome_selecionado"></span>
                        <button type="button" onclick="limparCliente()"
                                style="float: right; background: none; border: none; color: #dc2626;
                                       cursor: pointer; font-size: 16px; padding: 0; line-height: 1;">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>

                <!-- Descrição -->
                <div class="form-group" style="margin-bottom: 16px;">
                    <label class="form-label" style="font-size: 13px; font-weight: 600; color: #374151;">
                        <i class="fas fa-align-left"></i> Descrição
                    </label>
                    <input type="text" name="descricao" class="form-control"
                           value="<?= $_GET['desc'] ?? '' ?>"
                           placeholder="Ex: Corte de Cabelo, Venda de produto, Pagamento de luz..."
                           style="border-radius: 10px; padding: 12px;"
                           required>
                </div>

                <!-- Forma de Pagamento -->
                <div class="form-group" style="margin-bottom: 16px;">
                    <label class="form-label" style="font-size: 13px; font-weight: 600; color: #374151;">
                        <i class="fas fa-wallet"></i> Forma de Pagamento
                    </label>
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px;">
                        <label style="cursor: pointer;">
                            <input type="radio" name="forma_pagamento" value="pix" style="display: none;">
                            <div class="pagamento-card pix" style="text-align: center; padding: 12px; border: 2px solid #e5e7eb; border-radius: 12px; transition: all 0.2s;">
                                <i class="fas fa-qrcode" style="font-size: 24px; color: #32bcad; margin-bottom: 4px;"></i>
                                <div style="font-weight: 600; font-size: 12px; color: #374151;">PIX</div>
                            </div>
                        </label>
                        <label style="cursor: pointer;">
                            <input type="radio" name="forma_pagamento" value="dinheiro" checked style="display: none;">
                            <div class="pagamento-card dinheiro" style="text-align: center; padding: 12px; border: 2px solid #e5e7eb; border-radius: 12px; transition: all 0.2s;">
                                <i class="fas fa-money-bill-wave" style="font-size: 24px; color: #10b981; margin-bottom: 4px;"></i>
                                <div style="font-weight: 600; font-size: 12px; color: #374151;">Dinheiro</div>
                            </div>
                        </label>
                        <label style="cursor: pointer;">
                            <input type="radio" name="forma_pagamento" value="credito" style="display: none;">
                            <div class="pagamento-card credito" style="text-align: center; padding: 12px; border: 2px solid #e5e7eb; border-radius: 12px; transition: all 0.2s;">
                                <i class="fas fa-credit-card" style="font-size: 24px; color: #3b82f6; margin-bottom: 4px;"></i>
                                <div style="font-weight: 600; font-size: 12px; color: #374151;">Crédito</div>
                            </div>
                        </label>
                        <label style="cursor: pointer;">
                            <input type="radio" name="forma_pagamento" value="debito" style="display: none;">
                            <div class="pagamento-card debito" style="text-align: center; padding: 12px; border: 2px solid #e5e7eb; border-radius: 12px; transition: all 0.2s;">
                                <i class="fas fa-credit-card" style="font-size: 24px; color: #6366f1; margin-bottom: 4px;"></i>
                                <div style="font-weight: 600; font-size: 12px; color: #374151;">Débito</div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Valor -->
                <div class="form-group" style="margin-bottom: 20px;">
                    <label class="form-label" style="font-size: 13px; font-weight: 600; color: #374151;">
                        <i class="fas fa-tag"></i> Valor (R$)
                    </label>
                    <input type="text" name="valor" id="valor_input" class="form-control"
                           value="<?= $_GET['valor'] ?? '' ?>"
                           placeholder="0,00"
                           style="border-radius: 10px; padding: 12px; font-size: 18px; font-weight: 700;"
                           required>
                </div>

                <input type="hidden" name="agendamento_id" value="<?= $_GET['agendamento_id'] ?? '' ?>">
                <button type="submit" class="btn btn-primary" style="width: 100%; border-radius: 12px; padding: 14px; font-weight: 600; font-size: 15px;">
                    <i class="fas fa-check-circle"></i> Confirmar Lançamento
                </button>
            </form>
        </div>
    </div>
</div>

<style>
.btn-tab {
    padding: 10px 20px;
    border: none;
    background: #f3f4f6;
    color: #6b7280;
    font-weight: 600;
    cursor: pointer;
    border-radius: 10px 10px 0 0;
    transition: all 0.2s;
}
.btn-tab.active {
    background: white;
    color: var(--primary-color);
    box-shadow: 0 -2px 10px rgba(0,0,0,0.05);
}
.row-locked {
    background-color: #f9fafb;
}
.btn-icon-sm {
    background: none;
    border: none;
    cursor: pointer;
    padding: 5px;
    border-radius: 5px;
    transition: background 0.2s;
}
.btn-icon-sm:hover {
    background: #f3f4f6;
}

/* Cards de Tipo */
.tipo-card.entrada:hover,
.tipo-card.entrada:has(input:checked) {
    border-color: #10b981;
    background: linear-gradient(135deg, #ecfdf5, #d1fae5);
}
.tipo-card.saida:hover,
.tipo-card.saida:has(input:checked) {
    border-color: #ef4444;
    background: linear-gradient(135deg, #fef2f2, #fee2e2);
}

/* Cards de Pagamento */
.pagamento-card.pix:hover,
.pagamento-card.pix:has(input:checked) {
    border-color: #32bcad;
    background: linear-gradient(135deg, #e6f7f6, #d1f0ed);
}
.pagamento-card.dinheiro:hover,
.pagamento-card.dinheiro:has(input:checked) {
    border-color: #10b981;
    background: linear-gradient(135deg, #ecfdf5, #d1fae5);
}
.pagamento-card.credito:hover,
.pagamento-card.credito:has(input:checked) {
    border-color: #3b82f6;
    background: linear-gradient(135deg, #eff6ff, #dbeafe);
}
.pagamento-card.debito:hover,
.pagamento-card.debito:has(input:checked) {
    border-color: #6366f1;
    background: linear-gradient(135deg, #eef2ff, #e0e7ff);
}
</style>

<script>
let clienteSelecionadoId = null;

function switchTab(tab) {
    document.getElementById('section-mov').style.display = (tab === 'mov') ? 'block' : 'none';
    document.getElementById('section-fech').style.display = (tab === 'fech') ? 'block' : 'none';
    document.getElementById('tab-mov').classList.toggle('active', tab === 'mov');
    document.getElementById('tab-fech').classList.toggle('active', tab === 'fech');
}

function menuFechamento() {
    Swal.fire({
        title: 'Fechar Caixa',
        text: 'Selecione o período para o fechamento. Atenção: Movimentações fechadas não podem ser editadas.',
        icon: 'info',
        showCancelButton: true,
        confirmButtonText: 'Continuar',
        cancelButtonText: 'Cancelar',
        html: `
            <div style="margin-top: 20px;">
                <select id="tipo_fechamento" class="swal2-select" style="display: flex; margin: 0 auto;">
                    <option value="diario">Fechamento Diário (Hoje)</option>
                    <option value="semanal">Fechamento Semanal (Esta semana)</option>
                    <option value="mensal">Fechamento Mensal (Este mês)</option>
                </select>
            </div>
        `,
        preConfirm: () => {
            return document.getElementById('tipo_fechamento').value;
        }
    }).then((result) => {
        if (result.isConfirmed) {
            realizarFechamento(result.value);
        }
    });
}

function realizarFechamento(tipo) {
    Swal.fire({
        title: 'Realizando fechamento...',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    apiRequest('/barbearia/api/fechar-caixa.php', 'POST', { tipo: tipo })
    .then(res => {
        if (res.sucesso) {
            Swal.fire({
                icon: 'success',
                title: 'Caixa Fechado!',
                html: `
                    <div style="text-align: left;">
                        <p><strong>Entradas:</strong> R$ ${res.resumo.entradas.toLocaleString('pt-BR', {minimumFractionDigits: 2})}</p>
                        <p><strong>Saídas:</strong> R$ ${res.resumo.saidas.toLocaleString('pt-BR', {minimumFractionDigits: 2})}</p>
                        <p><strong>Saldo:</strong> R$ ${res.resumo.saldo.toLocaleString('pt-BR', {minimumFractionDigits: 2})}</p>
                    </div>
                `
            }).then(() => location.reload());
        } else {
            Swal.fire('Erro', res.erro, 'error');
        }
    });
}

function excluirMov(id) {
    Swal.fire({
        title: 'Excluir movimentação?',
        text: 'Esta ação não pode ser desfeita.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        confirmButtonText: 'Sim, excluir',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            apiRequest('/barbearia/api/caixa-acoes.php', 'POST', { acao: 'excluir', id: id })
            .then(res => {
                if (res.sucesso) {
                    location.reload();
                } else {
                    Swal.fire('Erro', res.erro, 'error');
                }
            });
        }
    });
}

function editarMov(mov) {
    Swal.fire({
        title: 'Editar Movimentação',
        html: `
            <input id="edit_desc" class="swal2-input" placeholder="Descrição" value="${mov.descricao}">
            <input id="edit_valor" class="swal2-input" placeholder="Valor" value="${mov.valor}">
            <select id="edit_tipo" class="swal2-select">
                <option value="entrada" ${mov.tipo === 'entrada' ? 'selected' : ''}>Entrada</option>
                <option value="saida" ${mov.tipo === 'saida' ? 'selected' : ''}>Saída</option>
            </select>
        `,
        showCancelButton: true,
        confirmButtonText: 'Salvar',
        preConfirm: () => {
            return {
                descricao: document.getElementById('edit_desc').value,
                valor: document.getElementById('edit_valor').value,
                tipo: document.getElementById('edit_tipo').value
            }
        }
    }).then((result) => {
        if (result.isConfirmed) {
            apiRequest('/barbearia/api/caixa-acoes.php', 'POST', {
                acao: 'editar',
                id: mov.id,
                ...result.value
            })
            .then(res => {
                if (res.sucesso) {
                    location.reload();
                } else {
                    Swal.fire('Erro', res.erro, 'error');
                }
            });
        }
    });
}

function toggleClienteSelect(tipo) {
    const divCliente = document.getElementById('div_cliente');
    if (divCliente) {
        divCliente.style.display = (tipo === 'entrada') ? 'block' : 'none';
    }
}

// Filtro de Clientes em tempo real
document.getElementById('filtro_cliente')?.addEventListener('input', function(e) {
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
    document.getElementById('select_cliente').value = id;
    document.getElementById('filtro_cliente').value = `${nome} ${cpf ? '(' + cpf + ')' : ''}`;
    document.getElementById('cliente_nome_selecionado').textContent = nome + (cpf ? ' - CPF: ' + cpf : '');
    document.getElementById('cliente_selecionado').style.display = 'block';
    document.getElementById('cliente_lista').style.display = 'none';
}

function limparCliente() {
    clienteSelecionadoId = null;
    document.getElementById('select_cliente').value = '';
    document.getElementById('filtro_cliente').value = '';
    document.getElementById('cliente_selecionado').style.display = 'none';
    document.getElementById('filtro_cliente').focus();
}

// Fechar lista ao clicar fora
document.addEventListener('click', function(e) {
    if (!e.target.closest('#filtro_cliente') && !e.target.closest('#cliente_lista')) {
        document.getElementById('cliente_lista').style.display = 'none';
    }
});

// Máscara de valor em dinheiro
document.getElementById('valor_input')?.addEventListener('input', function(e) {
    let valor = e.target.value.replace(/\D/g, '');
    valor = (valor / 100).toFixed(2) + '';
    valor = valor.replace('.', ',');
    valor = valor.replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1.');
    e.target.value = 'R$ ' + valor;
});

// Seleção visual dos cards de pagamento
document.querySelectorAll('input[name="forma_pagamento"]').forEach(radio => {
    radio.addEventListener('change', function() {
        document.querySelectorAll('.pagamento-card').forEach(card => {
            card.style.borderColor = '#e5e7eb';
            card.style.background = 'white';
        });
        const card = this.parentElement.querySelector('.pagamento-card');
        if (card) {
            const cores = {
                'pix': '#32bcad',
                'dinheiro': '#10b981',
                'credito': '#3b82f6',
                'debito': '#6366f1'
            };
            const cor = cores[this.value] || '#e5e7eb';
            card.style.borderColor = cor;
            card.style.background = `linear-gradient(135deg, ${cor}15, ${cor}30)`;
        }
    });
});

// Seleção visual dos cards de tipo
document.querySelectorAll('input[name="tipo"]').forEach(radio => {
    radio.addEventListener('change', function() {
        document.querySelectorAll('.tipo-card').forEach(card => {
            card.style.borderColor = '#e5e7eb';
            card.style.background = 'white';
        });
        const card = this.parentElement.querySelector('.tipo-card');
        if (card) {
            const cor = this.value === 'entrada' ? '#10b981' : '#ef4444';
            card.style.borderColor = cor;
            card.style.background = `linear-gradient(135deg, ${cor}15, ${cor}30)`;
        }
    });
});

// Abrir modal automaticamente se houver parâmetros na URL
window.onload = function() {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('agendamento_id')) {
        openModal('modalMovimentacao');
        toggleClienteSelect('entrada');
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>
