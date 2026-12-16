## Модуль публикаций и заявок «Колледж.Банк»

Стек: PHP 8.2, SQLite (PDO), HTML/CSS.  
Запуск: `php -S localhost:8085`  
Открыть: `http://localhost:8085/register.php`  
Перед запуском удалить старую БД: `rm -f bank.sqlite`

Стадии разработки теперь у ЗАЯВОК (не у публикаций):
- Новая
- В работе
- На проверке
- Завершена
- Отклонена
- Отменена

Логика:
- Отправитель (sender) создаёт заявку (`status=pending`).
- Получатель (receiver) Accept/Reject только для `pending`.
- После Accept (`status=accepted`) получатель может менять стадию заявки и оставлять комментарий (`request_stage.php`).
- Все смены стадии пишутся в таблицу `request_stages` (история).
- Отправитель может отменить только `pending`.
- Все действия с заявками выполняются в транзакциях с записью истории.

Файлы:
- `db.php` — `users`, `publications`, `requests`, `request_stages` + индексы
- `index.php` — каталог: поиск, фильтры `type`/`category`, сортировка, сброс, пагинация
- `create.php` / `edit.php` / `delete.php` / `view.php` — CRUD публикаций
- `requests.php` — входящие/исходящие, смена стадии и история
- `request_create.php` — отправка заявки
- `request_action.php` — Accept / Reject / Cancel / Reject accepted
- `request_stage.php` — смена стадии заявки + комментарий (только receiver, accepted)
- `register.php` / `login.php` / `logout.php` — авторизация
- `helpers.php` — `e()`, CSRF, flash, `strInput()`, `requestStageLabel()`
- `style.css` — стили

---

# Отчёт по практическому заданию: аудит «Колледж.Банк»

**Выполнил:** Лунин И.Т. и Тюлькин Н.Н. ИСП34  
**Объект аудита:** Модуль публикаций и заявок «Колледж.Банк»  
**Стек:** PHP 8.2, SQLite (PDO), HTML/CSS  
**Аудируемые файлы:** `config.php`, `db.php`, `helpers.php`, `index.php`, `view.php`, `create.php`, `edit.php`, `delete.php`, `register.php`, `login.php`, `logout.php`, `requests.php`, `request_create.php`, `request_action.php`, `request_stage.php`, `style.css`

---

## 1. Функциональные сценарии всех модулей

| Модуль | Реализованные сценарии | Результат аудита |
|---|---|---|
| Аутентификация (`register.php`, `login.php`, `logout.php`) | Регистрация с валидацией, `password_hash()`, вход `password_verify()` + `session_regenerate_id(true)`, выход с очисткой сессии и cookie | Работает |
| Каталог публикаций (`index.php`) | Поиск по `title`/`content`, фильтры `type`/`category`, сортировка `created_at`/`title`, `ASC`/`DESC`, сброс, бейджи заявок, пагинация (10 на страницу) | Работает |
| CRUD публикаций (`create.php`, `view.php`, `edit.php`, `delete.php`) | Создание, просмотр, редактирование и удаление только автором; удаление только POST | Работает |
| Заявки (`view.php`, `request_create.php`, `request_action.php`, `requests.php`) | Отправка (`pending`), запрет своей публикации и дубликатов, `accept`/`reject`, `cancel`, `reject_accepted`, запись истории в транзакциях | Работает |
| Стадии заявок (`request_stage.php`, `requests.php`) | Смена стадии получателем только для `accepted`: `Новая`, `В работе`, `На проверке`, `Завершена`; запись в `request_stages` | Работает |

---

## 2. Негативные и граничные тесты форм

- **Регистрация (`register.php`):** логин 3–50 символов, regex `/^[a-zA-Z0-9_]+$/`, пароль ≥ 6, `password === password2`, проверка уникальности логина.
- **Публикации (`create.php`, `edit.php`):** `title` 5–200 символов (`textLength()`), `category` и `type` — строгий whitelist, `content` 20–20000 символов.
- **Заявки (`request_create.php`, `request_stage.php`):** `offer_id`/`request_id` → `int`, 404 при отсутствии; `stage` — whitelist из 4 стадий; `message` и `comment` ограничены 1000 символов.
- **Удаление (`delete.php`):** не-POST → `405 Method Not Allowed`.
- **Поиск (`index.php`):** `%` и `_` экранируются для `LIKE` с `ESCAPE '\'`.
- **Пагинация (`index.php`):** `page` приводится к `int`, ограничивается диапазоном `1..$totalPages`.
- **Массивные входы:** `strInput()` и проверки `is_string()` не допускают `TypeError` при передаче `field[]=value`.

