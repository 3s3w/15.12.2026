<?php
require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('Удаление допускается только через POST-запрос.');
}

checkCsrf();

$id = (int)($_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT id, author_id FROM publications WHERE id = ?');
$stmt->execute([$id]);
$pub = $stmt->fetch();

if (!$pub) {
    http_response_code(404);
    die('Публикация не найдена.');
}

if ((int)$pub['author_id'] !== (int)$_SESSION['user_id']) {
    http_response_code(403);
    die('Доступ запрещён: удалять можно только свои публикации.');
}

$del = $pdo->prepare('DELETE FROM publications WHERE id = ? AND author_id = ?');
$del->execute([$id, $_SESSION['user_id']]);

flash('success', 'Публикация удалена.');
header('Location: index.php');
exit;
