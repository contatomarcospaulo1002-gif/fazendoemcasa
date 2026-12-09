<?php
declare(strict_types=1);

require_once __DIR__ . '/_deny-direct.php';

use FazendoEmCasa\Cms\Core\Csrf;
use FazendoEmCasa\Cms\Core\Db;

/**
 * Autenticação do app: só o e-mail usado na compra, sem senha.
 *
 * O e-mail tem de existir em app_users com active=1 (liberado pelo
 * webhook da Cakto ou pelo seed manual). Não há registo público.
 *
 * Limitação conhecida (V1): quem souber o e-mail de um comprador entra.
 * O acesso é só o e-mail — sem senha nem código. Uma V2 pode trocar isto
 * por um link/código de uso único enviado ao e-mail do comprador.
 */
final class App28Auth
{
    public const SESSION_USER_ID = 'app_user_id';
    public const SESSION_USER_EMAIL = 'app_user_email';
    public const SESSION_LEVEL = 'app_level';
    public const SESSION_ATTEMPTS = 'app_login_attempts';
    public const SESSION_BLOCKED_UNTIL = 'app_login_blocked_until';

    private const MAX_ATTEMPTS = 5;
    private const BLOCK_SECONDS = 300;

    /** @return array{id: int, email: string}|null */
    public static function currentUser(): ?array
    {
        $id = $_SESSION[self::SESSION_USER_ID] ?? null;
        $email = $_SESSION[self::SESSION_USER_EMAIL] ?? null;
        if (!is_int($id) || !is_string($email) || $email === '') {
            return null;
        }
        try {
            $row = Db::one(
                'SELECT id, email FROM app_users WHERE id = :id AND active = 1 LIMIT 1',
                ['id' => $id]
            );
        } catch (\Throwable) {
            return null;
        }
        if ($row === null || strcasecmp((string) $row['email'], $email) !== 0) {
            self::logout();
            return null;
        }
        return ['id' => (int) $row['id'], 'email' => (string) $row['email']];
    }

    /** @return array{id: int, email: string} */
    public static function requireLogin(): array
    {
        $user = self::currentUser();
        if ($user === null) {
            header('Location: login.php');
            exit;
        }
        return $user;
    }

    /**
     * Tenta entrar com o e-mail. Retorna ['ok' => bool, 'error' => ?string].
     * Erros: 'invalid' (e-mail inválido), 'denied' (sem acesso),
     * 'blocked' (tentativas a mais), 'db' (base indisponível).
     * @return array{ok: bool, error: ?string}
     */
    public static function login(string $email): array
    {
        if (self::isBlocked()) {
            return ['ok' => false, 'error' => 'blocked'];
        }
        $email = strtolower(trim($email));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            self::registerAttempt();
            return ['ok' => false, 'error' => 'invalid'];
        }
        try {
            $row = Db::one(
                'SELECT id, email FROM app_users WHERE email = :email AND active = 1 LIMIT 1',
                ['email' => $email]
            );
        } catch (\Throwable) {
            return ['ok' => false, 'error' => 'db'];
        }
        if ($row === null) {
            self::registerAttempt();
            return ['ok' => false, 'error' => 'denied'];
        }
        session_regenerate_id(true);
        $_SESSION[self::SESSION_USER_ID] = (int) $row['id'];
        $_SESSION[self::SESSION_USER_EMAIL] = (string) $row['email'];
        $_SESSION[self::SESSION_ATTEMPTS] = 0;
        unset($_SESSION[self::SESSION_BLOCKED_UNTIL]);
        Csrf::rotate();
        return ['ok' => true, 'error' => null];
    }

    public static function logout(): void
    {
        unset(
            $_SESSION[self::SESSION_USER_ID],
            $_SESSION[self::SESSION_USER_EMAIL],
            $_SESSION[self::SESSION_LEVEL]
        );
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function level(): string
    {
        $level = $_SESSION[self::SESSION_LEVEL] ?? 'iniciante';
        return is_string($level) && isset(App28Data::LEVELS[$level]) ? $level : 'iniciante';
    }

    public static function setLevel(string $level): bool
    {
        if (!isset(App28Data::LEVELS[$level])) {
            return false;
        }
        $_SESSION[self::SESSION_LEVEL] = $level;
        return true;
    }

    public static function isBlocked(): bool
    {
        $until = $_SESSION[self::SESSION_BLOCKED_UNTIL] ?? 0;
        return is_int($until) && $until > time();
    }

    public static function blockedSecondsLeft(): int
    {
        $until = $_SESSION[self::SESSION_BLOCKED_UNTIL] ?? 0;
        return is_int($until) ? max(0, $until - time()) : 0;
    }

    private static function registerAttempt(): void
    {
        $n = (int) ($_SESSION[self::SESSION_ATTEMPTS] ?? 0) + 1;
        $_SESSION[self::SESSION_ATTEMPTS] = $n;
        if ($n >= self::MAX_ATTEMPTS) {
            $_SESSION[self::SESSION_BLOCKED_UNTIL] = time() + self::BLOCK_SECONDS;
            $_SESSION[self::SESSION_ATTEMPTS] = 0;
        }
    }

    /** @return list<string> IDs dos treinos concluídos pelo utilizador. */
    public static function completedWorkouts(int $userId): array
    {
        try {
            $rows = Db::all(
                'SELECT workout_id FROM app_progress WHERE user_id = :uid',
                ['uid' => $userId]
            );
        } catch (\Throwable) {
            return [];
        }
        return array_values(array_map(
            static fn (array $r): string => (string) $r['workout_id'],
            $rows
        ));
    }
}
