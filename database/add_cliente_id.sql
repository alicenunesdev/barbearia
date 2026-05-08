-- Adicionar coluna cliente_id na tabela caixa
USE barbearia;

ALTER TABLE caixa
ADD COLUMN cliente_id INT AFTER usuario_id;
