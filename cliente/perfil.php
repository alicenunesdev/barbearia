<?php
/**
 * Perfil do Cliente
 */
require_once '../includes/auth.php';
requireLogin();

$pageTitle = 'Meu Perfil';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

$usuario_id = $_SESSION['usuario_id'];
$usuario = fetch("SELECT * FROM usuarios WHERE id = ?", [$usuario_id]);

// Remover foto
if (isset($_GET['remover_foto'])) {
    if (!empty($usuario['foto_path']) && file_exists('../' . $usuario['foto_path'])) {
        unlink('../' . $usuario['foto_path']);
    }
    query("UPDATE usuarios SET foto_path = NULL WHERE id = ?", [$usuario_id]);
    header("Location: perfil.php?sucesso=1");
    exit;
}

// Processar atualização
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = $_POST['nome'] ?? '';
    $telefone = $_POST['telefone'] ?? '';
    $senha_nova = $_POST['senha_nova'] ?? '';

    try {
        // Atualizar dados
        if (!empty($senha_nova)) {
            $senhaHash = password_hash($senha_nova, PASSWORD_DEFAULT);
            query("UPDATE usuarios SET nome = ?, telefone = ?, senha = ? WHERE id = ?", [$nome, $telefone, $senhaHash, $usuario_id]);
        } else {
            query("UPDATE usuarios SET nome = ?, telefone = ? WHERE id = ?", [$nome, $telefone, $usuario_id]);
        }

        // Processar foto de perfil
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
            $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
            $extensoesPermitidas = ['jpg', 'jpeg', 'png', 'gif'];

            if (in_array(strtolower($ext), $extensoesPermitidas)) {
                $novoNome = 'foto_' . $usuario_id . '_' . time() . '.' . $ext;
                $destino = '../assets/img/perfil/' . $novoNome;

                // Criar diretório se não existir
                if (!is_dir('../assets/img/perfil')) {
                    mkdir('../assets/img/perfil', 0777, true);
                }

                if (move_uploaded_file($_FILES['foto']['tmp_name'], $destino)) {
                    // Remover foto antiga se existir
                    if (!empty($usuario['foto_path']) && file_exists('../' . $usuario['foto_path'])) {
                        unlink('../' . $usuario['foto_path']);
                    }

                    $fotoPath = '/barbearia/assets/img/perfil/' . $novoNome;
                    query("UPDATE usuarios SET foto_path = ? WHERE id = ?", [$fotoPath, $usuario_id]);
                    $usuario['foto_path'] = $fotoPath;
                }
            }
        }

        $_SESSION['usuario_nome'] = $nome;
        header("Location: perfil.php?sucesso=1");
        exit;
    } catch (Exception $e) {
        $erro = "Erro ao atualizar perfil.";
    }
}
?>

<div class="main-content fade-in">
    <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 24px;">
        <h2 class="page-title" style="margin-bottom: 0;">Meu Perfil</h2>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 24px; align-items: start;">
        <!-- Card Foto -->
        <div class="card" style="text-align: center; padding: 30px;">
            <div style="position: relative; width: 150px; height: 150px; margin: 0 auto 20px;">
                <div style="width: 100%; height: 100%; border-radius: 50%; overflow: hidden; border: 4px solid white; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
                    <?php if (!empty($usuario['foto_path'])): ?>
                        <img src="<?= $usuario['foto_path'] ?>" alt="Foto de Perfil" style="width: 100%; height: 100%; object-fit: cover;">
                    <?php else: ?>
                        <div style="width: 100%; height: 100%; background: var(--primary-gradient); display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-user" style="font-size: 60px; color: white;"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <form method="POST" enctype="multipart/form-data" id="form-foto">
                    <label class="btn btn-primary btn-icon-only" style="position: absolute; bottom: 5px; right: 5px; border-radius: 50%; cursor: pointer; width: 42px; height: 42px; box-shadow: 0 4px 10px rgba(0,0,0,0.2);">
                        <i class="fas fa-camera"></i>
                        <input type="file" name="foto" accept="image/*" style="display: none;" onchange="this.form.submit()">
                    </label>
                </form>
            </div>

            <h3 style="font-size: 18px; margin-bottom: 5px;"><?= explode(' ', $usuario['nome'])[0] ?></h3>
            <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 20px;"><?= $usuario['email'] ?></p>

            <?php if (!empty($usuario['foto_path'])): ?>
                <a href="perfil.php?remover_foto=1" class="btn btn-outline btn-sm btn-block" style="color: var(--danger-color); border-color: #fecaca;" onclick="return confirm('Remover foto de perfil?')">
                    <i class="fas fa-trash"></i> Remover Foto
                </a>
            <?php endif; ?>
        </div>

        <!-- Card Dados -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-id-card"></i> Informações Pessoais</h3>
            </div>

            <form method="POST">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label class="form-label">Nome Completo</label>
                        <input type="text" name="nome" class="form-control" value="<?= $usuario['nome'] ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">WhatsApp/Telefone</label>
                        <input type="tel" name="telefone" id="telefone" class="form-control" value="<?= $usuario['telefone'] ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">E-mail</label>
                    <input type="text" class="form-control" value="<?= $usuario['email'] ?>" disabled style="background: var(--bg-color); cursor: not-allowed;">
                    <small style="color: var(--text-muted); font-size: 11px;">O e-mail não pode ser alterado.</small>
                </div>

                <hr style="margin: 25px 0; border: 0; border-top: 1px solid var(--border-color);">

                <div class="card-header" style="padding: 0; margin-bottom: 15px;">
                    <h3 class="card-title"><i class="fas fa-lock"></i> Segurança</h3>
                </div>

                <div class="form-group">
                    <label class="form-label">Nova Senha</label>
                    <input type="password" name="senha_nova" class="form-control" placeholder="Deixe em branco para manter a atual">
                    <small style="color: var(--text-muted); font-size: 11px;">Mínimo de 6 caracteres.</small>
                </div>

                <div style="display: flex; justify-content: flex-end; margin-top: 20px;">
                    <button type="submit" class="btn btn-primary btn-lg" style="padding: 12px 40px;">
                        <i class="fas fa-save"></i> Salvar Alterações
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
@media (max-width: 768px) {
    div[style*="grid-template-columns: 1fr 2fr"] {
        grid-template-columns: 1fr !important;
    }
}
</style>

<script>
// Máscara telefone
document.getElementById('telefone')?.addEventListener('input', function(e) {
    let v = e.target.value.replace(/\D/g, '');
    v = v.replace(/^(\d{2})(\d)/g, '($1) $2');
    v = v.replace(/(\d)(\d{4})$/, '$1-$2');
    e.target.value = v.slice(0, 15);
});
</script>
</div>

<?php require_once '../includes/footer.php'; ?>
