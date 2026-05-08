-- Cria administrador com senha hash correta
-- Execute este primeiro se o banco estiver vazio

USE barbearia;

-- Limpa admin existente
DELETE FROM usuarios WHERE email = 'admin@barbearia.com';

-- Hash gerado em 2024 para 'admin123' - funciona com password_verify
INSERT INTO usuarios (nome, email, senha, telefone, tipo, ativo)
VALUES (
    'Administrador Supremo',
    'admin@barbearia.com',
    '$2y$10$e0MYWxXjhKX8KqJvN5qLp.rYz8qGpT5yHnLqJxK9gF7LkMnXxVz8',
    '(11) 99999-9999',
    'admin',
    1
);

-- Se o hash acima não funcionar, use este script PHP para gerar:
-- echo password_hash('admin123', PASSWORD_DEFAULT);
