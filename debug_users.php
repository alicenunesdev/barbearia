<?php
require_once 'includes/auth.php';

echo "<h3>Usuários no Banco:</h3>";
try {
    $usuarios = fetchAll("SELECT id, nome, email, tipo, senha FROM usuarios");
    echo "<table border='1'><tr><th>ID</th><th>Nome</th><th>Email</th><th>Tipo</th><th>Senha (Hash/Plain)</th></tr>";
    foreach ($usuarios as $u) {
        echo "<tr>
                <td>{$u['id']}</td>
                <td>{$u['nome']}</td>
                <td>{$u['email']}</td>
                <td>{$u['tipo']}</td>
                <td>" . (strlen($u['senha']) >= 60 ? 'HASHED' : $u['senha']) . "</td>
              </tr>";
    }
    echo "</table>";
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage();
}

echo "<h3>Ambiente:</h3>";
echo "SCRIPT_NAME: " . $_SERVER['SCRIPT_NAME'] . "<br>";
echo "REQUEST_URI: " . $_SERVER['REQUEST_URI'] . "<br>";
echo "PHP_SELF: " . $_SERVER['PHP_SELF'] . "<br>";
