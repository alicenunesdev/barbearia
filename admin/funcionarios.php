<?php
/**
 * Gestão de Funcionários com Permissões Dinâmicas
 */
require_once '../includes/auth.php';
requireAdmin();

$pageTitle = 'Funcionários';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

// Buscar todos os funcionários
$funcionarios = fetchAll("
    SELECT * FROM usuarios 
    WHERE tipo IN ('barbeiro', 'admin') 
    ORDER BY tipo, nome
");

$telasDisponiveis = [
    'dashboard' => ['label' => 'Dashboard (Início)', 'icon' => 'fas fa-home'],
    'agenda' => ['label' => 'Agenda', 'icon' => 'fas fa-calendar-alt'],
    'barbeiro' => ['label' => 'Painel do Barbeiro', 'icon' => 'fas fa-cut'],
    'clientes' => ['label' => 'Gestão de Clientes', 'icon' => 'fas fa-users'],
    'funcionarios' => ['label' => 'Gestão de Equipe', 'icon' => 'fas fa-id-card'],
    'faturamento' => ['label' => 'Financeiro', 'icon' => 'fas fa-wallet'],
    'caixa' => ['label' => 'Caixa', 'icon' => 'fas fa-cash-register'],
    'servicos' => ['label' => 'Serviços', 'icon' => 'fas fa-cut'],
    'configuracoes' => ['label' => 'Configurações', 'icon' => 'fas fa-cog']
];
?>

<style>
/* Estilo para Chaves Seletoras (Toggle Switches) */
.switch {
  position: relative;
  display: inline-block;
  width: 44px;
  height: 22px;
}

.switch input { 
  opacity: 0;
  width: 0;
  height: 0;
}

.slider {
  position: absolute;
  cursor: pointer;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: #ccc;
  -webkit-transition: .4s;
  transition: .4s;
  border-radius: 22px;
}

.slider:before {
  position: absolute;
  content: "";
  height: 16px;
  width: 16px;
  left: 3px;
  bottom: 3px;
  background-color: white;
  -webkit-transition: .4s;
  transition: .4s;
  border-radius: 50%;
}

input:checked + .slider {
  background-color: var(--primary-color);
}

input:focus + .slider {
  box-shadow: 0 0 1px var(--primary-color);
}

input:checked + .slider:before {
  -webkit-transform: translateX(22px);
  -ms-transform: translateX(22px);
  transform: translateX(22px);
}

.permission-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 15px;
    background: white;
    border: 1px solid #edf2f7;
    border-radius: 12px;
    margin-bottom: 8px;
}

.permission-info {
    display: flex;
    align-items: center;
    gap: 12px;
}

.permission-info i {
    color: var(--primary-color);
    width: 20px;
    text-align: center;
}

.permission-label {
    font-size: 14px;
    font-weight: 500;
    color: #4a5568;
}
</style>

