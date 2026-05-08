<?php
/**
 * Webhook para Bot do WhatsApp
 * Este arquivo processa as mensagens e gerencia o fluxo de agendamento
 */
require_once __DIR__ . '/../config/database.php';

// A Z-API envia os dados em um formato específico. Vamos capturar o número e o texto corretamente.
$input = json_decode(file_get_contents('php://input'), true);

// Ajuste para o padrão da Z-API (ou similar)
$telefone = $input['phone'] ?? $input['from'] ?? ''; 
$mensagem = trim($input['text'] ?? $input['message'] ?? $input['body'] ?? '');

if (empty($telefone)) {
    echo json_encode(['erro' => 'Dados inválidos']);
    exit;
}

// Buscar configurações
$configs = fetchAll("SELECT * FROM configuracoes");
$config = [];
foreach ($configs as $c) {
    $config[$c['chave']] = $c['valor'];
}
$nomeBarbearia = $config['nome_barbearia'] ?? 'Barbearia';

// Buscar ou criar sessão do bot
$sessao = fetch("SELECT * FROM bot_sessions WHERE telefone = ?", [$telefone]);

if (!$sessao) {
    query("INSERT INTO bot_sessions (telefone, passo) VALUES (?, 1)", [$telefone]);
    $sessao = ['telefone' => $telefone, 'passo' => 1];
}

$resposta = "";

switch ($sessao['passo']) {
    case 1: // Saudação e pedir nome
        $resposta = "Olá! Bem-vindo à *$nomeBarbearia* ✂️. \n\nPara começarmos seu agendamento, por favor, digite seu *nome completo*:";
        query("UPDATE bot_sessions SET passo = 2 WHERE telefone = ?", [$telefone]);
        break;

    case 2: // Receber nome e mostrar dias disponíveis
        $nomeCliente = $mensagem;
        query("UPDATE bot_sessions SET nome_cliente = ?, passo = 3 WHERE telefone = ?", [$nomeCliente, $telefone]);
        
        $resposta = "Prazer, $nomeCliente! Qual dia você gostaria de vir? \n\nEstes são os nossos dias disponíveis nesta semana:\n";
        
        // Gerar próximos 7 dias respeitando dias_funcionamento
        $diasAtivos = explode(',', $config['dias_funcionamento'] ?? '1,2,3,4,5,6');
        $diasTexto = "";
        $opcoes = [];
        
        for ($i = 0; $i < 7; $i++) {
            $data = date('Y-m-d', strtotime("+$i days"));
            $diaW = date('w', strtotime($data));
            
            if (in_array($diaW, $diasAtivos)) {
                $idx = count($opcoes) + 1;
                $diaFormatado = date('d/m', strtotime($data));
                $nomeDia = getNomeDia($diaW);
                $diasTexto .= "*$idx.* $nomeDia ($diaFormatado)\n";
                $opcoes[$idx] = $data;
            }
        }
        
        // Salvar opções temporariamente em um campo de cache ou usar a própria mensagem
        // Para simplicidade, vamos assumir que o bot gateway gerencia os botões ou números
        $resposta .= $diasTexto . "\n_Digite o número da opção desejada:_";
        break;

    case 3: // Receber dia e mostrar horários
        $opcao = (int)$mensagem;
        
        // Recalcular as opções para validar a escolha
        $diasAtivos = explode(',', $config['dias_funcionamento'] ?? '1,2,3,4,5,6');
        $opcoes = [];
        for ($i = 0; $i < 7; $i++) {
            $data = date('Y-m-d', strtotime("+$i days"));
            if (in_array(date('w', strtotime($data)), $diasAtivos)) {
                $opcoes[count($opcoes) + 1] = $data;
            }
        }

        if (isset($opcoes[$opcao])) {
            $dataSelecionada = $opcoes[$opcao];
            query("UPDATE bot_sessions SET data_selecionada = ?, passo = 4 WHERE telefone = ?", [$dataSelecionada, $telefone]);
            
            $resposta = "Ótima escolha! Agora, selecione um horário para o dia " . date('d/m', strtotime($dataSelecionada)) . ":\n\n";
            
            // Buscar horários disponíveis (Lógica similar ao api/horarios.php)
            $horariosDisp = getHorariosDisponiveis($dataSelecionada, $config);
            $count = 1;
            foreach ($horariosDisp as $h) {
                if ($h['disponivel']) {
                    $resposta .= "*$count.* " . $h['horario'] . "\n";
                    $count++;
                }
            }
            
            if ($count === 1) {
                $resposta = "Desculpe, não há mais horários disponíveis para este dia. Escolha outro dia ou tente amanhã.";
                query("UPDATE bot_sessions SET passo = 2 WHERE telefone = ?", [$telefone]);
            } else {
                $resposta .= "\n_Digite o número do horário desejado:_";
            }
        } else {
            $resposta = "Opção inválida. Por favor, digite o número de um dos dias acima.";
        }
        break;

    case 4: // Receber horário e confirmar
        $opcaoHora = (int)$mensagem;
        $dataSel = $sessao['data_selecionada'];
        $horariosDisp = getHorariosDisponiveis($dataSel, $config);
        
        $disponiveis = array_values(array_filter($horariosDisp, fn($h) => $h['disponivel']));
        
        if (isset($disponiveis[$opcaoHora - 1])) {
            $horaFinal = $disponiveis[$opcaoHora - 1]['horario'];
            $dataHoraFinal = $dataSel . ' ' . $horaFinal . ':00';
            
            // Finalizar Agendamento
            $servico = fetch("SELECT id FROM servicos LIMIT 1"); // Pega o primeiro serviço por padrão no bot
            
            // Criar usuário se não existir ou buscar pelo telefone
            $usuario = fetch("SELECT id FROM usuarios WHERE telefone = ? OR email = ?", [$telefone, $telefone . "@bot.com"]);
            if (!$usuario) {
                query("INSERT INTO usuarios (nome, email, telefone, tipo, senha) VALUES (?, ?, ?, 'cliente', ?)", 
                    [$sessao['nome_cliente'], $telefone . "@bot.com", $telefone, password_hash(rand(100000, 999999), PASSWORD_DEFAULT)]);
                $usuarioId = fetch("SELECT LAST_INSERT_ID() as id")['id'];
            } else {
                $usuarioId = $usuario['id'];
            }

            // Inserir agendamento
            query("INSERT INTO agendamentos (usuario_id, servico_id, data_hora, status, observacoes) VALUES (?, ?, ?, 'pendente', 'Marcado via Bot WhatsApp')", 
                [$usuarioId, $servico['id'], $dataHoraFinal]);
            
            $resposta = "✅ *AGENDAMENTO REALIZADO COM SUCESSO!* \n\n" .
                        "*Cliente:* " . $sessao['nome_cliente'] . "\n" .
                        "*Data:* " . date('d/m/Y', strtotime($dataSel)) . "\n" .
                        "*Horário:* " . $horaFinal . "\n\n" .
                        "Aguardamos você! Se precisar cancelar, nos avise.";
            
            // Limpar sessão
            query("DELETE FROM bot_sessions WHERE telefone = ?", [$telefone]);
        } else {
            $resposta = "Horário inválido. Escolha um número da lista.";
        }
        break;
}

