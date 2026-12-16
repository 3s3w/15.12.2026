<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('Действия с заявкой только через POST.');
}

checkCsrf();

$requestId = (int)($_POST['request_id'] ?? 0);
$action    = strInput($_POST, 'action');
$userId    = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT * FROM requests WHERE id = ?');
$stmt->execute([$requestId]);
$req = $stmt->fetch();

if (!$req) {
    http_response_code(404);
    die('Заявка не найдена.');
}

$addHistory = static function (
    PDO $pdo,
    int $requestId,
    int $userId,
    string $stage,
    string $comment
): void {
    $hist = $pdo->prepare(
        'INSERT INTO request_stages (request_id, user_id, stage, comment)
         VALUES (?, ?, ?, ?)'
    );
    $hist->execute([$requestId, $userId, $stage, $comment]);
};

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

    $pdo->beginTransaction();
    try {
        if ($action === 'accept') {
            $upd = $pdo->prepare(
                'UPDATE requests
                 SET status = \'accepted\', stage = \'Новая\', updated_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND status = \'pending\''
            );
            $upd->execute([$requestId]);

            if ($upd->rowCount() !== 1) {
                throw new RuntimeException('Заявка уже обработана.');
            }

            $addHistory($pdo, $requestId, $userId, 'Новая', 'Заявка принята');
            $pdo->commit();
            flash('success', 'Заявка принята.');
        } else {
            $upd = $pdo->prepare(
                'UPDATE requests
                 SET status = \'rejected\', stage = \'Отклонена\', updated_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND status = \'pending\''
            );
            $upd->execute([$requestId]);

            if ($upd->rowCount() !== 1) {
                throw new RuntimeException('Заявка уже обработана.');
            }

            $addHistory($pdo, $requestId, $userId, 'Отклонена', 'Заявка отклонена');
            $pdo->commit();
            flash('success', 'Заявка отклонена.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', 'Не удалось обработать заявку: ' . $e->getMessage());
    }

    header('Location: requests.php');
    exit;
}

if ($action === 'cancel') {
    if ((int)$req['sender_id'] !== $userId) {
        http_response_code(403);
        die('Доступ запрещён: отменить может только отправитель.');
    }

    if ($req['status'] !== 'pending') {
        flash('error', 'Отменить можно только заявку в статусе pending.');
        header('Location: requests.php');
        exit;
    }

    $pdo->beginTransaction();
    try {
        $upd = $pdo->prepare(
            'UPDATE requests
             SET status = \'cancelled\', stage = \'Отменена\', updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND status = \'pending\''
        );
        $upd->execute([$requestId]);

        if ($upd->rowCount() !== 1) {
            throw new RuntimeException('Заявка уже обработана.');
        }

        $addHistory($pdo, $requestId, $userId, 'Отменена', 'Заявка отменена отправителем');
        $pdo->commit();
        flash('success', 'Заявка отменена.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', 'Не удалось отменить заявку: ' . $e->getMessage());
    }

    header('Location: requests.php');
    exit;
}

if ($action === 'reject_accepted') {
    if ((int)$req['receiver_id'] !== $userId) {
        http_response_code(403);
        die('Доступ запрещён: отклонить может только получатель.');
    }

    if ($req['status'] !== 'accepted') {
        flash('error', 'Отклонить можно только принятую заявку.');
        header('Location: requests.php');
        exit;
    }

    $pdo->beginTransaction();
    try {
        $upd = $pdo->prepare(
            'UPDATE requests
             SET status = \'rejected\', stage = \'Отклонена\', updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND status = \'accepted\''
        );
        $upd->execute([$requestId]);

        if ($upd->rowCount() !== 1) {
            throw new RuntimeException('Заявка уже обработана.');
        }

        $addHistory($pdo, $requestId, $userId, 'Отклонена', 'Заявка отклонена получателем');
        $pdo->commit();
        flash('success', 'Заявка отклонена. Дальнейшее изменение стадии невозможно.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', 'Не удалось отклонить заявку: ' . $e->getMessage());
    }

    header('Location: requests.php');
    exit;
}

http_response_code(400);
die('Неизвестное действие.');
