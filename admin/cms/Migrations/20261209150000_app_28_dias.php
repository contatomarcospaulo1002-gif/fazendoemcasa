<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_deny-direct.php';

use FazendoEmCasa\Cms\Core\Db;

/**
 * App 28 Dias em Casa — tabelas de acesso e progresso.
 *
 * Cria apenas tabelas novas. Não toca em tabelas pré-existentes do CMS.
 * Nota: o prefixo é app_ (não cms_) por decisão do projeto — são tabelas
 * do app, não do CMS multi-projeto.
 *
 * Correr (no servidor, depois do deploy):
 *   php admin/cms/bin/migrate.php
 */

return [
    'up' => static function (): void {
        Db::exec(
            'CREATE TABLE IF NOT EXISTS app_users (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(190) NOT NULL,
                name VARCHAR(160) NULL,
                active TINYINT(1) NOT NULL DEFAULT 1,
                source VARCHAR(40) NULL,
                cakto_order_id VARCHAR(80) NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_app_user_email (email),
                INDEX idx_app_user_active (active)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        Db::exec(
            'CREATE TABLE IF NOT EXISTS app_progress (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                user_id INT UNSIGNED NOT NULL,
                workout_id VARCHAR(20) NOT NULL,
                completed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_app_progress (user_id, workout_id),
                INDEX idx_app_progress_user (user_id),
                CONSTRAINT fk_app_progress_user FOREIGN KEY (user_id)
                    REFERENCES app_users (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        Db::exec(
            'CREATE TABLE IF NOT EXISTS app_webhook_log (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                event VARCHAR(60) NULL,
                order_id VARCHAR(80) NULL,
                email VARCHAR(190) NULL,
                product VARCHAR(160) NULL,
                result VARCHAR(40) NOT NULL,
                detail VARCHAR(255) NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_app_log_order (order_id),
                INDEX idx_app_log_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        // Seed: e-mail do dono para teste (confirmado por Marcos em 2026-12-09).
        Db::exec(
            "INSERT IGNORE INTO app_users (email, active, source)
             VALUES ('marquinhos.marcos.mp@gmail.com', 1, 'seed')"
        );
    },

    'down' => static function (): void {
        Db::exec('DROP TABLE IF EXISTS app_webhook_log');
        Db::exec('DROP TABLE IF EXISTS app_progress');
        Db::exec('DROP TABLE IF EXISTS app_users');
    },
];
