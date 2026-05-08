<?php
/**
 * Configurações da Barbearia
 */
require_once '../includes/auth.php';
requireAdmin();

$pageTitle = 'Configurações';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

// Buscar configurações atuais
$config = [];
$configs = fetchAll("SELECT * FROM configuracoes");
foreach ($configs as $c) {
    $config[$c['chave']] = $c['valor'];
}

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ob_start(); // Prevenir headers already sent

    foreach ($_POST as $chave => $valor) {
        if (in_array($chave, ['nome_barbearia', 'nome_cor', 'horario_inicio', 'horario_fim', 'intervalo_minutos', 'dias_funcionamento'])) {
            $valor_salvar = is_array($valor) ? implode(',', $valor) : $valor;
            $existe = fetch("SELECT id FROM configuracoes WHERE chave = ?", [$chave]);
            if ($existe) {
                query("UPDATE configuracoes SET valor = ? WHERE chave = ?", [$valor_salvar, $chave]);
            } else {
                query("INSERT INTO configuracoes (chave, valor) VALUES (?, ?)", [$chave, $valor_salvar]);
            }
        }
    }

    // Se dias_funcionamento não estiver no POST (nenhum dia selecionado), limpar
    if (!isset($_POST['dias_funcionamento'])) {
        query("UPDATE configuracoes SET valor = '' WHERE chave = 'dias_funcionamento'");
    }

    // Processar Logo
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === 0) {
        $ext = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
        $novoNome = 'logo_' . time() . '.' . $ext;
        $destino = '../assets/img/' . $novoNome;

        if (move_uploaded_file($_FILES['logo']['tmp_name'], $destino)) {
            $chave = 'logo_path';
            $valor = '/barbearia/assets/img/' . $novoNome;
            $existe = fetch("SELECT id FROM configuracoes WHERE chave = ?", [$chave]);
            if ($existe) {
                query("UPDATE configuracoes SET valor = ? WHERE chave = ?", [$valor, $chave]);
            } else {
                query("INSERT INTO configuracoes (chave, valor) VALUES (?, ?)", [$chave, $valor]);
            }
        }
    }

    ob_end_clean();
    header("Location: configuracoes.php?sucesso=1");
    exit;
}
?>

<div class="main-content fade-in">
    <h2 class="page-title">Configurações do Sistema</h2>

    <?php if (isset($_GET['sucesso'])): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> Configurações salvas com sucesso!
    </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
            <!-- Informações Gerais -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-info-circle"></i> Informações Gerais</h3>
                </div>
                <div class="form-group">
                    <label class="form-label">Nome da Barbearia</label>
                    <input type="text" name="nome_barbearia" class="form-control" value="<?= $config['nome_barbearia'] ?? '' ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Cor do Nome</label>
                    <input type="color" name="nome_cor" class="form-control" value="<?= $config['nome_cor'] ?? '#0056b3' ?>" style="height: 45px; padding: 5px;">
                </div>
                <div class="form-group">
                    <label class="form-label">Logo da Barbearia</label>
                    <?php if (isset($config['logo_path'])): ?>
                        <div style="margin-bottom: 10px;">
                            <img src="<?= $config['logo_path'] ?>" alt="Logo" style="max-height: 80px; border-radius: 8px;">
                        </div>
                    <?php endif; ?>
                    <input type="file" name="logo" class="form-control" accept="image/*">
                    <small style="color: var(--text-muted);">Recomendado: 512x512px (PNG ou JPG)</small>
                </div>
            </div>

            <!-- Horários de Funcionamento -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-clock"></i> Horário de Funcionamento</h3>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label class="form-label">Início</label>
                        <input type="time" name="horario_inicio" class="form-control" value="<?= $config['horario_inicio'] ?? '09:00' ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Fim</label>
                        <input type="time" name="horario_fim" class="form-control" value="<?= $config['horario_fim'] ?? '20:00' ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Intervalo entre Agendamentos (minutos)</label>
                    <select name="intervalo_minutos" class="form-control">
                        <option value="15" <?= ($config['intervalo_minutos'] ?? '') == '15' ? 'selected' : '' ?>>15 minutos</option>
                        <option value="30" <?= ($config['intervalo_minutos'] ?? '') == '30' ? 'selected' : '' ?>>30 minutos</option>
                        <option value="45" <?= ($config['intervalo_minutos'] ?? '') == '45' ? 'selected' : '' ?>>45 minutos</option>
                        <option value="60" <?= ($config['intervalo_minutos'] ?? '') == '60' ? 'selected' : '' ?>>60 minutos</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Dias de Funcionamento</label>
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px;">
                        <?php
                        $diasSemana = [
                            0 => 'Domingo',
                            1 => 'Segunda-feira',
                            2 => 'Terça-feira',
                            3 => 'Quarta-feira',
                            4 => 'Quinta-feira',
                            5 => 'Sexta-feira',
                            6 => 'Sábado'
                        ];
                        $diasAtivos = explode(',', $config['dias_funcionamento'] ?? '1,2,3,4,5,6');
                        foreach ($diasSemana as $valor => $label):
                        ?>
                        <label style="display: flex; align-items: center; gap: 8px; font-size: 14px; cursor: pointer;">
                            <input type="checkbox" name="dias_funcionamento[]" value="<?= $valor ?>" <?= in_array($valor, $diasAtivos) ? 'checked' : '' ?>>
                            <?= $label ?>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Backup e Segurança -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-shield-alt"></i> Segurança e Dados</h3>
                </div>
                <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 20px;">
                    Recomendamos baixar o backup do banco de dados semanalmente para garantir a segurança das informações.
                </p>
                <a href="../api/backup.php" class="btn btn-warning btn-block">
                    <i class="fas fa-download"></i> Baixar Backup Completo (.SQL)
                </a>
            </div>
        </div>

        <div style="margin-top: 20px;">
            <button type="submit" class="btn btn-primary btn-block">
                <i class="fas fa-save"></i> Salvar Todas as Configurações
            </button>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>
