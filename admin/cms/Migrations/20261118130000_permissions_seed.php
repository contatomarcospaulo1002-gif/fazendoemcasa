<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_deny-direct.php';

use FazendoEmCasa\Cms\Core\Db;

/**
 * Semeia owner global para os admins existentes.
 *
 * Causa do bloqueio "Sem permissão para este projeto": a FASE 1 criou
 * cms_users_permissions VAZIA e ninguém semeou linhas. Todo admin com
 * conta (login por admin_users) caía no `return false` de
 * Auth::canEditProject() — inclusive o dono que cadastrou o projeto.
 *
 * Esta migration dá owner global (project_id NULL) a cada admin ativo
 * que ainda não tem NENHUMA linha de permissão. Idempotente: rodar
 * duas vezes não duplica nada. Admins que já têm permissões atribuídas
 * não são tocados.
 */
return [
    'up' => static function (): void {
        if (!Db::tableExists('cms_users_permissions') || !Db::tableExists('admin_users')) {
            return;
        }
        Db::exec(
            "INSERT IGNORE INTO cms_users_permissions (user_id, project_id, role)
             SELECT a.id, NULL, 'owner' FROM admin_users a
             WHERE a.ativo = 1
               AND NOT EXISTS (
                   SELECT 1 FROM cms_users_permissions p WHERE p.user_id = a.id
               )"
        );
    },

    'down' => static function (): void {
        // Reverte só o que esta migration semeou: owners globais de
        // utilizadores que continuam sem nenhuma permissão por projeto.
        // (A subquery usa tabela derivada: o MySQL não permite referir
        // a tabela do DELETE diretamente no FROM.)
        Db::exec(
            "DELETE FROM cms_users_permissions
             WHERE project_id IS NULL AND role = 'owner'
               AND user_id NOT IN (
                   SELECT user_id FROM (
                       SELECT user_id FROM cms_users_permissions WHERE project_id IS NOT NULL
                   ) AS seeded
               )"
        );
    },
];
