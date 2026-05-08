<?php
/**
 * Script para adicionar coluna foto_path na tabela usuarios
 * Acesse este arquivo uma vez pelo navegador para aplicar a migração
 */

require_once __DIR__ . '/../config/database.php';

try {
    // Verificar se a coluna já existe
    $stmt = $pdo->query("SHOW COLUMNS FROM usuarios LIKE 'foto_path'");
    if ($stmt->fetch()) {
        echo "A coluna 'foto_path' já existe na tabela usuarios.<br>";
    } else {
        // Adicionar a coluna
        $pdo->exec("ALTER TABLE usuarios ADD COLUMN foto_path VARCHAR(255) DEFAULT NULL");
        echo "Coluna 'foto_path' adicionada com sucesso à tabela usuarios!<br>";
    }

    echo "<a href='/barbearia/admin/dashboard.php'>Voltar ao Dashboard</a>";
} catch (PDOException $e) {
    echo "Erro: " . $e->getMessage();
}