---

## 3. Проверка SQL-инъекций и XSS

**SQLi:** все запросы идут через PDO `prepare`/`execute`, `PDO::ATTR_EMULATE_PREPARES => false`. Сортировка защищена whitelist-массивами `$sortMap` и `['ASC','DESC']`. `LIMIT`/`OFFSET` подставляются только как целые числа, полученные из `(int)`. Инъекции через `q`, `category`, `type`, `sort`, `dir`, `page`, `id`, `offer_id`, `request_id`, `stage` невозможны.

**XSS:** весь вывод экранируется через `e()` (`htmlspecialchars(..., ENT_QUOTES + ENT_SUBSTITUTE, 'UTF-8')`). В `view.php` — `nl2br(e(...))`. Ссылки пагинации формируются через `http_build_query()` и выводятся через `e()`. Stored/Reflected XSS не воспроизводятся.

---

## 4. Контроль доступа (чужие offer/request)

| Объект | Проверка в коде | Результат |
|---|---|---|
| `edit.php?id=X` | `author_id !== $_SESSION['user_id']` → 403 | Защищено |
| `delete.php` | Проверка `author_id` + `DELETE WHERE id=? AND author_id=?` | Защищено |
| `request_create.php` | Запрет своей публикации; `receiver_id` из БД, `sender_id` из сессии | Защищено |
| `request_action.php` (`accept`/`reject`/`reject_accepted`) | `receiver_id !== userId` → 403 | Защищено |
| `request_action.php` (`cancel`) | `sender_id !== userId` → 403 | Защищено |
| `request_stage.php` | `receiver_id` + `status === 'accepted'` | Защищено |

---

## 5. CSRF-токен на критичных формах

- Генерация: `bin2hex(random_bytes(32))` в `config.php`; cookie `httponly => true`, `samesite => 'Lax'`, `secure` при HTTPS.
- Проверка: `hash_equals($_SESSION['csrf'] ?? '', $token)`, при ошибке HTTP `419`; токен проверяется только как строка.
- Поле: `csrfField()`.
- Токен перегенерируется после успешного входа.
- Присутствует во всех критичных POST-формах: `register.php`, `login.php`, `create.php`, `edit.php`, `delete.php`, `request_create.php`, `request_action.php`, `request_stage.php`, `requests.php`, `view.php`.

---

## 6. Индексы и пагинация каталога

**Индексы в `db.php`:**
```sql
CREATE INDEX IF NOT EXISTS idx_publications_created_at ON publications(created_at DESC);
CREATE INDEX IF NOT EXISTS idx_publications_cat_type ON publications(category, type);
CREATE INDEX IF NOT EXISTS idx_publications_author ON publications(author_id);
CREATE INDEX IF NOT EXISTS idx_requests_offer_sender ON requests(offer_id, sender_id);
CREATE INDEX IF NOT EXISTS idx_requests_receiver ON requests(receiver_id);
CREATE INDEX IF NOT EXISTS idx_requests_sender ON requests(sender_id);
CREATE INDEX IF NOT EXISTS idx_request_stages_request ON request_stages(request_id);
```

**Пагинация в `index.php`:**
- отдельный запрос `SELECT COUNT(*) ... JOIN users ... WHERE ...` для подсчёта общего числа записей;
- `$perPage = 10`, `$page = max(1, (int)($_GET['page'] ?? 1))`, ограничение `$page <= $totalPages`, `$offset = ($page - 1) * $perPage`;
- основной запрос дополнен `LIMIT $perPage OFFSET $offset` (целые числа из `(int)`);
- блок `<nav class="pagination">` с кнопками «← Назад» / «Вперёд →» и текстом «Страница X из Y (всего: N)»; фильтры сохраняются через `http_build_query()` и экранируются `e()`.

