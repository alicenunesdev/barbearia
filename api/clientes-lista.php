<?php
/**
 * API - Listar clientes para filtro em tempo real
 */
require_once '../config/database.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

requireAdmin();

$termo = $_GET['termo'] ?? '';

if (strlen($termo) < 2) {
    echo json_encode([]);
    exit;
}

// Buscar clientes por nome ou CPF
$clientes = fetchAll("
    SELECT id, nome, cpf
    FROM usuarios
    WHERE tipo = 'cliente'
    AND (nome LIKE ? OR cpf LIKE ?)
    ORDER BY nome
    LIMIT 20
", ['%' . $termo . '%', '%' . preg_replace('/[^0-9]/', '', $termo) . '%']);

echo json_encode($clientes);
