<?php
/**
 * Migração: Adicionar coluna cliente_id na tabela caixa
 */
require_once '../config/database.php';

try {
    // Verificar se a coluna já existe
    $stmt = $pdo->query("SHOW COLUMNS FROM caixa LIKE 'cliente_id'");
    if ($stmt->rowCount() > 0) {
        echo "Coluna cliente_id já existe.<br>";
    } else {
        // Adicionar coluna cliente_id
        query("ALTER TABLE caixa ADD COLUMN cliente_id INT AFTER usuario_id");
        echo "Coluna cliente_id adicionada com sucesso!<br>";
    }

    echo "<br><a href='../admin/caixa.php'>Voltar para Caixa</a>";
} catch (PDOException $e) {
    echo "Erro na migração: " . $e->getMessage();
}
