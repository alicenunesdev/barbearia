<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="logo">
            <?php if (isset($logoPath)): ?>
                <img src="<?= $logoPath ?>" alt="Logo" style="max-height: 40px; margin-right: 10px;">
            <?php else: ?>
                <i class="fas fa-scissors" style="color: <?= $config['nome_cor'] ?? 'var(--primary-color)' ?>;"></i>
            <?php endif; ?>
            <span style="color: <?= $config['nome_cor'] ?? 'var(--primary-color)' ?>;"><?= $nomeBarbearia ?></span>
        </div>
    </div>

    <div class="user-info">
        <div class="avatar">
            <?php
            // Buscar foto do usuário
            $usuarioFoto = null;
            if (isset($_SESSION['usuario_id'])) {
                try {
                    $user = fetch("SELECT foto_path FROM usuarios WHERE id = ?", [$_SESSION['usuario_id']]);
                    $usuarioFoto = $user['foto_path'] ?? null;
                } catch (PDOException $e) {
                    // Coluna foto_path não existe ainda
                    $usuarioFoto = null;
                }
            }
            ?>
            <?php if ($usuarioFoto): ?>
                <img src="<?= $usuarioFoto ?>" alt="Foto de Perfil" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
            <?php else: ?>
                <i class="fas fa-user"></i>
            <?php endif; ?>
        </div>
        <div class="user-details">
            <span class="user-name"><?= $_SESSION['usuario_nome'] ?? 'Visitante' ?></span>
            <span class="user-type"><?= ucfirst($_SESSION['usuario_tipo'] ?? '') ?></span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <?php if (isAdmin() || isBarbeiro()): ?>
            <?php if (hasPermission('dashboard')): ?>
                <a href="/barbearia/admin/dashboard.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
                    <i class="fas fa-home"></i>
                    <span>Início</span>
                </a>
            <?php endif; ?>
            
            <?php if (hasPermission('agenda')): ?>
                <a href="/barbearia/admin/agenda.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'agenda.php' ? 'active' : '' ?>">
                    <i class="fas fa-calendar-check"></i>
                    <span>Agenda</span>
                </a>
            <?php endif; ?>

            <?php if (hasPermission('barbeiro')): ?>
                <a href="/barbearia/admin/barbeiro.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'barbeiro.php' ? 'active' : '' ?>">
                    <i class="fas fa-cut"></i>
                    <span>Painel do Barbeiro</span>
                </a>
            <?php endif; ?>

            <?php if (hasPermission('clientes')): ?>
                <a href="/barbearia/admin/clientes.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'clientes.php' ? 'active' : '' ?>">
                    <i class="fas fa-users"></i>
                    <span>Clientes</span>
                </a>
            <?php endif; ?>

            <?php if (hasPermission('funcionarios')): ?>
                <a href="/barbearia/admin/funcionarios.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'funcionarios.php' ? 'active' : '' ?>">
                    <i class="fas fa-id-card"></i>
                    <span>Equipe</span>
                </a>
            <?php endif; ?>

            <?php if (hasPermission('faturamento')): ?>
                <a href="/barbearia/admin/faturamento.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'faturamento.php' ? 'active' : '' ?>">
                    <i class="fas fa-wallet"></i>
                    <span>Financeiro</span>
                </a>
            <?php endif; ?>

            <?php if (hasPermission('caixa')): ?>
                <a href="/barbearia/admin/caixa.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'caixa.php' ? 'active' : '' ?>">
                    <i class="fas fa-cash-register"></i>
                    <span>Caixa</span>
                </a>
            <?php endif; ?>

            <?php if (hasPermission('servicos')): ?>
                <a href="/barbearia/admin/servicos.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'servicos.php' ? 'active' : '' ?>">
                    <i class="fas fa-cut"></i>
                    <span>Serviços</span>
                </a>
            <?php endif; ?>

            <?php if (hasPermission('configuracoes')): ?>
                <a href="/barbearia/admin/configuracoes.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'configuracoes.php' ? 'active' : '' ?>">
                    <i class="fas fa-cog"></i>
                    <span>Configurações</span>
                </a>
            <?php endif; ?>

            <a href="/barbearia/admin/perfil.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'perfil.php' ? 'active' : '' ?>">
                <i class="fas fa-user-circle"></i>
                <span>Meu Perfil</span>
            </a>
        <?php else: ?>
            <a href="/barbearia/cliente/dashboard.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
                <i class="fas fa-home"></i>
                <span>Início</span>
            </a>
            <a href="/barbearia/cliente/agenda.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'agenda.php' ? 'active' : '' ?>">
                <i class="fas fa-calendar-plus"></i>
                <span>Agendar</span>
            </a>
            <a href="/barbearia/cliente/meus-agendamentos.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'meus-agendamentos.php' ? 'active' : '' ?>">
                <i class="fas fa-clock-rotate-left"></i>
                <span>Meus Horários</span>
            </a>
            <a href="/barbearia/cliente/perfil.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) == 'perfil.php' ? 'active' : '' ?>">
                <i class="fas fa-user-circle"></i>
                <span>Meu Perfil</span>
            </a>
        <?php endif; ?>

        <a href="/barbearia/logout.php" class="nav-item logout">
            <i class="fas fa-right-from-bracket"></i>
            <span>Sair</span>
        </a>
    </nav>
