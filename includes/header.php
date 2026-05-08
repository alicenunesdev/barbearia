<?php
require_once __DIR__ . '/auth.php';

// Buscar configurações
$config = [];
$configs = fetchAll("SELECT * FROM configuracoes");
foreach ($configs as $c) {
    $config[$c['chave']] = $c['valor'];
}
$nomeBarbearia = $config['nome_barbearia'] ?? 'Barbearia';
$logoPath = $config['logo_path'] ?? null;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= isset($pageTitle) ? $pageTitle . ' - ' : '' ?><?= $nomeBarbearia ?></title>
    <link rel="stylesheet" href="/barbearia/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <meta name="csrf-token" content="<?= getCSRFToken() ?>">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <div class="app-container">
        <!-- Header Mobile -->
        <header class="mobile-header">
            <button class="menu-toggle" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <?php if ($logoPath): ?>
                <img src="<?= $logoPath ?>" alt="<?= $nomeBarbearia ?>" style="height: 32px; border-radius: 6px;">
            <?php else: ?>
                <h1 class="app-title" style="color: white;"><?= $nomeBarbearia ?></h1>
            <?php endif; ?>
            <a href="/barbearia/logout.php" class="btn-icon" title="Sair">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </header>