<div class="main-content fade-in">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px;">
        <h2 class="page-title" style="margin-bottom: 0;">Equipe / Funcionários</h2>
        <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            <button class="btn btn-primary" onclick="abrirModalNovo()">
                <i class="fas fa-user-plus"></i> Novo Funcionário
            </button>
        </div>
    </div>

    <?php if (isset($_SESSION['sucesso'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?= $_SESSION['sucesso']; unset($_SESSION['sucesso']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['erro'])): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?= $_SESSION['erro']; unset($_SESSION['erro']); ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-id-card"></i> Lista de Funcionários</h3>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Cargo</th>
                        <th>Email</th>
                        <th>Permissões</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($funcionarios as $f): ?>
                    <tr>
                        <td><strong><?= $f['nome'] ?></strong></td>
                        <td>
                            <span class="badge" style="background: <?= $f['tipo'] == 'admin' ? '#ef4444' : '#3b82f6' ?>; color: white;">
                                <?= strtoupper($f['tipo']) ?>
                            </span>
                        </td>
                        <td><?= $f['email'] ?></td>
                        <td>
                            <div style="display: flex; flex-wrap: wrap; gap: 4px; max-width: 300px;">
                                <?php 
                                $perms = explode(',', $f['permissoes'] ?? '');
                                foreach($perms as $p): 
                                    if(isset($telasDisponiveis[$p])):
                                ?>
                                    <span style="font-size: 10px; background: #f1f5f9; padding: 2px 6px; border-radius: 4px; color: #475569;">
                                        <?= $telasDisponiveis[$p]['label'] ?>
                                    </span>
                                <?php 
                                    endif;
                                endforeach; 
                                ?>
                            </div>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-outline" onclick="editarFuncionario(<?= htmlspecialchars(json_encode($f)) ?>)">
                                <i class="fas fa-edit"></i> Editar
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Funcionário -->
    <div class="modal" id="modalFuncionario">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h3 id="modalTitle">Cadastrar Funcionário</h3>
                <button class="modal-close" onclick="closeModal('modalFuncionario')">&times;</button>
            </div>
            <form action="/barbearia/api/admin-funcionario.php" method="POST" id="formFuncionario">
                <input type="hidden" name="id" id="func_id">
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label class="form-label">Nome Completo</label>
                        <input type="text" name="nome" id="func_nome" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tipo</label>
                        <select name="tipo" id="func_tipo" class="form-control" required onchange="ajustarPermissoesPadrao()">
                            <option value="barbeiro">Barbeiro</option>
                            <option value="admin">Administrador</option>
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label class="form-label">E-mail</label>
                        <input type="email" name="email" id="func_email" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" id="labelSenha">Senha de Acesso</label>
                        <input type="password" name="senha" id="func_senha" class="form-control" minlength="6">
                        <small id="hintSenha" style="display:none; color: #64748b;">Deixe em branco para não alterar</small>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Telefone</label>
                    <input type="text" name="telefone" id="func_telefone" class="form-control">
                </div>

                <div style="margin-top: 20px;">
                    <label class="form-label" style="font-weight: 700; color: #1e293b; margin-bottom: 15px; display: block; border-bottom: 2px solid #f1f5f9; padding-bottom: 8px;">
                        <i class="fas fa-shield-alt"></i> Permissões de Acesso (Telas)
                    </label>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <?php foreach($telasDisponiveis as $chave => $info): ?>
                        <div class="permission-item">
                            <div class="permission-info">
                                <i class="<?= $info['icon'] ?>"></i>
                                <span class="permission-label"><?= $info['label'] ?></span>
                            </div>
                            <label class="switch">
                                <input type="checkbox" name="permissoes[]" value="<?= $chave ?>" class="perm-check" data-tela="<?= $chave ?>">
                                <span class="slider"></span>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div style="margin-top: 25px;">
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-save"></i> <span id="btnText">Cadastrar Funcionário</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function abrirModalNovo() {
    document.getElementById('modalTitle').textContent = 'Cadastrar Novo Funcionário';
    document.getElementById('btnText').textContent = 'Cadastrar Funcionário';
    document.getElementById('formFuncionario').reset();
    document.getElementById('func_id').value = '';
    document.getElementById('func_senha').required = true;
    document.getElementById('hintSenha').style.display = 'none';
    ajustarPermissoesPadrao();
    openModal('modalFuncionario');
}

function editarFuncionario(func) {
    document.getElementById('modalTitle').textContent = 'Editar Funcionário';
    document.getElementById('btnText').textContent = 'Salvar Alterações';
    document.getElementById('func_id').value = func.id;
    document.getElementById('func_nome').value = func.nome;
    document.getElementById('func_tipo').value = func.tipo;
    document.getElementById('func_email').value = func.email;
    document.getElementById('func_telefone').value = func.telefone || '';
    document.getElementById('func_senha').required = false;
    document.getElementById('hintSenha').style.display = 'block';

    // Marcar permissões
    const perms = (func.permissoes || '').split(',');
    document.querySelectorAll('.perm-check').forEach(check => {
        check.checked = perms.includes(check.value);
    });

    openModal('modalFuncionario');
}

function ajustarPermissoesPadrao() {
    if (document.getElementById('func_id').value !== '') return; // Não mudar se for edição

    const tipo = document.getElementById('func_tipo').value;
    const permsAdmin = ['dashboard', 'agenda', 'barbeiro', 'clientes', 'funcionarios', 'faturamento', 'caixa', 'servicos', 'configuracoes'];
    const permsBarbeiro = ['barbeiro', 'agenda'];

    document.querySelectorAll('.perm-check').forEach(check => {
        if (tipo === 'admin') {
            check.checked = permsAdmin.includes(check.value);
        } else {
            check.checked = permsBarbeiro.includes(check.value);
        }
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>
