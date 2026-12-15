<?php
require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('Действия с заявкой только через POST.');
}
checkCsrf();

$requestId = (int)($_POST['request_id'] ?? 0);
$action    = $_POST['action'] ?? '';
$userId    = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT * FROM requests WHERE id = ?');
$stmt->execute([$requestId]);
$req = $stmt->fetch();

if (!$req) {
    http_response_code(404);
    die('Заявка не найдена.');
}

// Только pending
if ($req['status'] !== 'pending') {
    flash('error', 'Заявка уже обработана.');
    header('Location: requests.php');
    exit;
}

if ($action === 'accept' || $action === 'reject') {
    // Только receiver
    if ((int)$req['receiver_id'] !== $userId) {
        http_response_code(403);
        die('Доступ запрещён: действие доступно только получателю.');
    }
    $newStatus = $action === 'accept' ? 'accepted' : 'rejected';
    $upd = $pdo->prepare(
        'UPDATE requests SET status = ?, updated_at = CURRENT_TIMESTAMP
         WHERE id = ? AND status = \'pending\''
    );
    $upd->execute([$newStatus, $requestId]);
    flash('success', $action === 'accept' ? 'Заявка принята.' : 'Заявка отклонена.');
} elseif ($action === 'cancel') {
    // Только sender
    if ((int)$req['sender_id'] !== $userId) {
        http_response_code(403);
        die('Доступ запрещён: отменить может только отправитель.');
    }
    $upd = $pdo->prepare(
        'UPDATE requests SET status = \'cancelled\', updated_at = CURRENT_TIMESTAMP
         WHERE id = ? AND status = \'pending\''
    );
    $upd->execute([$requestId]);
    flash('success', 'Заявка отменена.');
} else {
    http_response_code(400);
    die('Неизвестное действие.');
}

header('Location: requests.php');
exit;
