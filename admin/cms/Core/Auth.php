<?php
declare(strict_types=1);

namespace FazendoEmCasa\Cms\Core;

require_once dirname(__DIR__) . '/_deny-direct.php';

/**
 * Sessão administrativa do CMS multi-projeto.
 *
 * Reaproveita a sessão e a tabela admin_users já existentes — não cria
 * um segundo sistema de autenticação.
 */
final class Auth
{
    private const SESSION_USER = 'admin_user_id';

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $https,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }

    public static function userId(): ?int
    {
        self::startSession();
        $id = $_SESSION[self::SESSION_USER] ?? null;
        if (!is_int($id) && !(is_string($id) && ctype_digit($id))) {
            return null;
        }
        $id = (int) $id;
        return $id > 0 ? $id : null;
    }

    public static function check(): bool
    {
        if (self::userId() !== null) {
            return true;
        }
        // Compatibilidade com o painel legado: quando não há contas em
        // admin_users, o admin antigo autentica por PIN e grava
        // $_SESSION['admin_ok']. O CMS novo respeita a mesma sessão para
        // não exigir dois logins.
        self::startSession();
        if (!empty($_SESSION['admin_ok'])) {
            return true;
        }
        return false;
    }

    /** @return array<string, mixed>|null */
    public static function user(): ?array
    {
        $id = self::userId();
        if ($id === null) {
            return null;
        }
        $row = Db::one('SELECT id, nome, login, email, ativo FROM admin_users WHERE id = :id LIMIT 1', ['id' => $id]);
        if ($row === null || (int) ($row['ativo'] ?? 0) !== 1) {
            return null;
        }
        return $row;
    }

    public static function login(int $userId): void
    {
        self::startSession();
        session_regenerate_id(true);
        $_SESSION[self::SESSION_USER] = $userId;
        unset($_SESSION['admin_ok']);
        Csrf::rotate();
    }

    public static function logout(): void
    {
        self::startSession();
        unset($_SESSION[self::SESSION_USER], $_SESSION['admin_ok'], $_SESSION['cms_csrf_token']);
        session_regenerate_id(true);
    }

    /**
     * Exige autenticação ou encerra com 401.
     */
    public static function require(): void
    {
        if (self::check()) {
            return;
        }
        Http::json(['ok' => false, 'error' => 'Não autenticado.', 'authenticated' => false], 401);
    }

    /**
     * Verifica se o usuário pode operar no projeto (owner/editor).
     *
     * Correção do bloqueio "Sem permissão para este projeto": a tabela
     * cms_users_permissions é criada VAZIA pela FASE 1 e nenhuma
     * migration semeava linhas para o admin existente. Todo admin com
     * conta caía no `return false` final — inclusive o dono, que
     * cadastrou o projeto. Regra agora:
     *  - sem sessão → false;
     *  - sessão PIN legada (sem user_id) → true (administrador único);
     *  - sem tabela de permissões → true (instalação pré-permissões);
     *  - utilizador SEM NENHUMA linha de permissão → true. É o caso do
     *    admin único de uma instalação que nunca atribuiu permissões:
     *    ele é o dono de facto. Assim que houver pelo menos uma linha
     *    para esse utilizador, passa a valer a regra estrita abaixo;
     *  - com linhas → só owner/editor (global, project_id NULL, ou
     *    do projeto). Um viewer, ou um editor de outro projeto, continua
     *    sem acesso.
     */
    public static function canEditProject(int $projectId): bool
    {
        if (!self::check()) {
            return false;
        }
        $userId = self::userId();
        // Modo PIN legado (sem contas): sessão única de administrador.
        if ($userId === null) {
            return true;
        }
        if (!Db::tableExists('cms_users_permissions')) {
            return true;
        }
        $rows = Db::all(
            'SELECT role, project_id FROM cms_users_permissions WHERE user_id = :u',
            ['u' => $userId]
        );
        // Nenhuma permissão atribuída a este utilizador: instalação de
        // admin único. Tratar como dono até alguém atribuir permissões.
        if ($rows === []) {
            return true;
        }
        foreach ($rows as $row) {
            $role = (string) ($row['role'] ?? '');
            $pid = $row['project_id'] === null ? null : (int) $row['project_id'];
            if (($pid === null || $pid === $projectId) && in_array($role, ['owner', 'editor'], true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Concede owner a um utilizador (global quando $projectId é null).
     * Idempotente: não duplica linhas existentes.
     */
    public static function grantOwner(int $userId, ?int $projectId = null): void
    {
        if (!Db::tableExists('cms_users_permissions')) {
            return;
        }
        Db::exec(
            'INSERT IGNORE INTO cms_users_permissions (user_id, project_id, role)
             VALUES (:u, :p, \'owner\')',
            ['u' => $userId, 'p' => $projectId]
        );
    }
}
