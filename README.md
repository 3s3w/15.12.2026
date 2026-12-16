## Модуль публикаций и заявок «Колледж.Банк»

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

# Отчёт по практическому заданию: аудит «Колледж.Банк»

**Выполнил:** Лунин И.Т. и Тюлькин Н.Н. ИСП34
**Объект аудита:** Модуль публикаций и заявок «Колледж.Банк»  
**Стек:** PHP 8.2, SQLite (PDO), HTML/CSS  
**Аудируемые файлы:** `config.php`, `db.php`, `helpers.php`, `index.php`, `view.php`, `create.php`, `edit.php`, `delete.php`, `register.php`, `login.php`, `logout.php`, `requests.php`, `request_create.php`, `request_action.php`, `request_stage.php`, `stage_update.php`, `style.css`

---

## 1. Функциональные сценарии всех модулей

| Модуль | Реализованные сценарии | Результат аудита |
|---|---|---|
| Аутентификация (`register.php`, `login.php`, `logout.php`) | Регистрация с валидацией, `password_hash()`, вход `password_verify()` + `session_regenerate_id(true)`, выход с очисткой сессии и cookie | Работает |
| Каталог публикаций (`index.php`) | Поиск по `title`/`content`, фильтры `type`/`category`, сортировка `created_at`/`title`, `ASC`/`DESC`, сброс, бейджи заявок | Работает, но нет пагинации |
| CRUD публикаций (`create.php`, `view.php`, `edit.php`, `delete.php`) | Создание, просмотр, редактирование и удаление только автором; удаление только POST | Работает |
| Заявки (`view.php`, `request_create.php`, `request_action.php`, `requests.php`) | Отправка (`pending`), запрет своей публикации и дубликатов, `accept`/`reject`, `cancel`, `reject_accepted` | Работает |
| Стадии заявок (`request_stage.php`, `requests.php`) | Смена стадии получателем только для `accepted`: `Новая`, `В работе`, `На проверке`, `Завершена`; запись в `request_stages` | Работает |
| Устаревший `stage_update.php` | Попытка обновить `publications.stage` | **Дефект:** колонки `stage` нет в БД (`db.php`), логика перенесена в заявки (`README.txt`) |

---

## 2. Негативные и граничные тесты форм

- **Регистрация (`register.php`):** логин 3–50 символов, regex `/^[a-zA-Z0-9_]+$/`, пароль ≥ 6, `password === password2`, проверка уникальности логина.
- **Публикации (`create.php`, `edit.php`):** `title` 5–200 символов (`textLength()`), `category` и `type` — строгий whitelist, `content` ≥ 20 символов.
- **Заявки (`request_create.php`, `request_stage.php`):** `offer_id`/`request_id` → `int`, 404 при отсутствии; `stage` — whitelist из 4 стадий; у `message` и `comment` нет лимита длины.
- **Удаление (`delete.php`):** не-POST → `405 Method Not Allowed`.
- **Поиск (`index.php`):** `%` и `_` в `LIKE` не экранируются (wildcard-инъекция, не SQLi).

---

## 3. Проверка SQL-инъекций и XSS

**SQLi:** все запросы идут через PDO `prepare`/`execute`, `PDO::ATTR_EMULATE_PREPARES => false`. Сортировка защищена whitelist-массивами `$sortMap` и `['ASC','DESC']`. Инъекции через `q`, `category`, `type`, `sort`, `dir`, `id`, `offer_id`, `request_id`, `stage` невозможны.

**XSS:** весь вывод экранируется через `e()` (`htmlspecialchars(..., ENT_QUOTES + ENT_SUBSTITUTE, 'UTF-8')`). В `view.php` — `nl2br(e(...))`. Stored/Reflected XSS не воспроизводятся.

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
| `stage_update.php` | Проверка автора есть, но запрос падает из-за отсутствия `publications.stage` | Дефект схемы |

---

## 5. CSRF-токен на критичных формах

- Генерация: `bin2hex(random_bytes(32))` в `config.php`; cookie `httponly => true`, `samesite => 'Lax'`.
- Проверка: `hash_equals($_SESSION['csrf'] ?? '', $token)`, при ошибке HTTP `419`.
- Поле: `csrfField()`.
- Есть во всех критичных POST-формах: `register.php`, `login.php`, `create.php`, `edit.php`, `delete.php`, `request_create.php`, `request_action.php`, `request_stage.php`, `requests.php`, `view.php`.

---

## 6. Индексы и пагинация каталога

**Недостатки:**
1. В `index.php` нет пагинации — `fetchAll()` выгружает все записи.
2. В `db.php` нет индексов по `publications`, `requests`, `request_stages`.

**Рекомендуемые индексы:**

```sql
CREATE INDEX IF NOT EXISTS idx_publications_created_at ON publications(created_at DESC);
CREATE INDEX IF NOT EXISTS idx_publications_cat_type ON publications(category, type);
CREATE INDEX IF NOT EXISTS idx_publications_author ON publications(author_id);
CREATE INDEX IF NOT EXISTS idx_requests_offer_sender ON requests(offer_id, sender_id);
CREATE INDEX IF NOT EXISTS idx_requests_receiver ON requests(receiver_id);
CREATE INDEX IF NOT EXISTS idx_requests_sender ON requests(sender_id);
CREATE INDEX IF NOT EXISTS idx_request_stages_request ON request_stages(request_id);
```