---

## 7. Тест-кейсы (18 шт.)

| ID | Пункт | Название | Входные данные / Шаги | Ожидаемый результат | Статус |
|---|---|---|---|---|---|
| TC-01 | Auth 1, 2 | Успешная регистрация | `student_01` / `Secret123` / `Secret123` | Создан пользователь, редирект на `login.php` | Pass |
| TC-02 | Auth 2 | Граничные значения | `ab`; `a`×51; `user-1`; `12345`; пароли не совпадают | Ошибки валидации, запись не создана | Pass |
| TC-03 | Auth 2, 3 | SQLi в форме входа | `' OR '1'='1' --` / `x` | «Неверный логин или пароль» | Pass |
| TC-04 | Pub 1, 2 | Границы полей публикации | `title` 4; `title` 200 + `content` 20; `content` 19; `content` 20001 | Валидация `textLength()`, редирект на `view.php` | Pass |
| TC-05 | Pub 2, 3 | Подмена category/type | `category=Хакеры`, `type=Вирус` | Ошибка whitelist, запись не создана | Pass |
| TC-06 | Pub 3 | Stored XSS | `<script>alert(1)</script>Заголовок`, `<img src=x onerror=alert(1)>` | Теги экранированы на `index.php` и `view.php` | Pass |
| TC-07 | Pub 4 | IDOR edit/delete | Пользователь B → `edit.php?id=1`, `delete.php` | HTTP 403 | Pass |
| TC-08 | Pub 5 | GET delete и нет CSRF | GET `delete.php?id=1`; POST без `csrf` | 405; 419 | Pass |
| TC-09 | Catalog 1, 3 | SQLi в поиске и sort | `q=' UNION SELECT 1--`, `sort=evil`, `dir=UP` | SQL-ошибки нет; сброс на `created_at`/`DESC` | Pass |
| TC-10 | Catalog 6 | Пагинация и индексы | 25 публикаций, переход по страницам, `EXPLAIN QUERY PLAN` | Постраничный вывод (10/стр.), использование индексов | Pass |
| TC-11 | Req 1, 4 | Своя публикация и дубликат | Автор → свой `offer`; повтор заявки | Запрет с flash-сообщением | Pass |
| TC-12 | Req 4 | Подмена sender/receiver | POST `sender_id=1&receiver_id=1` | Игнорируются, берутся из сессии/БД | Pass |
| TC-13 | Req 4 | IDOR accept/reject/cancel | Отправитель `accept`; получатель `cancel` | HTTP 403 | Pass |
| TC-14 | Req 1, 4 | Смена стадии и история | Получатель меняет на «В работе»; отправитель пытается | Успех + `request_stages`; отправителю 403 | Pass |
| TC-15 | Req 1, 4 | `reject_accepted` | Отклонить `accepted`, затем сменить стадию | `rejected`/`Отклонена` + история; смена запрещена | Pass |
| TC-16 | Req 3 | XSS в message/comment | `<svg/onload=alert(1)>` | Экранировано через `e()` | Pass |
| TC-17 | Req 5 | CSRF на заявках | POST без токена / с чужим токеном | HTTP 419 | Pass |
| TC-18 | Input 2 | Массивные входы | `username[]=x`, `csrf[]=x`, `title[]=x`, `content[]=x` | Нет `TypeError`/HTTP 500; валидация или 419 | Pass |

---

## 8. Реестр дефектов

По результатам аудита открытых дефектов не выявлено.

---

## Итоговое заключение

- **Пункты 1–5:** реализованы корректно — PDO prepared statements, экранирование `e()`, проверка владельца `author_id`/`sender_id`/`receiver_id`, CSRF через `hash_equals`, транзакции и история заявок.
- **Пункт 6:** каталог использует пагинацию по 10 записей и индексы для фильтрации, сортировки и JOIN-запросов.
- **Пункт 7:** оформлено 18 тест-кейсов (требование ≥ 15 выполнено), все — Pass.
- **Открытых дефектов нет.**
