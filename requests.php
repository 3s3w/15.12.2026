<?php
require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';
requireLogin();

$userId = (int)$_SESSION['user_id'];
$stages = ['Новая', 'В работе', 'На проверке', 'Завершена'];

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

$historyStmt = $pdo->prepare(
    'SELECT rs.*, u.username
     FROM request_stages rs
     JOIN users u ON u.id = rs.user_id
     WHERE rs.request_id = ?
     ORDER BY rs.created_at DESC'
);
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
                    <span class="badge"><?= e(requestStageLabel($r)) ?></span>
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
                    <?php elseif ($r['status'] === 'accepted'): ?>
                        <form method="post" action="request_stage.php" class="filters" style="margin-top:12px">
                            <?= csrfField() ?>
                            <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
                            <select name="stage" required>
                                <?php foreach ($stages as $st): ?>
                                    <option value="<?= e($st) ?>" <?= $r['stage'] === $st ? 'selected' : '' ?>>
                                        <?= e($st) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" name="comment" placeholder="Комментарий к стадии">
                            <button type="submit" class="btn">Обновить стадию</button>
                        </form>

                        <div class="actions" style="margin-top:12px">
                            <form method="post" action="request_action.php" style="display:inline">
                                <?= csrfField() ?>
                                <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
                                <input type="hidden" name="action" value="reject_accepted">
                                <button type="submit" class="btn btn-danger">Отклонить</button>
                            </form>
                        </div>
                    <?php endif; ?>

                    <?php
                    $historyStmt->execute([(int)$r['id']]);
                    $hist = $historyStmt->fetchAll();
                    ?>
                    <?php if ($hist): ?>
                        <details style="margin-top:12px">
                            <summary>История стадий (<?= count($hist) ?>)</summary>
                            <ul>
                                <?php foreach ($hist as $h): ?>
                                    <li>
                                        <b><?= e($h['stage']) ?></b> —
                                        <?= e($h['username']) ?>,
                                        <?= e($h['created_at']) ?>
                                        <?php if ($h['comment'] !== ''): ?>: <?= e($h['comment']) ?><?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </details>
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
                    <span class="badge"><?= e(requestStageLabel($r)) ?></span>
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

                    <?php
                    $historyStmt->execute([(int)$r['id']]);
                    $hist = $historyStmt->fetchAll();
                    ?>
                    <?php if ($hist): ?>
                        <details style="margin-top:12px">
                            <summary>История стадий (<?= count($hist) ?>)</summary>
                            <ul>
                                <?php foreach ($hist as $h): ?>
                                    <li>
                                        <b><?= e($h['stage']) ?></b> —
                                        <?= e($h['username']) ?>,
                                        <?= e($h['created_at']) ?>
                                        <?php if ($h['comment'] !== ''): ?>: <?= e($h['comment']) ?><?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </details>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
