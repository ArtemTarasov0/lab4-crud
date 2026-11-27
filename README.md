# Лабораторна № 4. CRUD-система «Магазин електроніки» (TechShop)

Автор: Тарасов Артем, група КІ-251

## Опис

Вебзастосунок на PHP 8.3 (PDO) + MySQL 8.4 для керування товарами, категоріями, клієнтами та замовленнями магазину електроніки.

## Запуск

```bash
cp .env.example .env
docker compose up -d --build
# відкрити у браузері http://localhost:8080/
```

## Структура проєкту

```text
lab4-crud/
├── db/init/               # SQL-скрипти ініціалізації БД (01_schema.sql, 02_data.sql)
├── public/                # публічна директорія вебсервера
│   ├── categories/        # CRUD для категорій
│   ├── products/          # CRUD для товарів
│   ├── customers/         # CRUD для клієнтів
│   ├── orders/            # CRUD для замовлень
│   ├── order_items/       # CRUD для позицій замовлень
│   └── index.php          # головна сторінка
├── src/                   # спільні модулі (db.php, helpers.php, header.php, footer.php)
├── .env.example           # шаблон налаштувань підключення до БД
├── docker-compose.yml     # сервіси web (PHP + Apache) та db (MySQL 8.4)
└── Dockerfile             # збірка PHP-образу з розширенням pdo_mysql
```

## Схема бази даних

База даних `techshop` складається з 5 пов'язаних таблиць (повний SQL-скрипт у `db/init/01_schema.sql`):

- `categories (category_id, name)` – категорії товарів.
- `products (product_id, category_id, name, price, stock_quantity)` – товари; зовнішній ключ `category_id` посилається на `categories` (`ON DELETE RESTRICT`).
- `customers (customer_id, full_name, email, phone)` – клієнти магазину з унікальним полем `email`.
- `orders (order_id, customer_id, order_date, status)` – замовлення клієнтів; зовнішній ключ `customer_id` посилається на `customers` (`ON DELETE RESTRICT`).
- `order_items (order_id, product_id, quantity, unit_price)` – склад замовлень зі складеним первинним ключем `(order_id, product_id)`; зв'язок із `orders` має `ON DELETE CASCADE`, із `products` – `ON DELETE RESTRICT`.

## Реалізовано

- [x] Повний CRUD для всіх 5 таблиць (`categories`, `products`, `customers`, `orders`, `order_items`)
- [x] Пошук, фільтрація за статусом/замовленням та посторінкове виведення списків
- [x] Підготовлені запити PDO (`prepare` / `execute`), захист від XSS (`htmlspecialchars`) та CSRF-перевірка на POST-формах
- [x] Транзакції при створенні, зміні статусу та видаленні замовлень із автоматичним списанням і поверненням залишків товару (`stock_quantity`)
- [x] Обробка порушень цілісності зовнішніх ключів (`SQLSTATE 23000`) із виведенням повідомлень користувачу