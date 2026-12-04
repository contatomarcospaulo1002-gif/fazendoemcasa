<?php
declare(strict_types=1);

/**
 * Configuração pública mínima de checkout e pixel para uma landing page.
 *
 * Fonte 1 (preferida): tabela cms_products (Central de Projetos).
 * Fonte 2 (fallback): product.json na pasta do produto — ou product.json
 * na raiz, para a página inicial (28 Dias em Casa). O fallback existe
 * para a página nunca ficar sem checkout só porque as migrations ainda
 * não correram no servidor: os valores no ficheiro são os mesmos que a
 * migration de produtos semeia (Kit TEA: Hotmart G108507678N, 17 €).
 *
 * O checkout do Kit TEA é https://pay.hotmart.com/G108507678N.
 * (Y101437376R não é um checkout deste produto — não usar.)
 */
require __DIR__ . '/bootstrap.php';

$slug = (string) ($_GET['slug'] ?? '');
if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
    admin_json(['ok' => false, 'error' => 'Produto não encontrado.'], 404);
}

/** @return array<string, mixed>|null */
function product_json_fallback(string $slug): ?array
{
    $siteRoot = dirname(__DIR__, 2);
    $candidates = [
        $siteRoot . '/' . $slug . '/product.json',
        // Página inicial (Treino): product.json na raiz.
        $siteRoot . '/product.json',
    ];
    foreach ($candidates as $path) {
        if (!is_file($path)) {
            continue;
        }
        $raw = file_get_contents($path);
        if ($raw === false) {
            continue;
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            continue;
        }
        if ((string) ($data['slug'] ?? '') !== $slug) {
            continue;
        }
        $checkout = (string) ($data['checkoutUrl'] ?? '');
        if ($checkout === '' || strtolower((string) parse_url($checkout, PHP_URL_SCHEME)) !== 'https') {
            continue;
        }
        return [
            'slug' => $slug,
            'checkout_provider' => (string) ($data['checkoutProvider'] ?? 'hotmart'),
            'checkout_url' => $checkout,
            'meta_pixel_id' => (string) ($data['metaPixelId'] ?? ''),
        ];
    }
    return null;
}

if (!admin_db_connected()) {
    $fallback = product_json_fallback($slug);
    if ($fallback !== null) {
        admin_json(['ok' => true, 'product' => $fallback, 'source' => 'product.json']);
    }
    admin_json(['ok' => false, 'error' => 'Configuração temporariamente indisponível.'], 503);
}

try {
    $pdo = admin_pdo();
    $stmt = $pdo->prepare(
        'SELECT slug, checkout_provider, checkout_url, meta_pixel_id
         FROM cms_products WHERE slug = :slug AND status = \'active\' LIMIT 1'
    );
    $stmt->execute(['slug' => $slug]);
    $product = $stmt->fetch();
    if ($product) {
        admin_json(['ok' => true, 'product' => $product, 'source' => 'cms_products']);
    }
    $fallback = product_json_fallback($slug);
    if ($fallback !== null) {
        admin_json(['ok' => true, 'product' => $fallback, 'source' => 'product.json']);
    }
    admin_json(['ok' => false, 'error' => 'Produto não encontrado.'], 404);
} catch (Throwable $e) {
    error_log('product-config: ' . $e->getMessage());
    $fallback = product_json_fallback($slug);
    if ($fallback !== null) {
        admin_json(['ok' => true, 'product' => $fallback, 'source' => 'product.json']);
    }
    admin_json(['ok' => false, 'error' => 'Configuração temporariamente indisponível.'], 503);
}
