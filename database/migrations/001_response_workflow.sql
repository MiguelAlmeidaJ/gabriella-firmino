-- Execute uma única vez no banco já existente, antes de publicar os arquivos PHP novos.
-- Faça backup e suspenda temporariamente o uso do painel durante a atualização.
-- Não apaga respostas nem altera usuários.
ALTER TABLE questionnaire_responses
    ADD COLUMN status ENUM('new','pending','responded','accepted','declined') NOT NULL DEFAULT 'new' AFTER read_at,
    ADD COLUMN event_value DECIMAL(12,2) NULL AFTER status,
    ADD INDEX idx_status (status);

-- Preserva o estado das respostas antigas: lidas tornam-se pendentes, não lidas permanecem novas.
UPDATE questionnaire_responses SET status='pending' WHERE read_at IS NOT NULL AND status='new';
