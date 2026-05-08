-- Adicionar coluna foto_path na tabela usuarios
USE barbearia;

ALTER TABLE usuarios ADD COLUMN foto_path VARCHAR(255) DEFAULT NULL;
