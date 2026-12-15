Модуль публикаций и заявок «Колледж.Банк»

Стек: PHP 8.2, SQLite (PDO), HTML/CSS.
Запуск: php -S localhost:8085
Открыть: http://localhost:8085/register.php
Перед запуском удалить старую БД: rm -f bank.sqlite

Файлы:
- db.php — БД: users, publications, requests
- index.php — каталог (поиск LIKE, фильтры type/category, сортировка по белому списку, сброс)
- create.php / edit.php / delete.php / view.php — CRUD публикаций
- requests.php — входящие и исходящие заявки
- request_create.php — отправка заявки (sender из сессии, receiver из публикации)
- request_action.php — Accept / Reject (получатель), Cancel (отправитель), только pending
- register.php / login.php / logout.php — авторизация
- helpers.php — e(), CSRF, flash, проверки
- style.css — стили

Защита и ограничения:
- PDO prepared statements во всех запросах
- htmlspecialchars через e() (XSS)
- CSRF-токен на всех POST-формах
- Проверка прав на сервере (автор публикации / sender / receiver)
- Запрет отклика на свою публикацию
- Запрет дубликатов заявок (проверка в PHP + UNIQUE в БД)
- Валидация sort/dir и category/type по белому списку
- Пароли: password_hash / password_verify

Примечание: время в БД хранится в UTC (CURRENT_TIMESTAMP SQLite), поэтому отображается на 7 часов меньше локального.
