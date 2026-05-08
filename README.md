# Sistema de Barbearia

Sistema web em PHP para gerenciamento de barbearia com agendamento online.

## Funcionalidades

### Cliente
- Cadastro e login
- Agendamento de horários pelo celular (layout responsivo)
- Visualização de serviços e preços
- Acompanhamento de agendamentos
- Cancelamento de agendamentos

### Administrador
- Dashboard com estatísticas
- Gestão completa da agenda
- CRUD de serviços
- Lista de clientes
- Página de faturamento com relatórios
- Controle de status dos agendamentos

### Administrador Supremo
- Todas as funcionalidades de administrador
- Acesso às configurações do sistema
- Usuário padrão: `admin@barbearia.com` / `admin123`

## Requisitos

- PHP 7.4 ou superior
- MySQL 5.7 ou superior / MariaDB
- Apache com mod_rewrite (WAMP, XAMPP, LAMP)

## Instalação

### 1. Banco de Dados

1. Acesse o phpMyAdmin (geralmente `http://localhost/phpmyadmin`)
2. Vá até a aba "SQL"
3. Copie e cole o conteúdo do arquivo `database/schema.sql`
4. Execute o script

O script irá:
- Criar o banco de dados `barbearia`
- Criar todas as tabelas necessárias
- Inserir o administrador supremo
- Inserir serviços padrão

### 2. Configuração

O arquivo `config/database.php` já vem configurado para:
- Host: `localhost`
- Usuário: `root`
- Senha: `` (vazio)
- Banco: `barbearia`

Se necessário, edite as constantes no início do arquivo.

### 3. Acesso

Após instalar, acesse: `http://localhost/barbearia`

**Login Administrador:**
- Email: `admin@barbearia.com`
- Senha: `admin123`

## Estrutura de Arquivos

```
barbearia/
├── admin/              # Área administrativa
│   ├── agenda.php      # Gestão da agenda
│   ├── clientes.php    # Lista de clientes
│   ├── configuracoes.php # Configurações (super admin)
│   ├── dashboard.php   # Painel principal
│   ├── faturamento.php # Relatórios financeiros
│   └── servicos.php    # CRUD de serviços
├── api/                # APIs do sistema
│   ├── agendar.php     # Criar agendamento
│   ├── admin-agendar.php # Agendamento (admin)
│   ├── cancelar.php    # Cancelar agendamento
│   ├── horarios.php    # Horários disponíveis
│   └── mudar-status.php # Mudar status
├── assets/
│   ├── css/style.css   # Estilos
│   └── js/app.js       # JavaScript
├── cliente/            # Área do cliente
│   ├── agenda.php      # Agendar horário
│   └── meus-agendamentos.php # Meus agendamentos
├── config/
│   └── database.php    # Configuração do banco
├── database/
│   └── schema.sql      # Script SQL
├── includes/
│   ├── auth.php        # Autenticação
│   ├── footer.php      # Rodapé
│   ├── header.php      # Cabeçalho
│   └── sidebar.php     # Menu lateral
├── index.php           # Login/Cadastro
└── logout.php          # Logout
```

## Personalização

### Cores do Tema

Edite as variáveis CSS em `assets/css/style.css`:

```css
:root {
    --primary-color: #d4af37;     /* Cor principal (dourado) */
    --secondary-color: #1a1a2e;   /* Cor secundária (azul escuro) */
    --dark-bg: #0f0f1a;           /* Fundo escuro */
    --card-bg: #16213e;           /* Fundo dos cards */
}
```

### Horário de Funcionamento

Acesse como super admin em `Admin > Configurações` para alterar:
- Horário de início
- Horário de fim
- Intervalo entre agendamentos

## Segurança

- Senhas criptografadas com `password_hash()`
- Sessões PHP para autenticação
- Proteção contra SQL injection com PDO prepared statements
- Validação de permissões por página

## Suporte

Para alterar a senha do administrador, acesse o phpMyAdmin e execute:

```sql
UPDATE usuarios SET senha = '$2y$10$nova_hash_gerada' WHERE email = 'admin@barbearia.com';
```

Ou crie um novo usuário admin pelo código.
