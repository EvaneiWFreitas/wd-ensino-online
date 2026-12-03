ALTER TABLE avaliacoes_cursos
    ADD COLUMN status ENUM('pendente','aprovado','rejeitado') NOT NULL DEFAULT 'aprovado' AFTER comentario,
    ADD COLUMN moderado_em DATETIME NULL AFTER status,
    ADD INDEX idx_avaliacoes_status (status);

UPDATE avaliacoes_cursos SET status = 'aprovado' WHERE status IS NULL;