echo json_encode(['reply' => $resposta]);

// Funções Auxiliares
function getNomeDia($diaW) {
    $dias = [0 => 'Domingo', 1 => 'Segunda', 2 => 'Terça', 3 => 'Quarta', 4 => 'Quinta', 5 => 'Sexta', 6 => 'Sábado'];
    return $dias[$diaW];
}

function getHorariosDisponiveis($data, $config) {
    $horaInicio = intval(explode(':', $config['horario_inicio'] ?? '09:00')[0]);
    $horaFim = intval(explode(':', $config['horario_fim'] ?? '20:00')[0]);
    $intervalo = intval($config['intervalo_minutos'] ?? 30);

    $ocupados = fetchAll("SELECT data_hora FROM agendamentos WHERE DATE(data_hora) = ? AND status != 'cancelado'", [$data]);
    $horariosOcupados = array_map(fn($o) => date('H:i', strtotime($o['data_hora'])), $ocupados);

    $horarios = [];
    for ($h = $horaInicio; $h <= $horaFim; $h++) {
        for ($m = 0; $m < 60; $m += $intervalo) {
            $hora = sprintf('%02d:%02d', $h, $m);
            if ($h == $horaFim && $m > 0) break;
            
            // Se for hoje, não mostrar horários que já passaram
            if ($data == date('Y-m-d') && $hora <= date('H:i')) continue;

            $horarios[] = [
                'horario' => $hora,
                'disponivel' => !in_array($hora, $horariosOcupados)
            ];
        }
    }
    return $horarios;
}
