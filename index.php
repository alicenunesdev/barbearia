<?php
/**
 * Página Inicial / Login
 */
require_once 'includes/auth.php';

if (isLoggedIn()) {
    if (isAdmin() || isBarbeiro()) {
        header('Location: admin/barbeiro.php');
    } else {
        header('Location: cliente/agenda.php');
    }
    exit;
}

$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $senha = $_POST['senha'];

    if (login($email, $senha)) {
        if (isAdmin() || isBarbeiro()) {
            header('Location: admin/barbeiro.php');
        } else {
            header('Location: cliente/agenda.php');
        }
        exit;
    } else {
        $erro = 'Email ou senha inválidos!';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cadastro'])) {
    $nome = trim(filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_SPECIAL_CHARS));
    $email = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL));
    $senha = $_POST['senha'];
    $confirmSenha = $_POST['confirm_senha'];
    $telefone = trim(filter_input(INPUT_POST, 'telefone', FILTER_SANITIZE_SPECIAL_CHARS));
    $cpf = trim(filter_input(INPUT_POST, 'cpf', FILTER_SANITIZE_SPECIAL_CHARS));

    if (!$nome || !$email || !$senha || !$cpf) {
        $erro = 'Preencha todos os campos obrigatórios!';
    } elseif (strlen($senha) < 6) {
        $erro = 'Senha deve ter pelo menos 6 caracteres!';
    } elseif ($senha !== $confirmSenha) {
        $erro = 'As senhas não coincidem!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Email inválido!';
    } else {
        if (registrarCliente($nome, $email, $senha, $telefone, $cpf)) {
            $sucesso = 'Cadastro realizado! Faça login para continuar.';
        } else {
            $erro = 'Este email ou CPF já está cadastrado.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Barbearia - Login</title>
    <link rel="stylesheet" href="/barbearia/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="login-page">
    <div class="login-container fade-in">
        <div class="login-box">
            <div class="login-logo">
                <i class="fas fa-cut"></i>
                <h1>Barbearia</h1>
                <p style="color: var(--text-muted); font-weight: 500;">Estilo & Classe</p>
            </div>

            <?php if ($erro): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= $erro ?></span>
                </div>
            <?php endif; ?>

            <?php if ($sucesso): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <span><?= $sucesso ?></span>
                </div>
            <?php endif; ?>

            <div class="login-tabs">
                <button class="login-tab active" id="tab-login" onclick="switchTab('login')">Entrar</button>
                <button class="login-tab" id="tab-cadastro" onclick="switchTab('cadastro')">Cadastrar</button>
            </div>

            <form id="form-login" class="login-form" method="POST">
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" placeholder="seu@email.com" required>
                </div>
                <div class="form-group" style="margin-bottom: 25px;">
                    <label class="form-label">Senha</label>
                    <input type="password" name="senha" class="form-control" placeholder="Sua senha" required>
                </div>
                <button type="submit" name="login" class="btn btn-primary btn-block" style="padding: 16px;">
                    <i class="fas fa-sign-in-alt"></i> Entrar no Sistema
                </button>
            </form>

            <form id="form-cadastro" class="login-form" method="POST" style="display: none;">
                <div class="form-group">
                    <label class="form-label">Nome Completo</label>
                    <input type="text" name="nome" class="form-control" placeholder="Seu nome completo" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" placeholder="seu@email.com" required>
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">CPF</label>
                        <input type="text" id="cpf" name="cpf" class="form-control" placeholder="000.000.000-00" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Telefone</label>
                        <input type="tel" id="telefone" name="telefone" class="form-control" placeholder="(00) 00000-0000">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Senha</label>
                    <input type="password" name="senha" class="form-control" placeholder="Mínimo 6 caracteres" required minlength="6">
                </div>
                <div class="form-group" style="margin-bottom: 25px;">
                    <label class="form-label">Confirmar Senha</label>
                    <input type="password" name="confirm_senha" class="form-control" placeholder="Repita a senha" required>
                </div>
                <button type="submit" name="cadastro" class="btn btn-primary btn-block" style="padding: 16px;">
                    <i class="fas fa-user-plus"></i> Criar minha conta
                </button>
            </form>
        </div>

        <p style="text-align: center; margin-top: 25px; color: white; opacity: 0.8; font-size: 13px;">
            &copy; <?= date('Y') ?> Barbearia - Todos os direitos reservados.
        </p>
    </div>

    <script>
        function switchTab(tab) {
            document.querySelectorAll('.login-tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.login-form').forEach(f => f.style.display = 'none');

            document.getElementById('tab-' + tab).classList.add('active');
            document.getElementById('form-' + tab).style.display = 'block';
        }

        // Máscaras (sem dependências externas)
        const mask = (el, fn) => {
            el?.addEventListener('input', e => { e.target.value = fn(e.target.value); });
        };

        mask(document.getElementById('telefone'), v => {
            v = v.replace(/\D/g, '');
            v = v.replace(/^(\d{2})(\d)/g, '($1) $2');
            v = v.replace(/(\d)(\d{4})$/, '$1-$2');
            return v.slice(0, 15);
        });

        mask(document.getElementById('cpf'), v => {
            v = v.replace(/\D/g, '');
            v = v.replace(/(\d{3})(\d)/, '$1.$2');
            v = v.replace(/(\d{3})(\d)/, '$1.$2');
            v = v.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
            return v.slice(0, 14);
        });
    </script>
</body>
</html>
