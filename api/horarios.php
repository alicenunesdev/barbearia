<?php
/**
 * API - Buscar horários disponíveis
 */
require_once '../config/database.php';

header('Content-Type: application/json');

$data = $_GET['data'] ?? date('Y-m-d');
$diaSemana = date('w', strtotime($data));

// Buscar configurações
$configs = fetchAll("SELECT * FROM configuracoes");
$config = [];
foreach ($configs as $c) {
    $config[$c['chave']] = $c['valor'];
}

// Verificar se a barbearia abre neste dia da semana
$diasFuncionamento = explode(',', $config['dias_funcionamento'] ?? '1,2,3,4,5,6');
if (!in_array($diaSemana, $diasFuncionamento)) {
    echo json_encode(['fechado' => true, 'mensagem' => 'A barbearia não abre neste dia.']);
    exit;
}

$horaInicio = intval(explode(':', $config['horario_inicio'] ?? '09:00')[0]);
$horaFim = intval(explode(':', $config['horario_fim'] ?? '20:00')[0]);
$intervalo = intval($config['intervalo_minutos'] ?? 30);

// Buscar horários ocupados
$ocupados = fetchAll("
    SELECT data_hora FROM agendamentos
    WHERE DATE(data_hora) = ? AND status != 'cancelado'
", [$data]);

$horariosOcupados = [];
foreach ($ocupados as $o) {
    $horariosOcupados[] = date('H:i', strtotime($o['data_hora']));
}

// Gerar todos os horários
$horarios = [];
for ($h = $horaInicio; $h <= $horaFim; $h++) {
    for ($m = 0; $m < 60; $m += $intervalo) {
        $hora = sprintf('%02d:%02d', $h, $m);

        // Não adicionar horários após o expediente
        if ($h == $horaFim && $m > 0) break;

        $horarios[] = [
            'horario' => $hora,
            'disponivel' => !in_array($hora, $horariosOcupados)
        ];
    }
}

echo json_encode($horarios);
