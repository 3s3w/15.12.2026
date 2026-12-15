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

if ($action === 'accept' || $action === 'reject') {
    if ((int)$req['receiver_id'] !== $userId) {
        http_response_code(403);
        die('Доступ запрещён: действие доступно только получателю.');
    }
    if ($req['status'] !== 'pending') {
        flash('error', 'Заявка уже обработана.');
        header('Location: requests.php');
        exit;
    }

    if ($action === 'accept') {
        $upd = $pdo->prepare(
            'UPDATE requests SET status = \'accepted\', stage = \'Новая\', updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND status = \'pending\''
        );
        $upd->execute([$requestId]);
        flash('success', 'Заявка принята.');
    } else {
        $upd = $pdo->prepare(
            'UPDATE requests SET status = \'rejected\', stage = \'Отклонена\', updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND status = \'pending\''
        );
        $upd->execute([$requestId]);
        flash('success', 'Заявка отклонена.');
    }
} elseif ($action === 'cancel') {
    if ((int)$req['sender_id'] !== $userId) {
        http_response_code(403);
        die('Доступ запрещён: отменить может только отправитель.');
    }
    if ($req['status'] !== 'pending') {
        flash('error', 'Отменить можно только заявку в статусе pending.');
        header('Location: requests.php');
        exit;
    }
    $upd = $pdo->prepare(
        'UPDATE requests SET status = \'cancelled\', updated_at = CURRENT_TIMESTAMP
         WHERE id = ? AND status = \'pending\''
    );
    $upd->execute([$requestId]);
    flash('success', 'Заявка отменена.');
} elseif ($action === 'reject_accepted') {
    if ((int)$req['receiver_id'] !== $userId) {
        http_response_code(403);
        die('Доступ запрещён: отклонить может только получатель.');
    }
    if ($req['status'] !== 'accepted') {
        flash('error', 'Отклонить можно только принятую заявку.');
        header('Location: requests.php');
        exit;
    }
    $upd = $pdo->prepare(
        'UPDATE requests SET status = \'rejected\', stage = \'Отклонена\', updated_at = CURRENT_TIMESTAMP
         WHERE id = ? AND status = \'accepted\''
    );
    $upd->execute([$requestId]);

    $hist = $pdo->prepare(
        'INSERT INTO request_stages (request_id, user_id, stage, comment) VALUES (?, ?, ?, ?)'
    );
    $hist->execute([$requestId, $userId, 'Отклонена', 'Заявка отклонена получателем']);

    flash('success', 'Заявка отклонена. Дальнейшее изменение стадии невозможно.');
} else {
    http_response_code(400);
    die('Неизвестное действие.');
}

header('Location: requests.php');
exit;
