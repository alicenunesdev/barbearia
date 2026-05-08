<?php
/**
 * Script para criar/resetar o administrador
 * Execute uma vez pelo navegador: http://localhost/barbearia/setup-admin.php
 */

require_once 'config/database.php';

// Senha do administrador
$email = 'admin@barbearia.com';
$senha = 'admin123';

// Gerar hash da senha
$hash = password_hash($senha, PASSWORD_DEFAULT);

echo "<h1>Configuração do Administrador</h1>";
echo "<p>Senha: $senha</p>";
echo "<p>Hash gerado: $hash</p>";

// Verificar se existe
$existe = fetch("SELECT id FROM usuarios WHERE email = ?", [$email]);

if ($existe) {
    // Atualizar senha
    query("UPDATE usuarios SET senha = ?, ativo = 1 WHERE email = ?", [$hash, $email]);
    echo "<p style='color: green;'>Senha atualizada com sucesso!</p>";
} else {
    // Criar novo
    query("INSERT INTO usuarios (nome, email, senha, tipo, ativo) VALUES (?, ?, ?, 'admin', 1)",
          ['Administrador', $email, $hash]);
    echo "<p style='color: green;'>Administrador criado com sucesso!</p>";
}

echo "<hr>";
echo "<h3>Teste de Login</h3>";

// Testar o login
$usuario = fetch("SELECT * FROM usuarios WHERE email = ?", [$email]);
if ($usuario) {
    echo "<p>Usuário encontrado: " . $usuario['nome'] . "</p>";
    echo "<p>Email: " . $usuario['email'] . "</p>";
    echo "<p>Hash no banco: " . $usuario['senha'] . "</p>";

    if (password_verify($senha, $usuario['senha'])) {
        echo "<p style='color: green; font-weight: bold;'>✓ Password_verify SUCESSO!</p>";
    } else {
        echo "<p style='color: red; font-weight: bold;'>✗ Password_verify FALHOU!</p>";
        echo "<p>Vamos tentar com hash simples...</p>";

        // Tentar com senha em texto puro (fallback)
        if ($senha === $usuario['senha']) {
            echo "<p style='color: orange;'>Senha está em texto puro no banco</p>";
        }
    }
} else {
    echo "<p style='color: red;'>Usuário não encontrado!</p>";
}

echo "<hr>";
echo "<a href='index.php'>Ir para Login</a>";
?>
