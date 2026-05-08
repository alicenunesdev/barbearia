<?php
require_once '../config/database.php';

try {
    $usuarios = [
        ['Administrador Supremo', 'admin@barbearia.com', 'admin123', '(11) 98888-8888', 'admin'],
        ['Felipe Barbeiro', 'felipe@barbearia.com', 'felipe123', '(11) 97777-7777', 'admin'],
        ['Carlos Cliente', 'carlos@email.com', 'cliente123', '(11) 96666-6666', 'cliente'],
        ['Ana Souza', 'ana@email.com', 'ana123', '(11) 95555-5555', 'cliente']
    ];

    foreach ($usuarios as $u) {
        $check = fetch("SELECT id FROM usuarios WHERE email = ?", [$u[1]]);
        if (!$check) {
            $senha = password_hash($u[2], PASSWORD_DEFAULT);
            query("INSERT INTO usuarios (nome, email, senha, telefone, tipo) VALUES (?, ?, ?, ?, ?)", 
                  [$u[0], $u[1], $senha, $u[3], $u[4]]);
            echo "Usuário {$u[0]} criado!<br>";
        } else {
            echo "Usuário {$u[1]} já existe.<br>";
        }
    }
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage();
}
