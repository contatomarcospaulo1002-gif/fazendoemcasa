<?php
declare(strict_types=1);

require_once __DIR__ . '/_deny-direct.php';

/**
 * Configuração do app 28 Dias em Casa.
 *
 * Lê app/config.local.php (não versionado). Ver app/config.example.php.
 * O segredo do webhook também pode vir da variável de ambiente
 * CAKTO_WEBHOOK_SECRET. Nunca expõe segredos em resposta HTTP.
 */
final class App28Config
{
    /** @var array<string, mixed>|null */
    private static ?array $data = null;

    /** @return array<string, mixed> */
    public static function load(): array
    {
        if (self::$data !== null) {
            return self::$data;
        }
        $data = [];
        $local = APP_ROOT . '/config.local.php';
        if (is_file($local)) {
            $loaded = require $local;
            if (is_array($loaded)) {
                $data = $loaded;
            }
        }
        self::$data = $data;
        return $data;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $data = self::load();
        return $data[$key] ?? $default;
    }

    /** Segredo do webhook da Cakto (HMAC + campo `secret` do corpo). */
    public static function webhookSecret(): string
    {
        $env = getenv('CAKTO_WEBHOOK_SECRET');
        if (is_string($env) && $env !== '') {
            return $env;
        }
        $v = self::get('cakto_webhook_secret', '');
        return is_string($v) ? trim($v) : '';
    }

    /** ID do produto "Acesso ao App 28 Dias em Casa" na Cakto (opcional). */
    public static function appProductId(): string
    {
        $env = getenv('CAKTO_APP_PRODUCT_ID');
        if (is_string($env) && $env !== '') {
            return $env;
        }
        $v = self::get('cakto_app_product_id', '');
        return is_string($v) ? trim($v) : '';
    }
}
