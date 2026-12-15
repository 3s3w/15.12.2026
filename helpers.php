<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf'] ?? '') . '">';
}

function checkCsrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf'] ?? '';
        if (!hash_equals($_SESSION['csrf'] ?? '', $token)) {
            http_response_code(419);
            die('Ошибка CSRF-токена. Обновите страницу.');
        }
    }
}

function requireLogin(): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][$type] = $message;
}

function showFlash(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    foreach ($_SESSION['flash'] as $type => $msg) {
        echo '<div class="flash flash-' . e($type) . '">' . e($msg) . '</div>';
    }
    unset($_SESSION['flash']);
}

function textLength(string $value): int
{
    return preg_match_all('/./us', $value, $matches) ?: 0;
}

function truncateText(string $value, int $limit): string
{
    if (textLength($value) <= $limit) {
        return $value;
    }
    preg_match('/^.{0,' . $limit . '}/us', $value, $matches);
    return ($matches[0] ?? '') . '…';
}
