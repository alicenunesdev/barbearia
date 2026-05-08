<?php
/**
 * API - Cadastrar Cliente pelo Admin
 */
require_once '../includes/auth.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = $_POST['nome'] ?? '';
    $cpf = $_POST['cpf'] ?? '';
    $email = $_POST['email'] ?? '';
    $telefone = $_POST['telefone'] ?? '';
    $senha = $_POST['senha'] ?? '';

    if (empty($nome) || empty($cpf) || empty($telefone) || empty($senha)) {
        $_SESSION['erro'] = "Preencha todos os campos obrigatórios.";
        header("Location: ../admin/clientes.php");
        exit;
    }

    // Se e-mail estiver vazio, criar um e-mail fictício baseado no CPF ou telefone
    if (empty($email)) {
        $email = preg_replace('/[^0-9]/', '', $cpf) . "@barbearia.com";
    }

    // Verificar se e-mail, telefone ou CPF já existem
    $existe = fetch("SELECT id FROM usuarios WHERE email = ? OR telefone = ? OR cpf = ?", [$email, $telefone, $cpf]);
    if ($existe) {
        $_SESSION['erro'] = "E-mail, Telefone ou CPF já cadastrados.";
        header("Location: ../admin/clientes.php");
        exit;
    }

    $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

    $sql = "INSERT INTO usuarios (nome, email, telefone, senha, tipo, cpf) VALUES (?, ?, ?, ?, 'cliente', ?)";
    $sucesso = query($sql, [$nome, $email, $telefone, $senhaHash, $cpf]);

    if ($sucesso) {
        $_SESSION['sucesso'] = "Cliente cadastrado com sucesso!";
    } else {
        $_SESSION['erro'] = "Erro ao cadastrar cliente.";
    }

    header("Location: ../admin/clientes.php");
    exit;
}
