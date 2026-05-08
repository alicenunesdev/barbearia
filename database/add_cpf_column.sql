-- Adicionar coluna CPF na tabela usuarios
USE barbearia;

ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS cpf VARCHAR(14) AFTER telefone;
