-- Script para resetar/criar o administrador
-- Execute no phpMyAdmin

USE barbearia;

-- Deletar administrador existente
DELETE FROM usuarios WHERE email = 'admin@barbearia.com';

-- Criar administrador com senha simples (vamos atualizar depois)
INSERT INTO usuarios (nome, email, senha, telefone, tipo, ativo)
VALUES ('Administrador', 'admin@barbearia.com', 'admin123', '(11) 99999-9999', 'admin', 1);

-- Atualizar para o hash correto
UPDATE usuarios SET senha = '$2y$10$rBWvHJzE0yNvXq5N8qKpZeOYqJ9gF7LkMnXxVz8qGpT5yHnLqJxK.'
WHERE email = 'admin@barbearia.com';

-- Verificar
SELECT id, nome, email, tipo, ativo, LENGTH(senha) as len_senha FROM usuarios WHERE email = 'admin@barbearia.com';
