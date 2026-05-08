<?php
/**
 * API - Criar agendamento (Admin)
 */
require_once '../config/database.php';
require_once '../includes/auth.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin/agenda.php');
    exit;
}

$usuario_id = intval($_POST['usuario_id'] ?? 0);
$servico_id = intval($_POST['servico_id'] ?? 0);
$data = $_POST['data'] ?? '';
$hora = $_POST['hora'] ?? '';

if (!$usuario_id || !$servico_id || !$data || !$hora) {
    $_SESSION['erro'] = 'Preencha todos os campos';
    header('Location: ../admin/agenda.php');
    exit;
}

$data_hora = $data . ' ' . $hora . ':00';

// Verificar se horário já está ocupado (qualquer status exceto cancelado)
$verificacao = fetch("
    SELECT COUNT(*) as total FROM agendamentos
    WHERE DATE(data_hora) = ? AND TIME(data_hora) = ?
    AND status NOT IN ('cancelado', 'faltou', 'desmarcou')
", [$data, $hora]);

if ($verificacao['total'] > 0) {
    $_SESSION['erro'] = 'Horário já está ocupado';
    header('Location: ../admin/agenda.php?data=' . $data);
    exit;
}

// Criar agendamento
try {
    query("INSERT INTO agendamentos (usuario_id, servico_id, data_hora, status) VALUES (?, ?, ?, 'confirmado')",
          [$usuario_id, $servico_id, $data_hora]);

    $_SESSION['sucesso'] = 'Agendamento realizado com sucesso!';
} catch (PDOException $e) {
    $_SESSION['erro'] = 'Erro ao criar agendamento';
}

header('Location: ../admin/agenda.php?data=' . $data);
exit;
