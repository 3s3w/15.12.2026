<?php
require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('Смена стадии только через POST.');
}
checkCsrf();

$requestId = (int)($_POST['request_id'] ?? 0);
$stage     = strInput($_POST, 'stage');
$comment   = strInput($_POST, 'comment');
$userId    = (int)$_SESSION['user_id'];

$stages = ['Новая', 'В работе', 'На проверке', 'Завершена'];
if (!in_array($stage, $stages, true)) {
    flash('error', 'Некорректная стадия заявки.');
    header('Location: requests.php');
    exit;
}
if (textLength($comment) > 1000) {
    flash('error', 'Комментарий слишком длинный (макс. 1000 символов).');
    header('Location: requests.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM requests WHERE id = ?');
$stmt->execute([$requestId]);
$req = $stmt->fetch();

if (!$req) {
    http_response_code(404);
    die('Заявка не найдена.');
}

if ((int)$req['receiver_id'] !== $userId) {
    http_response_code(403);
    die('Доступ запрещён: стадию меняет только получатель.');
}
if ($req['status'] !== 'accepted') {
    flash('error', 'Смена стадии доступна только для принятой заявки.');
    header('Location: requests.php');
    exit;
}

$pdo->beginTransaction();
try {
    $upd = $pdo->prepare(
        'UPDATE requests SET stage = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?'
    );
    $upd->execute([$stage, $requestId]);

    $hist = $pdo->prepare(
        'INSERT INTO request_stages (request_id, user_id, stage, comment) VALUES (?, ?, ?, ?)'
    );
    $hist->execute([$requestId, $userId, $stage, $comment]);

    $pdo->commit();
    flash('success', 'Стадия заявки обновлена.');
    header('Location: requests.php');
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash('error', 'Не удалось обновить стадию.');
    header('Location: requests.php');
    exit;
}
