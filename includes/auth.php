<?php
/**
 * Sistema de Autenticação
 */

require_once __DIR__ . '/../config/database.php';
session_start();

/**
 * Verifica se o usuário está logado
 */
function isLoggedIn() {
    return isset($_SESSION['usuario_id']);
}

/**
 * Verifica se é administrador
 */
function isAdmin() {
    return isset($_SESSION['usuario_tipo']) && $_SESSION['usuario_tipo'] === 'admin';
}

/**
 * Verifica se é barbeiro
 */
function isBarbeiro() {
    return isset($_SESSION['usuario_tipo']) && $_SESSION['usuario_tipo'] === 'barbeiro';
}

/**
 * Verifica se é administrador supremo
 */
function isSuperAdmin() {
    return isset($_SESSION['usuario_email']) && $_SESSION['usuario_email'] === 'admin@barbearia.com';
}

/**
 * Verifica se o usuário tem uma permissão específica
 */
function hasPermission($permissao) {
    if (!isLoggedIn()) return false;
    
    // Admin supremo sempre tem todas as permissões
    if (isSuperAdmin()) return true;
    
    // Se for cliente, não tem permissões administrativas (geralmente nem chama essa função para clientes)
    if ($_SESSION['usuario_tipo'] === 'cliente') return false;

    // Buscar permissões na sessão se já carregadas, senão buscar no banco
    if (!isset($_SESSION['usuario_permissoes'])) {
        $user = fetch("SELECT permissoes FROM usuarios WHERE id = ?", [$_SESSION['usuario_id']]);
        $_SESSION['usuario_permissoes'] = $user['permissoes'] ?? '';
    }

    $permissoes = explode(',', $_SESSION['usuario_permissoes']);
    return in_array($permissao, $permissoes);
}

/**
 * Redireciona para login se não estiver logado
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /barbearia/index.php');
        exit;
    }
}

/**
 * Redireciona se não for admin ou barbeiro
 */
function requireAdmin() {
    requireLogin();
    if (!isAdmin() && !isBarbeiro()) {
        header('Location: /barbearia/cliente/agenda.php');
        exit;
    }
}

/**
 * Redireciona se não for super admin
 */
function requireSuperAdmin() {
    requireLogin();
    if (!isSuperAdmin()) {
        header('Location: /barbearia/admin/dashboard.php');
        exit;
    }
}

/**
 * Faz login do usuário
 */
function login($email, $senha) {
    $sql = "SELECT * FROM usuarios WHERE email = ? AND (ativo = 1 OR ativo IS NULL)";
    $usuario = fetch($sql, [$email]);

    if (!$usuario) {
        return false;
    }

    // Verifica se é hash válido ou senha em texto puro
    $senhaValida = false;

    if (strlen($usuario['senha']) >= 60) {
        // É um hash
        $senhaValida = password_verify($senha, $usuario['senha']);
    } else {
        // Senha em texto puro (fallback para debug)
        $senhaValida = ($senha === $usuario['senha']);
    }

    if ($senhaValida) {
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['usuario_nome'] = $usuario['nome'];
        $_SESSION['usuario_email'] = $usuario['email'];
        $_SESSION['usuario_tipo'] = $usuario['tipo'];
        $_SESSION['usuario_permissoes'] = $usuario['permissoes'] ?? '';
        return true;
    }

    return false;
}

/**
 * Faz logout do usuário
 */
function logout() {
    session_destroy();
    header('Location: /barbearia/index.php');
    exit;
}

/**
 * Gera ou recupera um token CSRF
 */
function getCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Valida o token CSRF
 */
function validateCSRF($token) {
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Valida o token CSRF enviado via Header (AJAX)
 */
function validateCSRFHeader() {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return validateCSRF($token);
}

/**
 * Registra um novo cliente
 */
function registrarCliente($nome, $email, $senha, $telefone = '', $cpf = '') {
    $sql = "INSERT INTO usuarios (nome, email, senha, telefone, tipo, cpf) VALUES (?, ?, ?, ?, 'cliente', ?)";
    try {
        query($sql, [$nome, $email, password_hash($senha, PASSWORD_DEFAULT), $telefone, $cpf]);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}
