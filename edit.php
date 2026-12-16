<?php
require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';
requireLogin();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM publications WHERE id = ?');
$stmt->execute([$id]);
$pub = $stmt->fetch();

if (!$pub) {
    http_response_code(404);
    die('Публикация не найдена.');
}

if ((int)$pub['author_id'] !== (int)$_SESSION['user_id']) {
    http_response_code(403);
    die('Доступ запрещён: вы можете редактировать только свои публикации.');
}

$categories = ['Кредиты', 'Вклады', 'Карты', 'Ипотека', 'Общее'];
$types      = ['Новость', 'Статья', 'Объявление', 'Инструкция', 'Отчёт'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $title = strInput($_POST, 'title');
    $category = strInput($_POST, 'category');
    $type = strInput($_POST, 'type');
    $content = strInput($_POST, 'content');

    if (textLength($title) < 5 || textLength($title) > 200) {
        $errors[] = 'Заголовок должен быть от 5 до 200 символов.';
    }
    if (!in_array($category, $categories, true)) {
        $errors[] = 'Некорректная категория.';
    }
    if (!in_array($type, $types, true)) {
        $errors[] = 'Некорректный тип публикации.';
    }
    if (textLength($content) < 20) {
        $errors[] = 'Текст публикации должен быть не короче 20 символов.';
    }
    if (textLength($content) > 20000) {
    $errors[] = 'Текст публикации слишком длинный (макс. 20000 символов).';
    }

    if (!$errors) {
        $upd = $pdo->prepare(
            'UPDATE publications
             SET title = ?, category = ?, type = ?, content = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND author_id = ?'
        );
        $upd->execute([$title, $category, $type, $content, $id, $_SESSION['user_id']]);
        flash('success', 'Публикация обновлена.');
        header('Location: view.php?id=' . $id);
        exit;
    }

    $pub['title'] = $title;
    $pub['category'] = $category;
    $pub['type'] = $type;
    $pub['content'] = $content;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Редактирование — Колледж.Банк</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
    <strong><a href="index.php">← К каталогу</a></strong>
    <div>Пользователь: <b><?= e($_SESSION['username']) ?></b> | <a href="logout.php">Выход</a></div>
</header>
<main class="container">
    <h1>Редактировать публикацию</h1>
    <?php foreach ($errors as $err): ?>
        <div class="flash flash-error"><?= e($err) ?></div>
    <?php endforeach; ?>
    <form method="post" class="form">
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= (int)$pub['id'] ?>">
        <label>Заголовок
            <input type="text" name="title" value="<?= e($pub['title']) ?>" required maxlength="200">
        </label>
        <label>Тип публикации
            <select name="type" required>
                <?php foreach ($types as $t): ?>
                    <option value="<?= e($t) ?>" <?= $pub['type'] === $t ? 'selected' : '' ?>>
                        <?= e($t) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Категория
            <select name="category" required>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= $pub['category'] === $cat ? 'selected' : '' ?>>
                        <?= e($cat) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Текст
            <textarea name="content" rows="8" required><?= e($pub['content']) ?></textarea>
        </label>
        <button type="submit">Сохранить изменения</button>
    </form>
</main>
</body>
</html>
