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

$existingRequest = null;
if (!empty($_SESSION['user_id']) && !$isOwner) {
    $chk = $pdo->prepare(
        'SELECT id, status, stage FROM requests WHERE offer_id = ? AND sender_id = ?'
    );
    $chk->execute([$id, (int)$_SESSION['user_id']]);
    $existingRequest = $chk->fetch() ?: null;
}

function stageLabel(array $req): string
{
    if ($req['stage'] === 'Отклонено') {
        return 'Отклонено';
    }
    if ($req['status'] === 'pending') {
        return 'Новая';
    }
    return (string)$req['stage'];
}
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
            <a href="requests.php">Заявки</a> |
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
        <?php if ($existingRequest): ?>
            <span class="badge"><?= e(requestStageLabel($existingRequest)) ?></span>
        <?php endif; ?>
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
        <?php elseif (!empty($_SESSION['user_id'])): ?>
            <?php if ($existingRequest): ?>
                <p class="meta">
                    Статус заявки: <b><?= e(stageLabel($existingRequest)) ?></b>
                </p>
            <?php else: ?>
                <div class="actions">
                    <form method="post" action="request_create.php" class="form" style="padding:0;border:none;background:none;max-width:none">
                        <?= csrfField() ?>
                        <input type="hidden" name="offer_id" value="<?= (int)$pub['id'] ?>">
                        <label>Сообщение (необязательно)
                            <textarea name="message" rows="2"></textarea>
                        </label>
                        <button type="submit" class="btn">Отправить заявку</button>
                    </form>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <p class="meta"><a href="login.php">Войдите</a>, чтобы отправить заявку.</p>
        <?php endif; ?>
    </article>
</main>
</body>
</html>
