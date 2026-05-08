<?php
require_once '../config/database.php';

try {
    // Adicionar coluna cpf na tabela usuarios se não existir
    $check = fetch("SHOW COLUMNS FROM usuarios LIKE 'cpf'");
    if (!$check) {
        query("ALTER TABLE usuarios ADD COLUMN cpf VARCHAR(14) UNIQUE NULL AFTER email");
        echo "Coluna 'cpf' adicionada com sucesso.<br>";
    } else {
        echo "Coluna 'cpf' já existe.<br>";
    }
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage();
}
