<?php
require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('Изменение стадии только через POST.');
}
checkCsrf();

$id    = (int)($_POST['id'] ?? 0);
$stage = trim($_POST['stage'] ?? '');
$stages = ['Планирование', 'Разработка', 'Тестирование', 'Релиз'];

if (!in_array($stage, $stages, true)) {
    flash('error', 'Некорректная стадия разработки.');
    header('Location: view.php?id=' . $id);
    exit;
}

$stmt = $pdo->prepare('SELECT id, author_id FROM publications WHERE id = ?');
$stmt->execute([$id]);
$pub = $stmt->fetch();

if (!$pub) {
    http_response_code(404);
    die('Публикация не найдена.');
}

// Только автор может менять стадию
if ((int)$pub['author_id'] !== (int)$_SESSION['user_id']) {
    http_response_code(403);
    die('Доступ запрещён: стадию может менять только автор.');
}

$upd = $pdo->prepare(
    'UPDATE publications SET stage = ?, updated_at = CURRENT_TIMESTAMP
     WHERE id = ? AND author_id = ?'
);
$upd->execute([$stage, $id, $_SESSION['user_id']]);

flash('success', 'Стадия разработки обновлена.');
header('Location: view.php?id=' . $id);
exit;
