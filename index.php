<?php
require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';

$search   = strInput($_GET, 'q');
$category = strInput($_GET, 'category');
$type     = strInput($_GET, 'type');
$sort     = strInput($_GET, 'sort', 'created_at');
$dir      = strtoupper(strInput($_GET, 'dir', 'DESC'));

$categories = ['Кредиты', 'Вклады', 'Карты', 'Ипотека', 'Общее'];
$types      = ['Новость', 'Статья', 'Объявление', 'Инструкция', 'Отчёт'];

$sortMap = [
    'created_at' => 'p.created_at',
    'title'      => 'p.title',
];
if (!isset($sortMap[$sort])) {
    $sort = 'created_at';
}
if (!in_array($dir, ['ASC', 'DESC'], true)) {
    $dir = 'DESC';
}
$orderBy = $sortMap[$sort] . ' ' . $dir;

$where = ' WHERE 1=1';
$params = [];

if ($search !== '') {
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
    $where .= " AND (p.title LIKE ? ESCAPE '\\' OR p.content LIKE ? ESCAPE '\\')";
    $params[] = $like;
    $params[] = $like;
}
if ($category !== '' && in_array($category, $categories, true)) {
    $where .= ' AND p.category = ?';
    $params[] = $category;
}
if ($type !== '' && in_array($type, $types, true)) {
    $where .= ' AND p.type = ?';
    $params[] = $type;
}

// Подсчёт общего количества записей для пагинации
$countSql = 'SELECT COUNT(*)
             FROM publications p
             JOIN users u ON u.id = p.author_id' . $where;
$cntStmt = $pdo->prepare($countSql);
$cntStmt->execute($params);
$total = (int)$cntStmt->fetchColumn();

$perPage = 10;
$totalPages = max(1, (int)ceil($total / $perPage));
$page = max(1, (int)($_GET['page'] ?? 1));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$sql = 'SELECT p.*, u.username AS author_name
        FROM publications p
        JOIN users u ON u.id = p.author_id'
        . $where
        . ' ORDER BY ' . $orderBy
        . ' LIMIT ' . $perPage . ' OFFSET ' . $offset;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$publications = $stmt->fetchAll();

$myRequests = [];
if (!empty($_SESSION['user_id'])) {
    $uid = (int)$_SESSION['user_id'];
    $rq = $pdo->prepare(
        'SELECT offer_id, status, stage
         FROM requests
         WHERE sender_id = ? OR receiver_id = ?'
    );
    $rq->execute([$uid, $uid]);
    foreach ($rq->fetchAll() as $row) {
        $myRequests[(int)$row['offer_id']] = $row;
    }
}

function displayStage(array $req): string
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
    <title>Каталог публикаций — Колледж.Банк</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
    <strong>Колледж.Банк — Модуль публикаций</strong>
    <div>
        <?php if (!empty($_SESSION['user_id'])): ?>
            Пользователь: <b><?= e($_SESSION['username']) ?></b> |
            <a href="create.php">+ Новая публикация</a> |
            <a href="requests.php">Заявки</a> |
            <a href="logout.php">Выход</a>
        <?php else: ?>
            <a href="login.php">Вход</a> |
            <a href="register.php">Регистрация</a>
        <?php endif; ?>
    </div>
</header>

<main class="container">
    <h1>Каталог публикаций</h1>
    <?php showFlash(); ?>

    <form method="get" class="filters">
        <input type="text" name="q" placeholder="Поиск по названию/тексту" value="<?= e($search) ?>">

        <select name="type">
            <option value="">Все типы</option>
            <?php foreach ($types as $t): ?>
                <option value="<?= e($t) ?>" <?= $type === $t ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
        </select>

        <select name="category">
            <option value="">Все категории</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
            <?php endforeach; ?>
        </select>

        <select name="sort">
            <option value="created_at" <?= $sort === 'created_at' ? 'selected' : '' ?>>По дате</option>
            <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>По названию</option>
        </select>

        <select name="dir">
            <option value="DESC" <?= $dir === 'DESC' ? 'selected' : '' ?>>Убывание</option>
            <option value="ASC" <?= $dir === 'ASC' ? 'selected' : '' ?>>Возрастание</option>
        </select>

        <button type="submit">Найти</button>
        <a href="index.php">Сбросить</a>
    </form>

    <?php if (!$publications): ?>
        <p>Публикаций не найдено.</p>
    <?php endif; ?>

    <div class="grid">
        <?php foreach ($publications as $pub): ?>
            <?php $reqInfo = $myRequests[(int)$pub['id']] ?? null; ?>
            <article class="pub-card">
                <span class="badge"><?= e($pub['type']) ?> · <?= e($pub['category']) ?></span>
                <?php if ($reqInfo): ?>
                    <span class="badge"><?= e(requestStageLabel($reqInfo)) ?></span>
                <?php endif; ?>
                <h2><a href="view.php?id=<?= (int)$pub['id'] ?>"><?= e($pub['title']) ?></a></h2>
                <p class="meta">
                    Автор: <?= e($pub['author_name']) ?> |
                    <?= e($pub['created_at']) ?>
                </p>
                <p><?= e(truncateText($pub['content'], 140)) ?></p>
                <a class="btn" href="view.php?id=<?= (int)$pub['id'] ?>">Читать полностью</a>
            </article>
        <?php endforeach; ?>
        </div>

    <?php if ($totalPages > 1): ?>
        <nav class="pagination" style="margin-top:24px; display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
            <?php
            $queryBase = array_filter([
                'q'        => $search,
                'type'     => $type,
                'category' => $category,
                'sort'     => $sort,
                'dir'      => $dir,
            ], static fn($v) => $v !== '' && $v !== null);
            ?>
            <?php if ($page > 1): ?>
                <a class="btn" href="?<?= e(http_build_query(array_merge($queryBase, ['page' => $page - 1]))) ?>">← Назад</a>
            <?php endif; ?>

            <span class="meta">Страница <?= $page ?> из <?= $totalPages ?> (всего: <?= $total ?>)</span>

            <?php if ($page < $totalPages): ?>
                <a class="btn" href="?<?= e(http_build_query(array_merge($queryBase, ['page' => $page + 1]))) ?>">Вперёд →</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</main>
</body>
</html>
