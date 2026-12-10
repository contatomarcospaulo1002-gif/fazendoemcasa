<?php
declare(strict_types=1);

/**
 * Webhook da Cakto — liberação do acesso ao app 28 Dias em Casa.
 *
 * POST https://fazendoemcasa.com/app/webhook-cakto.php
 *
 * Cadastro na Cakto: Integrações > Webhooks > Criar Webhook, URL acima,
 * evento "Compra aprovada" (purchase_approved). A Cakto gera um `secret`
 * automático para o webhook — copie-o para app/config.local.php
 * (chave 'cakto_webhook_secret') ou para a variável de ambiente
 * CAKTO_WEBHOOK_SECRET. Sem o segredo, a origem NÃO é verificada por
 * assinatura e o webhook valida só os campos do payload (ver abaixo).
 *
 * Formato da entrega (docs.cakto.com.br/conceitos/webhooks + payload real
 * de 09/12/2026, pedido 4gnhKd9): POST application/json,
 * User-Agent CaktoBot/1.0
 *   Headers: X-Cakto-Timestamp (unix, segundos),
 *            X-Cakto-Signature: v1=<hmac-sha256> do corpo (byte a byte)
 *   Corpo: {secret, event, data} — e `data` é uma LISTA de pedidos quando
 *   o webhook é do tipo "Agrupado" (o padrão da Cakto): um item por
 *   produto da compra — principal + cada order bump — todos com o mesmo
 *   `paidAt` e o mesmo `customer`. Também aceita `data` como pedido único
 *   (objeto), o formato documentado.
 *   Evento: purchase_approved; cada item tem status "paid" (ou "approved")
 *   e offer_type: main | orderbump | upsell | downsell. O bump chega como
 *   pedido próprio (offer_type=orderbump, parent_order=refId do principal).
 *   Cada item tem o seu `id` (chave de deduplicação) e o `refId` curto
 *   que aparece no painel da Cakto (ex.: 4gnhKd9).
 *
 * Regras de liberação (por item; todas têm de valer):
 *   1. event = purchase_approved e item.status = paid (ou approved).
 *   2. O item é o Order Bump "Acesso ao App 28 Dias em Casa" (R$ 14,90):
 *      nome do produto contém "Acesso ao App", ou id do produto igual ao
 *      configurado, ou (offer_type=orderbump e offer.price=14.90 BRL).
 *   3. item.customer.email válido.
 * Só então o e-mail é ativado em app_users (insert ou update active=1).
 * Idempotente por id do pedido (app_webhook_log). Reembolso/chargeback do
 * mesmo produto desativa o e-mail — mas só quando o próprio item do App
 * está com status 'refunded'/'chargedback': numa entrega agrupada, o
 * reembolso de outro produto da mesma compra não pode tirar o acesso
 * ao App. Itens que não são o bump do App são ignorados (compra só do
 * kit, por exemplo) — é o comportamento esperado.
 *
 * Respostas: 200 = recebido (processado ou ignorado, com o motivo em
 * `result`); 400 = corpo inválido; 401 = assinatura inválida; 405 = método
 * errado; 500 = base de dados indisponível (o dono pode reenviar o evento
 * no painel da Cakto). Nunca devolve segredos nem o payload completo.
 */

define('APP_NO_SESSION', true);
require_once __DIR__ . '/lib/bootstrap.php';

use FazendoEmCasa\Cms\Core\Db;

header('Content-Type: application/json; charset=utf-8');

