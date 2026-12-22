-- Migração Multi-Empresa (Multi-Tenant): Usuários + emitente_id
-- Banco: comercio_nfe
USE `comercio_nfe`;

-- 1. Tabela de usuários vinculada a um emitente específico
CREATE TABLE IF NOT EXISTS `usuarios` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `emitente_id` INT UNSIGNED NOT NULL,
    `nome` VARCHAR(120) NOT NULL,
    `email` VARCHAR(120) NOT NULL,
    `senha_hash` VARCHAR(255) NOT NULL,
    `perfil` ENUM('admin', 'operador') NOT NULL DEFAULT 'operador',
    `ativo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_usuarios_email` (`email`),
    KEY `idx_usuarios_emitente` (`emitente_id`),
    CONSTRAINT `fk_usuarios_emitente` FOREIGN KEY (`emitente_id`) REFERENCES `emitentes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Adicionar emitente_id nas tabelas operacionais (registros atuais ficam no emitente 1)
ALTER TABLE `clientes`
    ADD COLUMN `emitente_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`,
    ADD KEY `idx_clientes_emitente` (`emitente_id`);

ALTER TABLE `produtos`
    ADD COLUMN `emitente_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`,
    ADD KEY `idx_produtos_emitente` (`emitente_id`);

ALTER TABLE `vendas`
    ADD COLUMN `emitente_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`,
    ADD KEY `idx_vendas_emitente` (`emitente_id`);

ALTER TABLE `nota_fiscal_logs`
    ADD COLUMN `emitente_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`,
    ADD KEY `idx_nota_fiscal_logs_emitente` (`emitente_id`);