**Рекомендуемая пагинация в `index.php`:**

```php
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$countSql = preg_replace('/^SELECT .*? FROM/s', 'SELECT COUNT(*) FROM', $sql);
$countSql = preg_replace('/ ORDER BY .*$/s', '', $countSql);
$cntStmt = $pdo->prepare($countSql);
$cntStmt->execute($params);
$total = (int)$cntStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));

$sql .= ' LIMIT ' . $perPage . ' OFFSET ' . $offset;
```

---

## 7. Тест-кейсы (18 шт.)

| ID | Пункт | Название | Входные данные / Шаги | Ожидаемый результат | Статус |
|---|---|---|---|---|---|
| TC-01 | Auth 1, 2 | Успешная регистрация | `student_01` / `Secret123` / `Secret123` | Создан пользователь, редирект на `login.php` | Pass |
| TC-02 | Auth 2 | Граничные значения | `ab`; `a`×51; `user-1`; `12345`; пароли не совпадают | Ошибки валидации, запись не создана | Pass |
| TC-03 | Auth 2, 3 | SQLi в форме входа | `' OR '1'='1' --` / `x` | «Неверный логин или пароль» | Pass |
| TC-04 | Pub 1, 2 | Границы полей публикации | `title` 4; `title` 200 + `content` 20; `content` 19 | Валидация `textLength()`, редирект на `view.php` | Pass |
| TC-05 | Pub 2, 3 | Подмена category/type | `category=Хакеры`, `type=Вирус` | Ошибка whitelist, запись не создана | Pass |
| TC-06 | Pub 3 | Stored XSS | `<script>alert(1)</script>Заголовок`, `<img src=x onerror=alert(1)>` | Теги экранированы на `index.php` и `view.php` | Pass |
| TC-07 | Pub 4 | IDOR edit/delete | Пользователь B → `edit.php?id=1`, `delete.php` | HTTP 403 | Pass |
| TC-08 | Pub 5 | GET delete и нет CSRF | GET `delete.php?id=1`; POST без `csrf` | 405; 419 | Pass |
| TC-09 | Catalog 1, 3 | SQLi в поиске и sort | `q=' UNION SELECT 1--`, `sort=evil`, `dir=UP` | SQL-ошибки нет; сброс на `created_at`/`DESC` | Pass |
| TC-10 | Catalog 6 | Пагинация и индексы | 25 публикаций, `EXPLAIN QUERY PLAN` | Постраничный вывод и индексы | **Fail (DEF-01, DEF-02)** |
| TC-11 | Req 1, 4 | Своя публикация и дубликат | Автор → свой `offer`; повтор заявки | Запрет с flash-сообщением | Pass |
| TC-12 | Req 4 | Подмена sender/receiver | POST `sender_id=1&receiver_id=1` | Игнорируются, берутся из сессии/БД | Pass |
| TC-13 | Req 4 | IDOR accept/reject/cancel | Отправитель `accept`; получатель `cancel` | HTTP 403 | Pass |
| TC-14 | Req 1, 4 | Смена стадии и история | Получатель меняет на «В работе»; отправитель пытается | Успех + `request_stages`; отправителю 403 | Pass |
| TC-15 | Req 1, 4 | `reject_accepted` | Отклонить `accepted`, затем сменить стадию | `rejected`/`Отклонена` + история; смена запрещена | Pass |
| TC-16 | Req 3 | XSS в message/comment | `<svg/onload=alert(1)>` | Экранировано через `e()` | Pass |
| TC-17 | Req 5 | CSRF на заявках | POST без токена / с чужим токеном | HTTP 419 | Pass |
| TC-18 | Schema 1 | `stage_update.php` | POST `stage=Разработка` | `PDOException` (нет колонки `stage`) | **Fail (DEF-03)** |

---

## 8. Реестр дефектов и рекомендации

| ID | Критичность | Описание | Файл | Рекомендация |
|---|---|---|---|---|
| DEF-01 | Высокая (п. 6) | Нет пагинации каталога | `index.php` | Добавить `COUNT(*)` и `LIMIT/OFFSET` |
| DEF-02 | Средняя (п. 6) | Нет индексов для фильтров, сортировки и FK | `db.php` | Добавить `CREATE INDEX` |
| DEF-03 | Высокая | `stage_update.php` обращается к несуществующей `publications.stage` | `stage_update.php` | Удалить устаревший файл |
| DEF-04 | Низкая | Опечатка `'Отклонено'` вместо `'Отклонена'` | `index.php`, `view.php` | Исправить на `'Отклонена'` |
| DEF-05 | Низкая | Нет лимита `message`/`comment`; не экранируются `%` и `_` в `LIKE` | `request_create.php`, `request_stage.php`, `index.php` | Ввести лимит 1000 символов и экранирование `%`/`_` |

---

## Итоговое заключение

- **Пункты 1–5:** реализованы корректно (PDO prepared statements, `e()`, проверка владельца `author_id`/`sender_id`/`receiver_id`, CSRF через `hash_equals`).
- **Пункт 6:** требуется доработка — пагинация в `index.php` и индексы в `db.php`.
- **Пункт 7:** оформлено 18 тест-кейсов (требование ≥ 15 выполнено).
