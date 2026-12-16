Модуль публикаций и заявок «Колледж.Банк»

Стек: PHP 8.2, SQLite (PDO), HTML/CSS.
Запуск: php -S localhost:8085
Открыть: http://localhost:8085/register.php
Перед запуском удалить старую БД: rm -f bank.sqlite

Стадии разработки теперь у ЗАЯВОК (не у публикаций):
- Новая
- В работе
- На проверке
- Завершена
- Отклонена

Логика:
- Отправитель (sender) создаёт заявку (status=pending).
- Получатель (receiver) Accept/Reject (только pending).
- После Accept (status=accepted) получатель может менять стадию заявки
  и оставлять комментарий (request_stage.php).
- Все смены стадии пишутся в таблицу request_stages (история).
- Отправитель может отменить только pending.

Файлы:
- db.php — users, publications, requests, request_stages
- index.php — каталог (поиск, фильтры type/category, сортировка, сброс)
- create.php / edit.php / delete.php / view.php — CRUD публикаций
- requests.php — входящие/исходящие, смена стадии и история
- request_create.php — отправка заявки
- request_action.php — Accept / Reject / Cancel
- request_stage.php — смена стадии заявки + комментарий (только receiver, accepted)
- register.php / login.php / logout.php — авторизация
- helpers.php — e(), CSRF, flash
- style.css — стили
