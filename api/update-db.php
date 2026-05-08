<?php
require_once '../config/database.php';

try {
    // Adicionar coluna se não existir
    $check = fetch("SHOW COLUMNS FROM agendamentos LIKE 'nome_para_quem'");
    if (!$check) {
        query("ALTER TABLE agendamentos ADD COLUMN nome_para_quem VARCHAR(100) DEFAULT NULL AFTER usuario_id");
        echo "Coluna 'nome_para_quem' adicionada com sucesso.<br>";
    } else {
        echo "Coluna 'nome_para_quem' já existe.<br>";
    }

    // Criar diretório de uploads para a logo se não existir
    $uploadDir = '../assets/img';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
        echo "Diretório de uploads criado.<br>";
    }

} catch (Exception $e) {
    echo "Erro: " . $e->getMessage();
}
