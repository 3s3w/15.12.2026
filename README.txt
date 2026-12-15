Каталог публикаций «Колледж.Банк»

Стек: PHP 8.2, SQLite (PDO), HTML/CSS.
Запуск: php -S localhost:8085
Открыть: http://localhost:8085/register.php

Файлы:
- db.php — БД (users, publications)
- index.php — каталог, поиск, фильтры, сортировка
- create.php / edit.php / delete.php / view.php — CRUD публикаций
- register.php / login.php / logout.php — авторизация
- helpers.php — e(), CSRF, flash, проверки
- style.css — стили

Реализовано по заданию:
1. Карточки: title, author, category, date, type.
2. Поиск LIKE по title и content (PDO prepared).
3. Фильтры type и category (select + WHERE).
4. Сортировка created_at / title, ASC/DESC (белый список).
5. Поиск + фильтры через AND.
6. Сброс параметров — ссылка «Сбросить».
7. Защита: prepared, htmlspecialchars (e()), CSRF, валидация sort, права автора.

Категории: Кредиты, Вклады, Карты, Ипотека, Общее.
Типы: Новость, Статья, Объявление, Инструкция, Отчёт.

Запуск проекта:
cd "/home/student/Рабочий стол/Тюлькин Н.Н./14.12.2026/college_bank"
php -S localhost:8085

Открыть в браузере:
http://localhost:8085/register.php

База данных SQLite создастся автоматически: bank.sqlite
Перед первым запуском после обновления удалите старый файл bank.sqlite:
rm -f bank.sqlite
