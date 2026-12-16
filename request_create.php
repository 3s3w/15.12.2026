<?php
require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('Отправка заявки только через POST.');
}
checkCsrf();

$offerId  = (int)($_POST['offer_id'] ?? 0);
$message = strInput($_POST, 'message');
$senderId = (int)$_SESSION['user_id'];

// Получаем публикацию
$stmt = $pdo->prepare('SELECT id, author_id FROM publications WHERE id = ?');
$stmt->execute([$offerId]);
$offer = $stmt->fetch();

if (!$offer) {
    http_response_code(404);
    die('Публикация не найдена.');
}
if (textLength($message) > 1000) {
    flash('error', 'Сообщение слишком длинное (макс. 1000 символов).');
    header('Location: view.php?id=' . $offerId);
    exit;
}

$receiverId = (int)$offer['author_id'];

// Запрет отклика на свою публикацию
if ($senderId === $receiverId) {
    flash('error', 'Нельзя отправить заявку на собственную публикацию.');
    header('Location: view.php?id=' . $offerId);
    exit;
}

// Запрет дубликатов
$check = $pdo->prepare(
    'SELECT id FROM requests WHERE offer_id = ? AND sender_id = ?'
);
$check->execute([$offerId, $senderId]);
if ($check->fetch()) {
    flash('error', 'Вы уже отправляли заявку по этой публикации.');
    header('Location: view.php?id=' . $offerId);
    exit;
}

// Вставка (sender из сессии, receiver из offer)
try {
    $ins = $pdo->prepare(
        'INSERT INTO requests (offer_id, sender_id, receiver_id, message, status)
         VALUES (?, ?, ?, ?, \'pending\')'
    );
    $ins->execute([$offerId, $senderId, $receiverId, $message]);
    flash('success', 'Заявка отправлена.');
} catch (PDOException $e) {
    flash('error', 'Не удалось отправить заявку (возможен дубликат).');
}

header('Location: view.php?id=' . $offerId);
exit;
