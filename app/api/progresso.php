<?php
declare(strict_types=1);

/**
 * API do app — marcar/desmarcar treino como concluído.
 * POST JSON ou formulário: {workout_id, done (0|1), _csrf}.
 * Responde JSON {ok, done, completed, total}.
 */

require_once __DIR__ . '/../lib/bootstrap.php';

use FazendoEmCasa\Cms\Core\Csrf;
use FazendoEmCasa\Cms\Core\Db;

header('Content-Type: application/json; charset=utf-8');

function app28_progresso_json(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    app28_progresso_json(['ok' => false, 'error' => 'method'], 405);
}

$user = App28Auth::currentUser();
if ($user === null) {
    app28_progresso_json(['ok' => false, 'error' => 'auth'], 401);
}

if (!Csrf::validateRequest()) {
    app28_progresso_json(['ok' => false, 'error' => 'csrf'], 403);
}

$input = $_POST;
if (empty($input)) {
    $raw = file_get_contents('php://input');
    $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
    if (is_array($decoded)) {
        $input = $decoded;
    }
}

$workoutId = (string) ($input['workout_id'] ?? '');
$done = (int) ($input['done'] ?? 0) === 1;

if (!isset(App28Data::workouts()[$workoutId])) {
    app28_progresso_json(['ok' => false, 'error' => 'workout'], 400);
}

try {
    if ($done) {
        Db::run(
            'INSERT INTO app_progress (user_id, workout_id) VALUES (:uid, :wid)
             ON DUPLICATE KEY UPDATE completed_at = CURRENT_TIMESTAMP',
            ['uid' => $user['id'], 'wid' => $workoutId]
        );
    } else {
        Db::run(
            'DELETE FROM app_progress WHERE user_id = :uid AND workout_id = :wid',
            ['uid' => $user['id'], 'wid' => $workoutId]
        );
    }
    $completed = count(App28Auth::completedWorkouts($user['id']));
} catch (\Throwable) {
    app28_progresso_json(['ok' => false, 'error' => 'db'], 500);
}

app28_progresso_json([
    'ok' => true,
    'done' => $done,
    'completed' => $completed,
    'total' => APP_TOTAL_WORKOUTS,
]);
