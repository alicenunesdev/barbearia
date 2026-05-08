<?php
/**
 * API - Cadastrar/Editar Funcionário com Permissões
 */
require_once '../includes/auth.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    $nome = $_POST['nome'] ?? '';
    $tipo = $_POST['tipo'] ?? 'barbeiro';
    $email = $_POST['email'] ?? '';
    $telefone = $_POST['telefone'] ?? '';
    $senha = $_POST['senha'] ?? '';
    $permissoesArr = $_POST['permissoes'] ?? [];
    
    // Incluir sempre 'perfil' por padrão
    if (!in_array('perfil', $permissoesArr)) {
        $permissoesArr[] = 'perfil';
    }
    $permissoes = implode(',', $permissoesArr);

    if (empty($nome) || empty($email)) {
        $_SESSION['erro'] = "Nome e E-mail são obrigatórios.";
        header("Location: ../admin/funcionarios.php");
        exit;
    }

    if (empty($id)) {
        // CADASTRO NOVO
        if (empty($senha)) {
            $_SESSION['erro'] = "A senha é obrigatória para novos cadastros.";
            header("Location: ../admin/funcionarios.php");
            exit;
        }

        // Verificar se e-mail já existe
        $existe = fetch("SELECT id FROM usuarios WHERE email = ?", [$email]);
        if ($existe) {
            $_SESSION['erro'] = "Este e-mail já está em uso por outro usuário.";
            header("Location: ../admin/funcionarios.php");
            exit;
        }

        $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
        $sql = "INSERT INTO usuarios (nome, email, telefone, senha, tipo, permissoes) VALUES (?, ?, ?, ?, ?, ?)";
        $sucesso = query($sql, [$nome, $email, $telefone, $senhaHash, $tipo, $permissoes]);

        if ($sucesso) {
            $_SESSION['sucesso'] = "Funcionário cadastrado com sucesso!";
        } else {
            $_SESSION['erro'] = "Erro ao cadastrar funcionário.";
        }
    } else {
        // EDIÇÃO
        // Verificar se e-mail já existe em outro usuário
        $existe = fetch("SELECT id FROM usuarios WHERE email = ? AND id != ?", [$email, $id]);
        if ($existe) {
            $_SESSION['erro'] = "Este e-mail já está em uso por outro usuário.";
            header("Location: ../admin/funcionarios.php");
            exit;
        }

        if (!empty($senha)) {
            $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
            $sql = "UPDATE usuarios SET nome = ?, email = ?, telefone = ?, senha = ?, tipo = ?, permissoes = ? WHERE id = ?";
            $sucesso = query($sql, [$nome, $email, $telefone, $senhaHash, $tipo, $permissoes, $id]);
        } else {
            $sql = "UPDATE usuarios SET nome = ?, email = ?, telefone = ?, tipo = ?, permissoes = ? WHERE id = ?";
            $sucesso = query($sql, [$nome, $email, $telefone, $tipo, $permissoes, $id]);
        }

        if ($sucesso) {
            // Se o usuário editado for o próprio logado, atualizar permissões na sessão
            if ($id == $_SESSION['usuario_id']) {
                $_SESSION['usuario_permissoes'] = $permissoes;
            }
            $_SESSION['sucesso'] = "Funcionário atualizado com sucesso!";
        } else {
            $_SESSION['erro'] = "Erro ao atualizar funcionário.";
        }
    }

    header("Location: ../admin/funcionarios.php");
    exit;
}
