<?php
require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT p.*, u.username AS author_name
     FROM publications p
     JOIN users u ON u.id = p.author_id
     WHERE p.id = ?'
);
$stmt->execute([$id]);
$pub = $stmt->fetch();

if (!$pub) {
    http_response_code(404);
    die('Публикация не найдена.');
}

$isOwner = !empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === (int)$pub['author_id'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= e($pub['title']) ?> — Колледж.Банк</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
    <strong><a href="index.php">← К каталогу</a></strong>
    <div>
        <?php if (!empty($_SESSION['user_id'])): ?>
            Пользователь: <b><?= e($_SESSION['username']) ?></b> |
            <a href="logout.php">Выход</a>
        <?php else: ?>
            <a href="login.php">Вход</a>
        <?php endif; ?>
    </div>
</header>

<main class="container">
    <?php showFlash(); ?>
    <article class="pub-full">
        <span class="badge"><?= e($pub['type']) ?> · <?= e($pub['category']) ?></span>
        <h1><?= e($pub['title']) ?></h1>
        <p class="meta">
            Автор: <b><?= e($pub['author_name']) ?></b> |
            Создано: <?= e($pub['created_at']) ?> |
            Обновлено: <?= e($pub['updated_at']) ?>
        </p>
        <div class="content"><?= nl2br(e($pub['content'])) ?></div>

        <?php if ($isOwner): ?>
            <div class="actions">
                <a class="btn" href="edit.php?id=<?= (int)$pub['id'] ?>">Редактировать</a>
                <form method="post" action="delete.php" onsubmit="return confirm('Удалить публикацию безвозвратно?');">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= (int)$pub['id'] ?>">
                    <button type="submit" class="btn btn-danger">Удалить</button>
                </form>
            </div>
        <?php endif; ?>
    </article>
</main>
</body>
</html>
