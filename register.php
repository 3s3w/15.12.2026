<?php
require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $username  = strInput($_POST, 'username');
    $password  = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $password2 = is_string($_POST['password2'] ?? null) ? $_POST['password2'] : '';

    if (strlen($username) < 3 || strlen($username) > 50) {
        $errors[] = 'Логин должен быть от 3 до 50 символов.';
    }
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = 'Логин может содержать только латиницу, цифры и _.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Пароль должен быть не короче 6 символов.';
    }
    if ($password !== $password2) {
        $errors[] = 'Пароли не совпадают.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ?');
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $errors[] = 'Пользователь с таким логином уже существует.';
        }
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)');
        $stmt->execute([$username, $hash]);

        flash('success', 'Регистрация успешна. Войдите в систему.');
        header('Location: login.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Регистрация — Колледж.Банк</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
<div class="card">
    <h1>Регистрация</h1>
    <?php foreach ($errors as $err): ?>
        <div class="flash flash-error"><?= e($err) ?></div>
    <?php endforeach; ?>
    <form method="post">
        <?= csrfField() ?>
        <label>Логин
            <input type="text" name="username" value="<?= e(strInput($_POST, 'username')) ?>" required>
        </label>
        <label>Пароль
            <input type="password" name="password" required>
        </label>
        <label>Повтор пароля
            <input type="password" name="password2" required>
        </label>
        <button type="submit">Создать аккаунт</button>
    </form>
    <p><a href="login.php">Уже есть аккаунт? Войти</a></p>
</div>
</body>
</html>
