<?php
require_once __DIR__ . '/../src/db.php';
$pageTitle = 'Головна — TechShop';
require_once __DIR__ . '/../src/header.php';

$pdo = db();
$counts = [
    'categories'  => $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
    'products'    => $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'customers'   => $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn(),
    'orders'      => $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'order_items' => $pdo->query('SELECT COUNT(*) FROM order_items')->fetchColumn(),
];
?>
<div class="p-4 bg-white rounded shadow-sm">
    <h1 class="h3 mb-2">Система керування БД «Магазин електроніки» (TechShop)</h1>
    <p class="text-muted mb-4">Лабораторна робота № 4 - Створення веб-форми та взаємодія з БД.</p>
    <div class="row g-3">
        <div class="col-md-4"><div class="card"><div class="card-body">
            <h5>Категорії (<?= (int)$counts['categories'] ?>)</h5>
            <p class="text-muted small">Довідник категорій товарів.</p>
            <a href="/categories/index.php" class="btn btn-primary btn-sm">Відкрити</a>
        </div></div></div>
        <div class="col-md-4"><div class="card"><div class="card-body">
            <h5>Товари (<?= (int)$counts['products'] ?>)</h5>
            <p class="text-muted small">Каталог із пошуком та обліком залишків.</p>
            <a href="/products/index.php" class="btn btn-primary btn-sm">Відкрити</a>
        </div></div></div>
        <div class="col-md-4"><div class="card"><div class="card-body">
            <h5>Клієнти (<?= (int)$counts['customers'] ?>)</h5>
            <p class="text-muted small">База покупців магазину.</p>
            <a href="/customers/index.php" class="btn btn-primary btn-sm">Відкрити</a>
        </div></div></div>
        <div class="col-md-6"><div class="card"><div class="card-body">
            <h5>Замовлення (<?= (int)$counts['orders'] ?>)</h5>
            <p class="text-muted small">Керування замовленнями та їх статусами.</p>
            <a href="/orders/index.php" class="btn btn-primary btn-sm">Відкрити</a>
        </div></div></div>
        <div class="col-md-6"><div class="card"><div class="card-body">
            <h5>Склад замовлень (<?= (int)$counts['order_items'] ?>)</h5>
            <p class="text-muted small">Позиції замовлень + транзакції складу.</p>
            <a href="/order_items/index.php" class="btn btn-primary btn-sm">Відкрити</a>
        </div></div></div>
    </div>
</div>
<?php require_once __DIR__ . '/../src/footer.php'; ?>