</aside>

<!-- Bottom Navigation Mobile -->
<nav class="mobile-bottom-nav">
    <?php if (isAdmin() || isBarbeiro()): ?>
        <?php if (hasPermission('dashboard')): ?>
            <a href="/barbearia/admin/dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
                <div class="nav-icon-wrapper"><i class="fas fa-home"></i></div>
                <span>Home</span>
            </a>
        <?php endif; ?>

        <?php if (hasPermission('agenda')): ?>
            <a href="/barbearia/admin/agenda.php" class="<?= basename($_SERVER['PHP_SELF']) == 'agenda.php' ? 'active' : '' ?>">
                <div class="nav-icon-wrapper"><i class="fas fa-calendar"></i></div>
                <span>Agenda</span>
            </a>
        <?php endif; ?>

        <?php if (hasPermission('barbeiro')): ?>
            <a href="/barbearia/admin/barbeiro.php" class="<?= basename($_SERVER['PHP_SELF']) == 'barbeiro.php' ? 'active' : '' ?>">
                <div class="nav-icon-wrapper"><i class="fas fa-cut"></i></div>
                <span>Cortes</span>
            </a>
        <?php endif; ?>

        <?php if (hasPermission('caixa')): ?>
            <a href="/barbearia/admin/caixa.php" class="<?= basename($_SERVER['PHP_SELF']) == 'caixa.php' ? 'active' : '' ?>">
                <div class="nav-icon-wrapper"><i class="fas fa-cash-register"></i></div>
                <span>Caixa</span>
            </a>
        <?php endif; ?>

        <?php if (hasPermission('faturamento')): ?>
            <a href="/barbearia/admin/faturamento.php" class="<?= basename($_SERVER['PHP_SELF']) == 'faturamento.php' ? 'active' : '' ?>">
                <div class="nav-icon-wrapper"><i class="fas fa-wallet"></i></div>
                <span>Financeiro</span>
            </a>
        <?php endif; ?>
    <?php else: ?>
        <a href="/barbearia/cliente/dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
            <div class="nav-icon-wrapper"><i class="fas fa-home"></i></div>
            <span>Home</span>
        </a>
        <a href="/barbearia/cliente/agenda.php" class="<?= basename($_SERVER['PHP_SELF']) == 'agenda.php' ? 'active' : '' ?>">
            <div class="nav-icon-wrapper"><i class="fas fa-calendar-plus"></i></div>
            <span>Agendar</span>
        </a>
        <a href="/barbearia/cliente/meus-agendamentos.php" class="<?= basename($_SERVER['PHP_SELF']) == 'meus-agendamentos.php' ? 'active' : '' ?>">
            <div class="nav-icon-wrapper"><i class="fas fa-clock"></i></div>
            <span>Horários</span>
        </a>
    <?php endif; ?>
</nav>

<!-- Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    sidebar.classList.toggle('open');
    overlay.classList.toggle('active');
}
</script>
