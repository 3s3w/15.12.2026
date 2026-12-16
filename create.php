<?php
require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';
requireLogin();

$categories = ['Кредиты', 'Вклады', 'Карты', 'Ипотека', 'Общее'];
$types      = ['Новость', 'Статья', 'Объявление', 'Инструкция', 'Отчёт'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $title    = strInput($_POST, 'title');
    $category = strInput($_POST, 'category');
    $type     = strInput($_POST, 'type');
    $content  = strInput($_POST, 'content');

    if (textLength($title) < 5 || textLength($title) > 200) {
        $errors[] = 'Заголовок должен быть от 5 до 200 символов.';
    }
    if (!in_array($category, $categories, true)) {
        $errors[] = 'Выберите корректную категорию.';
    }
    if (!in_array($type, $types, true)) {
        $errors[] = 'Выберите корректный тип публикации.';
    }
    if (textLength($content) < 20) {
        $errors[] = 'Текст публикации должен быть не короче 20 символов.';
    }
    if (textLength($content) > 20000) {
        $errors[] = 'Текст публикации слишком длинный (макс. 20000 символов).';
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO publications (title, category, type, content, author_id)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$title, $category, $type, $content, $_SESSION['user_id']]);
        $newId = (int)$pdo->lastInsertId();
        flash('success', 'Публикация успешно создана.');
        header('Location: view.php?id=' . $newId);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Новая публикация — Колледж.Банк</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
    <strong><a href="index.php">← К каталогу</a></strong>
    <div>Пользователь: <b><?= e($_SESSION['username']) ?></b> | <a href="logout.php">Выход</a></div>
</header>
<main class="container">
    <h1>Создать публикацию</h1>
    <?php foreach ($errors as $err): ?>
        <div class="flash flash-error"><?= e($err) ?></div>
    <?php endforeach; ?>
    <form method="post" class="form">
        <?= csrfField() ?>
        <label>Заголовок
            <input type="text" name="title" value="<?= e(strInput($_POST, 'title')) ?>" required maxlength="200">
        </label>
        <label>Тип публикации
            <select name="type" required>
                <?php $postedType = strInput($_POST, 'type'); ?>
                <?php foreach ($types as $t): ?>
                    <option value="<?= e($t) ?>" <?= $postedType === $t ? 'selected' : '' ?>>
                        <?= e($t) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Категория
            <select name="category" required>
                <?php $postedCategory = strInput($_POST, 'category'); ?>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= $postedCategory === $cat ? 'selected' : '' ?>>
                        <?= e($cat) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Текст
            <textarea name="content" rows="8" required><?= e(strInput($_POST, 'content')) ?></textarea>
        </label>
        <button type="submit">Опубликовать</button>
    </form>
</main>
</body>
</html>
