<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
admin_require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    admin_json(['ok' => false, 'error' => 'Método inválido.'], 405);
}

$paths = admin_paths();
$body = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($body)) {
    admin_json(['ok' => false, 'error' => 'JSON inválido.'], 400);
}

$fieldId = preg_replace('/[^a-z0-9._-]/i', '', (string) ($body['fieldId'] ?? ''));
$dataUrl = (string) ($body['dataUrl'] ?? '');

if ($fieldId === '' || $dataUrl === '') {
    admin_json(['ok' => false, 'error' => 'fieldId ou vídeo em falta.'], 400);
}

if (!preg_match('#^data:video/mp4;base64,#i', $dataUrl)) {
    admin_json(['ok' => false, 'error' => 'Só MP4 é suportado para upload direto.'], 400);
}

$raw = base64_decode(preg_replace('#^data:video/mp4;base64,#i', '', $dataUrl), true);
if ($raw === false) {
    admin_json(['ok' => false, 'error' => 'Base64 inválido.'], 400);
}

$detected = admin_detect_mime($raw);
if ($detected !== 'video/mp4') {
    admin_json(['ok' => false, 'error' => 'O ficheiro não é um vídeo MP4 válido.'], 400);
}

$maxBytes = 12 * 1024 * 1024;
if (strlen($raw) > $maxBytes) {
    admin_json(['ok' => false, 'error' => 'Vídeo maior que 12 MB. Usa embed (YouTube/Facebook/Vimeo).'], 400);
}

// Destino por projeto (novo): projectSlug + filename opcional.
// Ex.: {"projectSlug":"kit-activites-tea","filename":"video-personagens.mp4"}
// grava em kit-activites-tea/assets/video-personagens.mp4.
// Sem projectSlug, mantém o comportamento legado: video/cms/<fieldId>.mp4
// na raiz — NÃO usar para o Kit TEA, que ficaria na página errada.
$projectSlug = strtolower(trim((string) ($body['projectSlug'] ?? '')));
$filename = preg_replace('/[^a-z0-9._-]/i', '', (string) ($body['filename'] ?? ''));
if ($filename === '') {
    $filename = $fieldId . '.mp4';
}
if (!str_ends_with(strtolower($filename), '.mp4')) {
    admin_json(['ok' => false, 'error' => 'O nome do ficheiro tem de terminar em .mp4.'], 400);
}

if ($projectSlug !== '') {
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $projectSlug)) {
        admin_json(['ok' => false, 'error' => 'projectSlug inválido.'], 400);
    }
    $pdo = admin_pdo();
    $relPath = null;
    if ($pdo instanceof PDO) {
        try {
            $stmt = $pdo->prepare('SELECT rel_path FROM cms_projects WHERE slug = :s AND status = \'active\' LIMIT 1');
            $stmt->execute(['s' => $projectSlug]);
            $row = $stmt->fetch();
            $relPath = is_array($row) ? (string) ($row['rel_path'] ?? '') : null;
        } catch (Throwable) {
            $relPath = null;
        }
    }
    if ($relPath === null) {
        // Sem base de dados (ou projeto por registar): só aceita pastas
        // que já existem no disco, sem traversal.
        $candidate = $paths['project'] . '/' . $projectSlug;
        $real = realpath($candidate);
        $root = realpath($paths['project']);
        if ($real === false || $root === false || !is_dir($real) || !str_starts_with($real, $root . DIRECTORY_SEPARATOR)) {
            admin_json(['ok' => false, 'error' => 'Projeto não encontrado: ' . $projectSlug], 404);
        }
        $relPath = $projectSlug;
    }
    $relPath = trim(str_replace('\\', '/', $relPath), '/');
    if ($relPath !== '' && (str_contains($relPath, '..') || str_starts_with($relPath, '/'))) {
        admin_json(['ok' => false, 'error' => 'Caminho de projeto inválido.'], 400);
    }
    $destDir = $relPath === '' ? $paths['project'] . '/assets' : $paths['project'] . '/' . $relPath . '/assets';
    $full = $destDir . '/' . $filename;
    $relOut = ($relPath === '' ? 'assets' : $relPath . '/assets') . '/' . $filename;
} else {
    $full = $paths['project'] . '/video/cms/' . $filename;
    $relOut = 'video/cms/' . $filename;
}

if (!admin_write_bytes($full, $raw)) {
    admin_json(['ok' => false, 'error' => 'Não foi possível gravar o vídeo.'], 500);
}

admin_json(['ok' => true, 'path' => $relOut, 'bytes' => strlen($raw)]);
