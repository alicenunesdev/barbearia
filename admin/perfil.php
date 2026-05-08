<?php
/**
 * Perfil do Usuário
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
    <h2 class="page-title">Meu Perfil</h2>

    <?php if (isset($_GET['sucesso'])): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> Perfil atualizado com sucesso!
    </div>
    <?php endif; ?>

    <div class="card" style="max-width: 600px;">
        <div style="text-align: center; margin-bottom: 25px;">
            <div style="width: 120px; height: 120px; margin: 0 auto 15px; border-radius: 50%; overflow: hidden; border: 3px solid var(--primary-color);">
                <?php if (!empty($usuario['foto_path'])): ?>
                    <img src="<?= $usuario['foto_path'] ?>" alt="Foto de Perfil" style="width: 100%; height: 100%; object-fit: cover;">
                <?php else: ?>
                    <div style="width: 100%; height: 100%; background: var(--primary-color); display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-user" style="font-size: 50px; color: white;"></i>
                    </div>
                <?php endif; ?>
            </div>
            <form method="POST" enctype="multipart/form-data" style="display: inline-block;">
                <label class="btn btn-outline btn-sm" style="cursor: pointer; border: 1px solid var(--primary-color); color: var(--primary-color);">
                    <i class="fas fa-camera"></i> Alterar Foto
                    <input type="file" name="foto" accept="image/*" style="display: none;" onchange="this.form.submit()">
                </label>
            </form>
            <?php if (!empty($usuario['foto_path'])): ?>
            <div style="margin-top: 10px;">
                <a href="perfil.php?remover_foto=1" class="btn btn-danger btn-sm" onclick="return confirm('Remover foto de perfil?')">
                    <i class="fas fa-trash"></i> Remover
                </a>
            </div>
            <?php endif; ?>
        </div>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label class="form-label">E-mail (Não pode ser alterado)</label>
                <input type="text" class="form-control" value="<?= $usuario['email'] ?>" disabled>
            </div>
            <div class="form-group">
                <label class="form-label">Nome Completo</label>
                <input type="text" name="nome" class="form-control" value="<?= $usuario['nome'] ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Telefone/WhatsApp</label>
                <input type="text" name="telefone" class="form-control" value="<?= $usuario['telefone'] ?>">
            </div>
            <hr style="margin: 25px 0; border: 0; border-top: 1px solid var(--border-color);">
            <div class="form-group">
                <label class="form-label">Nova Senha (deixe em branco para não alterar)</label>
                <input type="password" name="senha_nova" class="form-control" placeholder="Mínimo 6 caracteres">
            </div>
            <button type="submit" class="btn btn-primary btn-block">
                <i class="fas fa-save"></i> Salvar Alterações
            </button>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
