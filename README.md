# Кухни мира — Модуль Б (серверная часть)

Laravel 12 + MySQL 8. Админ-панель и REST API по заданию.

## Запуск (одна кнопка)

1. Установить и запустить **Docker Desktop**.
2. Дважды кликнуть **`start.bat`** (или в терминале: `docker compose up -d --build`).
3. Первый запуск занимает 1–3 минуты (собирается образ PHP, создаётся БД, заливаются демо-данные).
4. Откроется http://localhost:8000/admin

Остановить: `stop.bat` (или `docker compose down`).
Сбросить базу к начальному состоянию: `docker compose down -v`, затем снова `start.bat`.

## Адреса и доступы

| Что | Адрес / данные |
|---|---|
| Админ-панель | http://localhost:8000/admin — `admin@champ2026.lan` / `champ2026` |
| API | http://localhost:8000/recipe-api/ — `user@champ2026.lan` / `Champ2026` |
| Тестовая оплата | ссылка `payment_link` из ответа `POST /purchase` (карта `123456789`) |
| MySQL снаружи | `localhost:3307`, БД `kitchens`, логин `kitchens`, пароль `secret` |

На чемпионате в `.env` поменять `PAYMENT_URL=http://gzrxvgs-m5.web.lan/public/pay`
и реквизиты MySQL (`DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).

## Без Docker (OpenServer / XAMPP, PHP 8.2+ с расширениями gd, pdo_mysql)

1. В `.env` указать свои `DB_HOST=127.0.0.1`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.
2. `php artisan migrate --seed`
3. `php artisan serve --port=8000` (или направить домен на папку `public`).

Подробный разбор проекта — в файле `docs/Шпаргалка_Модуль_Б.docx`.
