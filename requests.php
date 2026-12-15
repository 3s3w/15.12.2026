<?php
require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';
requireLogin();

$userId = (int)$_SESSION['user_id'];

// Входящие
$inStmt = $pdo->prepare(
    'SELECT r.*, p.title AS offer_title, u.username AS sender_name
     FROM requests r
     JOIN publications p ON p.id = r.offer_id
     JOIN users u ON u.id = r.sender_id
     WHERE r.receiver_id = ?
     ORDER BY r.created_at DESC'
);
$inStmt->execute([$userId]);
$incoming = $inStmt->fetchAll();

// Исходящие
$outStmt = $pdo->prepare(
    'SELECT r.*, p.title AS offer_title, u.username AS receiver_name
     FROM requests r
     JOIN publications p ON p.id = r.offer_id
     JOIN users u ON u.id = r.receiver_id
     WHERE r.sender_id = ?
     ORDER BY r.created_at DESC'
);
$outStmt->execute([$userId]);
$outgoing = $outStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Заявки — Колледж.Банк</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
    <strong><a href="index.php">← К каталогу</a></strong>
    <div>
        Пользователь: <b><?= e($_SESSION['username']) ?></b> |
        <a href="logout.php">Выход</a>
    </div>
</header>

<main class="container">
    <h1>Мои заявки</h1>
    <?php showFlash(); ?>

    <h2>Входящие</h2>
    <?php if (!$incoming): ?>
        <p>Входящих заявок нет.</p>
    <?php else: ?>
        <div class="grid">
            <?php foreach ($incoming as $r): ?>
                <article class="pub-card">
                    <span class="badge"><?= e($r['status']) ?></span>
                    <h3>
                        <a href="view.php?id=<?= (int)$r['offer_id'] ?>">
                            <?= e($r['offer_title']) ?>
                        </a>
                    </h3>
                    <p class="meta">
                        От: <b><?= e($r['sender_name']) ?></b> |
                        <?= e($r['created_at']) ?>
                    </p>
                    <?php if ($r['message'] !== ''): ?>
                        <p><?= e($r['message']) ?></p>
                    <?php endif; ?>

                    <?php if ($r['status'] === 'pending'): ?>
                        <div class="actions">
                            <form method="post" action="request_action.php" style="display:inline">
                                <?= csrfField() ?>
                                <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
                                <input type="hidden" name="action" value="accept">
                                <button type="submit" class="btn">Принять</button>
                            </form>
                            <form method="post" action="request_action.php" style="display:inline">
                                <?= csrfField() ?>
                                <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
                                <input type="hidden" name="action" value="reject">
                                <button type="submit" class="btn btn-danger">Отклонить</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <h2>Исходящие</h2>
    <?php if (!$outgoing): ?>
        <p>Исходящих заявок нет.</p>
    <?php else: ?>
        <div class="grid">
            <?php foreach ($outgoing as $r): ?>
                <article class="pub-card">
                    <span class="badge"><?= e($r['status']) ?></span>
                    <h3>
                        <a href="view.php?id=<?= (int)$r['offer_id'] ?>">
                            <?= e($r['offer_title']) ?>
                        </a>
                    </h3>
                    <p class="meta">
                        Кому: <b><?= e($r['receiver_name']) ?></b> |
                        <?= e($r['created_at']) ?>
                    </p>
                    <?php if ($r['message'] !== ''): ?>
                        <p><?= e($r['message']) ?></p>
                    <?php endif; ?>

                    <?php if ($r['status'] === 'pending'): ?>
                        <div class="actions">
                            <form method="post" action="request_action.php" style="display:inline">
                                <?= csrfField() ?>
                                <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
                                <input type="hidden" name="action" value="cancel">
                                <button type="submit" class="btn btn-danger">Отменить</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
