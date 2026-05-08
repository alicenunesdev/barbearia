<?php
/**
 * Migração: Adicionar coluna CPF na tabela usuarios
 */
require_once '../config/database.php';

try {
    // Verificar se a coluna já existe
    $stmt = $pdo->query("SHOW COLUMNS FROM usuarios LIKE 'cpf'");
    if ($stmt->rowCount() > 0) {
        echo "Coluna CPF já existe.<br>";
    } else {
        // Adicionar coluna CPF
        query("ALTER TABLE usuarios ADD COLUMN cpf VARCHAR(14) AFTER telefone");
        echo "Coluna CPF adicionada com sucesso!<br>";
    }

    echo "<a href='../admin/clientes.php'>Voltar para Clientes</a>";
} catch (PDOException $e) {
    echo "Erro na migração: " . $e->getMessage();
}
