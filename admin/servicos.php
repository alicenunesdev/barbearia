<?php
/**
 * Gestão de Serviços
 */
require_once '../includes/auth.php';
requireAdmin();

$pageTitle = 'Serviços';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

$mensagem = '';
$tipoMensagem = '';

// Adicionar serviço
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'adicionar') {
    $nome = filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_SPECIAL_CHARS);
    $categoria = filter_input(INPUT_POST, 'categoria', FILTER_SANITIZE_SPECIAL_CHARS);
    $descricao = filter_input(INPUT_POST, 'descricao', FILTER_SANITIZE_SPECIAL_CHARS);
    $preco = floatval($_POST['preco']);
    $duracao = intval($_POST['duracao']);

    query("INSERT INTO servicos (nome, categoria, descricao, preco, duracao_minutos) VALUES (?, ?, ?, ?, ?)",
          [$nome, $categoria, $descricao, $preco, $duracao]);
    $mensagem = 'Serviço adicionado com sucesso!';
    $tipoMensagem = 'success';
}

// Atualizar serviço
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'atualizar') {
    $id = intval($_POST['id']);
    $nome = filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_SPECIAL_CHARS);
    $categoria = filter_input(INPUT_POST, 'categoria', FILTER_SANITIZE_SPECIAL_CHARS);
    $descricao = filter_input(INPUT_POST, 'descricao', FILTER_SANITIZE_SPECIAL_CHARS);
    $preco = floatval($_POST['preco']);
    $duracao = intval($_POST['duracao']);
    $ativo = isset($_POST['ativo']) ? 1 : 0;

    query("UPDATE servicos SET nome = ?, categoria = ?, descricao = ?, preco = ?, duracao_minutos = ?, ativo = ? WHERE id = ?",
          [$nome, $categoria, $descricao, $preco, $duracao, $ativo, $id]);
    $mensagem = 'Serviço atualizado com sucesso!';
    $tipoMensagem = 'success';
}

// Buscar serviços
$servicos = fetchAll("SELECT * FROM servicos ORDER BY nome");
?>

<div class="main-content fade-in">
    <h2 class="page-title">Serviços</h2>

    <?php if ($mensagem): ?>
        <div class="alert alert-<?= $tipoMensagem ?>">
            <i class="fas fa-<?= $tipoMensagem === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
            <?= $mensagem ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-plus"></i> Novo Serviço</h3>
        </div>
        <form method="POST">
            <input type="hidden" name="acao" value="adicionar">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Nome</label>
                    <input type="text" name="nome" class="form-control" required>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Categoria</label>
                    <select name="categoria" class="form-control" required>
                        <option value="Cabelo">Cabelo</option>
                        <option value="Barba">Barba</option>
                        <option value="Estética">Estética</option>
                        <option value="Combos">Combos</option>
                        <option value="Geral">Geral</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Descrição</label>
                    <input type="text" name="descricao" class="form-control">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Preço (R$)</label>
                    <input type="number" name="preco" class="form-control" step="0.01" required>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Duração (min)</label>
                    <input type="number" name="duracao" class="form-control" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary" style="margin-top: 15px;">
                <i class="fas fa-plus"></i> Adicionar Serviço
            </button>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-list"></i> Serviços Cadastrados</h3>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Categoria</th>
                        <th>Descrição</th>
                        <th>Preço</th>
                        <th>Duração</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($servicos as $s): ?>
                    <tr>
                        <td><?= $s['nome'] ?></td>
                        <td><span class="badge" style="background: var(--primary-light); color: var(--primary-color); padding: 4px 8px; border-radius: 6px; font-size: 11px;"><?= $s['categoria'] ?></span></td>
                        <td><?= $s['descricao'] ?? '-' ?></td>
                        <td>R$ <?= number_format($s['preco'], 2, ',', '.') ?></td>
                        <td><?= $s['duracao_minutos'] ?> min</td>
                        <td>
                            <span class="agendamento-status <?= $s['ativo'] ? 'confirmado' : 'cancelado' ?>">
                                <?= $s['ativo'] ? 'Ativo' : 'Inativo' ?>
                            </span>
                        </td>
                        <td>
                            <button class="btn btn-warning btn-sm" onclick="editarServico(<?= $s['id'] ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Editar -->
<div class="modal" id="modalEditar">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Editar Serviço</h3>
            <button class="modal-close" onclick="closeModal('modalEditar')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="acao" value="atualizar">
            <input type="hidden" name="id" id="edit_id">

            <div class="form-group">
                <label class="form-label">Nome</label>
                <input type="text" name="nome" id="edit_nome" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Categoria</label>
                <select name="categoria" id="edit_categoria" class="form-control" required>
                    <option value="Cabelo">Cabelo</option>
                    <option value="Barba">Barba</option>
                    <option value="Estética">Estética</option>
                    <option value="Combos">Combos</option>
                    <option value="Geral">Geral</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Descrição</label>
                <input type="text" name="descricao" id="edit_descricao" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Preço (R$)</label>
                <input type="number" name="preco" id="edit_preco" class="form-control" step="0.01" required>
            </div>
            <div class="form-group">
                <label class="form-label">Duração (min)</label>
                <input type="number" name="duracao" id="edit_duracao" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">
                    <input type="checkbox" name="ativo" id="edit_ativo"> Ativo
                </label>
            </div>

            <button type="submit" class="btn btn-primary btn-block">
                <i class="fas fa-save"></i> Salvar Alterações
            </button>
        </form>
    </div>
</div>

<script>
const servicos = <?= json_encode($servicos) ?>;

function editarServico(id) {
    const servico = servicos.find(s => s.id == id);
    if (!servico) return;

    document.getElementById('edit_id').value = servico.id;
    document.getElementById('edit_nome').value = servico.nome;
    document.getElementById('edit_categoria').value = servico.categoria || 'Geral';
    document.getElementById('edit_descricao').value = servico.descricao || '';
    document.getElementById('edit_preco').value = servico.preco;
    document.getElementById('edit_duracao').value = servico.duracao_minutos;
    document.getElementById('edit_ativo').checked = servico.ativo == 1;

    openModal('modalEditar');
}
</script>

<?php require_once '../includes/footer.php'; ?>
