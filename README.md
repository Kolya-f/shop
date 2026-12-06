# Інтернет-магазин «Домівка» (PHP + SQLite + Bootstrap)

## Запуск
Потрібен PHP 8.1+ з увімкненим розширенням `pdo_sqlite` (у XAMPP воно є за замовчуванням).

    cd shop
    php -S localhost:8000

Відкрити http://localhost:8000. База `data/shop.sqlite` створюється автоматично
з готовим деревом категорій (3 рівні) і кількома товарами.
Щоб скинути дані, видаліть файл `data/shop.sqlite`.

## Структура
- `lib.php` — підключення до БД, схема, дерево категорій, шаблон сторінки
- `index.php` — каталог, фільтр по дереву категорій, пошук
- `product_form.php` — додавання і редагування товару
- `product_delete.php` — видалення товару
- `categories.php` — додавання, перейменування і видалення категорій

## Таблиці
- `categories(id, name, parent_id)` — `parent_id` посилається на цю ж таблицю, тож рівнів може бути скільки завгодно
- `products(id, name, description, price, quantity, color, category_id)`