function app28_webhook_json(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Regista a chamada (sem segredos nem payload completo). */
function app28_webhook_log(string $event, ?string $orderId, ?string $email, ?string $product, string $result, string $detail = ''): void
{
    try {
        Db::run(
            'INSERT INTO app_webhook_log (event, order_id, email, product, result, detail)
             VALUES (:event, :oid, :email, :product, :result, :detail)',
            [
                'event' => $event,
                'oid' => $orderId,
                'email' => $email,
                'product' => $product,
                'result' => $result,
                'detail' => $detail,
            ]
        );
    } catch (\Throwable) {
        error_log('[app28 webhook] falha ao registar log: ' . $result);
    }
}

/** Verifica se o pedido é o Order Bump do app. */
function app28_is_app_bump(array $data): bool
{
    $productName = (string) ($data['product']['name'] ?? '');
    $productId = (string) ($data['product']['id'] ?? '');
    $offerType = (string) ($data['offer_type'] ?? '');
    $offerName = (string) ($data['offer']['name'] ?? '');
    $offerPrice = (float) ($data['offer']['price'] ?? 0);
    $offerCurrency = (string) ($data['offer']['currency'] ?? '');
    $currency = (string) ($data['currency'] ?? '');

    // 1) Nome do produto do bump (o bump é um produto próprio na Cakto).
    if (stripos($productName, 'acesso ao app') !== false) {
        return true;
    }
    // 2) ID do produto configurado (opcional, mais preciso).
    $configuredId = App28Config::appProductId();
    if ($configuredId !== '' && $productId !== '' && hash_equals($configuredId, $productId)) {
        return true;
    }
    // 3) Oferta de bump com o nome e o valor do app.
    if (
        $offerType === 'orderbump'
        && stripos($offerName, 'app') !== false
        && abs($offerPrice - 14.90) < 0.005
        && ($offerCurrency === 'BRL' || $currency === 'BRL')
    ) {
        return true;
    }
    return false;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    app28_webhook_json(['ok' => false, 'error' => 'method'], 405);
}

$raw = file_get_contents('php://input');
if (!is_string($raw) || $raw === '') {
    app28_webhook_json(['ok' => false, 'error' => 'empty_body'], 400);
}

$payload = json_decode($raw, true);
if (!is_array($payload) || !isset($payload['event'], $payload['data']) || !is_array($payload['data'])) {
    app28_webhook_json(['ok' => false, 'error' => 'invalid_json'], 400);
}

$event = (string) $payload['event'];

// Normalização: "data" pode ser um pedido único (objeto) ou uma LISTA de
// pedidos (webhook "Agrupado" — um item por produto da compra). Sem isto,
// $data['status'] de uma lista é nulo e o evento é ignorado como
// "ignored_status" (foi o que aconteceu com o pedido 4gnhKd9).
$rawData = $payload['data'];
if (isset($rawData[0]) && is_array($rawData[0])) {
    $items = array_values($rawData);
} elseif ($rawData === []) {
    $items = [];
} else {
    $items = [$rawData];
}
$items = array_values(array_filter($items, 'is_array'));
if ($items === []) {
    app28_webhook_json(['ok' => true, 'result' => 'ignored_empty']);
}

// Campos do primeiro item, só para o registo de erros de assinatura.
$firstItem = $items[0];
$orderId = isset($firstItem['id']) && is_string($firstItem['id']) ? $firstItem['id'] : null;
$email = isset($firstItem['customer']['email']) && is_string($firstItem['customer']['email'])
    ? strtolower(trim($firstItem['customer']['email']))
    : null;
$productName = isset($firstItem['product']['name']) && is_string($firstItem['product']['name'])
    ? $firstItem['product']['name']
    : null;

// --- Verificação da origem (HMAC, recomendado pela Cakto) ---
$secret = App28Config::webhookSecret();
$sigVerified = false;
if ($secret !== '') {
    $signature = (string) ($_SERVER['HTTP_X_CAKTO_SIGNATURE'] ?? '');
    $timestamp = (string) ($_SERVER['HTTP_X_CAKTO_TIMESTAMP'] ?? '');
    $sigValue = str_starts_with($signature, 'v1=') ? substr($signature, 3) : $signature;

    $candidates = [hash_hmac('sha256', $raw, $secret)];
    if ($timestamp !== '' && ctype_digit($timestamp)) {
        $candidates[] = hash_hmac('sha256', $timestamp . '.' . $raw, $secret);
        // Anti-replay: aceita só entregas de até 5 minutos.
        if (abs(time() - (int) $timestamp) > 300) {
            app28_webhook_log($event, $orderId, $email, $productName, 'stale_timestamp');
            app28_webhook_json(['ok' => false, 'error' => 'stale_timestamp'], 401);
        }
    }
    foreach ($candidates as $candidate) {
        if ($sigValue !== '' && hash_equals($candidate, $sigValue)) {
            $sigVerified = true;
            break;
        }
    }
    // Fallback documentado: o `secret` também vai no corpo de cada entrega.
    if (!$sigVerified && isset($payload['secret']) && is_string($payload['secret'])) {
        $sigVerified = hash_equals($secret, $payload['secret']);
    }
    if (!$sigVerified) {
        app28_webhook_log($event, $orderId, $email, $productName, 'invalid_signature');
        app28_webhook_json(['ok' => false, 'error' => 'invalid_signature'], 401);
    }
}
$sigFlag = $sigVerified ? 'sig=1' : 'sig=0';

// --- Eventos que não liberam nem removem acesso: só regista e responde 200 ---
if (!in_array($event, ['purchase_approved', 'refund', 'chargeback'], true)) {
    app28_webhook_log($event, $orderId, $email, $productName, 'ignored_event', $sigFlag);
    app28_webhook_json(['ok' => true, 'result' => 'ignored_event']);
}

// --- Processa cada pedido da entrega (um por produto da compra) ---
$activated = 0;
$deactivated = 0;
$dbError = false;
$firstResult = null;
foreach ($items as $item) {
    $itemOrderId = isset($item['id']) && is_string($item['id']) ? $item['id'] : null;
    $itemEmail = isset($item['customer']['email']) && is_string($item['customer']['email'])
        ? strtolower(trim($item['customer']['email']))
        : null;
    $itemProduct = isset($item['product']['name']) && is_string($item['product']['name'])
        ? $item['product']['name']
        : null;
    $itemStatus = (string) ($item['status'] ?? '');

    // Validação do estado do pedido (por item). Numa entrega agrupada
    // (data = lista com todos os produtos da compra), cada item tem o seu
    // próprio status: um reembolso só do kit traz o item do kit como
    // 'refunded' e o item do App continua 'paid' — sem esta verificação
    // por item, o App seria desativado mesmo sem ter sido reembolsado.
    // Status da Cakto (docs.cakto.com.br/conceitos/webhooks): paid,
    // refunded, chargedback, entre outros; o campo vem em todos os eventos.
    $statusOk = match ($event) {
        'purchase_approved' => in_array($itemStatus, ['paid', 'approved'], true),
        'refund' => $itemStatus === 'refunded',
        'chargeback' => $itemStatus === 'chargedback',
        default => false,
    };
    if (!$statusOk) {
        app28_webhook_log($event, $itemOrderId, $itemEmail, $itemProduct, 'ignored_status', $sigFlag . ' status=' . $itemStatus);
        $firstResult ??= 'ignored_status';
        continue;
    }

    if (!app28_is_app_bump($item)) {
        app28_webhook_log($event, $itemOrderId, $itemEmail, $itemProduct, 'ignored_not_app_bump', $sigFlag);
        $firstResult ??= 'ignored_not_app_bump';
        continue;
    }

    if ($itemEmail === null || !filter_var($itemEmail, FILTER_VALIDATE_EMAIL)) {
        app28_webhook_log($event, $itemOrderId, null, $itemProduct, 'invalid_email', $sigFlag);
        $firstResult ??= 'invalid_email';
        continue;
    }

    if ($itemOrderId === null || $itemOrderId === '') {
        app28_webhook_log($event, null, $itemEmail, $itemProduct, 'invalid_order', $sigFlag);
        $firstResult ??= 'invalid_order';
        continue;
    }

    // Base de dados: idempotência + ativação/desativação.
    try {
        $pdo = Db::pdo();
        if (!$pdo instanceof PDO) {
            throw new \RuntimeException('Base de dados indisponível.');
        }
        $pdo->beginTransaction();

        $existing = Db::one(
            "SELECT id FROM app_webhook_log WHERE order_id = :oid AND event = :event
             AND result IN ('activated', 'deactivated', 'duplicate') LIMIT 1",
            ['oid' => $itemOrderId, 'event' => $event]
        );
        if ($existing !== null) {
            $pdo->commit();
            app28_webhook_log($event, $itemOrderId, $itemEmail, $itemProduct, 'duplicate', $sigFlag);
            $firstResult ??= 'duplicate';
            continue;
        }

        if ($event === 'purchase_approved') {
            Db::run(
                'INSERT INTO app_users (email, active, source, cakto_order_id)
                 VALUES (:email, 1, :source, :oid)
                 ON DUPLICATE KEY UPDATE active = 1, source = :source2,
                 cakto_order_id = VALUES(cakto_order_id), updated_at = CURRENT_TIMESTAMP',
                ['email' => $itemEmail, 'source' => 'webhook', 'source2' => 'webhook', 'oid' => $itemOrderId]
            );
            Db::run(
                'INSERT INTO app_webhook_log (event, order_id, email, product, result, detail)
                 VALUES (:event, :oid, :email, :product, :result, :detail)',
                ['event' => $event, 'oid' => $itemOrderId, 'email' => $itemEmail, 'product' => $itemProduct, 'result' => 'activated', 'detail' => $sigFlag]
            );
            $pdo->commit();
            $activated++;
            $firstResult ??= 'activated';
            continue;
        }

        // refund / chargeback do bump: tira o acesso.
        Db::run(
            'UPDATE app_users SET active = 0, updated_at = CURRENT_TIMESTAMP WHERE email = :email',
            ['email' => $itemEmail]
        );
        Db::run(
            'INSERT INTO app_webhook_log (event, order_id, email, product, result, detail)
             VALUES (:event, :oid, :email, :product, :result, :detail)',
            ['event' => $event, 'oid' => $itemOrderId, 'email' => $itemEmail, 'product' => $itemProduct, 'result' => 'deactivated', 'detail' => $sigFlag]
        );
        $pdo->commit();
        $deactivated++;
        $firstResult ??= 'deactivated';
    } catch (\Throwable $e) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[app28 webhook] erro: ' . $e->getMessage());
        $dbError = true;
        $firstResult ??= 'db_error';
    }
}

// Resposta agregada: ativado se algum item do App foi ativado.
if ($activated > 0) {
    app28_webhook_json(['ok' => true, 'result' => 'activated', 'activated' => $activated, 'items' => count($items)]);
}
if ($deactivated > 0) {
    app28_webhook_json(['ok' => true, 'result' => 'deactivated', 'deactivated' => $deactivated, 'items' => count($items)]);
}
if ($dbError) {
    app28_webhook_json(['ok' => false, 'error' => 'db'], 500);
}
app28_webhook_json(['ok' => true, 'result' => $firstResult ?? 'ignored_not_app_bump', 'items' => count($items)]);
