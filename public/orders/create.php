<?php
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';

$pdo = db();
$statuses = ['нове', 'в обробці', 'відправлено', 'виконано', 'скасовано'];

$customers = $pdo->query('SELECT customer_id, full_name, email FROM customers ORDER BY full_name')->fetchAll();
$products = $pdo->query('SELECT product_id, name, price, stock_quantity FROM products WHERE stock_quantity > 0 ORDER BY name')->fetchAll();

$errors = [];
$customerId = 0;
$status = 'нове';
$productId = 0;
$quantity = 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $customerId = (int)($_POST['customer_id'] ?? 0);
    $status = $_POST['status'] ?? 'нове';
    $productId = (int)($_POST['product_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 0);

    if ($customerId <= 0) {
        $errors[] = 'Оберіть клієнта.';
    }
    if (!in_array($status, $statuses, true)) {
        $errors[] = 'Обрано недопустимий статус замовлення.';
    }
    if ($productId <= 0) {
        $errors[] = 'Оберіть товар для першої позиції замовлення.';
    }
    if ($quantity <= 0) {
        $errors[] = 'Кількість товару має бути більшою за 0.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $prodStmt = $pdo->prepare('SELECT product_id, name, price, stock_quantity FROM products WHERE product_id = :pid FOR UPDATE');
            $prodStmt->execute([':pid' => $productId]);
            $product = $prodStmt->fetch();

            if (!$product) {
                throw new RuntimeException('Обраний товар не знайдено.');
            }
            if ($status !== 'скасовано' && (int)$product['stock_quantity'] < $quantity) {
                throw new RuntimeException("Недостатньо товару «{$product['name']}» на складі (доступно: {$product['stock_quantity']} шт.).");
            }

            $orderStmt = $pdo->prepare('INSERT INTO orders (customer_id, status) VALUES (:cid, :status)');
            $orderStmt->execute([
                ':cid'    => $customerId,
                ':status' => $status,
            ]);
            $orderId = (int)$pdo->lastInsertId();

            $itemStmt = $pdo->prepare('
                INSERT INTO order_items (order_id, product_id, quantity, unit_price)
                VALUES (:oid, :pid, :qty, :price)
            ');
            $itemStmt->execute([
                ':oid'   => $orderId,
                ':pid'   => $productId,
                ':qty'   => $quantity,
                ':price' => $product['price'],
            ]);

            if ($status !== 'скасовано') {
                $stockStmt = $pdo->prepare('UPDATE products SET stock_quantity = stock_quantity - :qty WHERE product_id = :pid');
                $stockStmt->execute([
                    ':qty' => $quantity,
                    ':pid' => $productId,
                ]);
            }

            $pdo->commit();
            flash('success', "Замовлення #$orderId успішно створено (транзакція виконана).");
            redirect('/order_items/index.php?order_id=' . $orderId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Помилка транзакції під час створення замовлення.';
        }
    }
}

$pageTitle = 'Оформлення замовлення — TechShop';
require_once __DIR__ . '/../../src/header.php';
?>

<h1 class="h3 mb-3">Оформити нове замовлення</h1>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $err): ?>
                <li><?= h($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" class="card card-body shadow-sm" style="max-width: 650px;">
    <?= csrf_field() ?>

    <div class="mb-3">
        <label class="form-label">Клієнт *</label>
        <select name="customer_id" class="form-select" required>
            <option value="">-- Оберіть клієнта --</option>
            <?php foreach ($customers as $c): ?>
                <option value="<?= (int)$c['customer_id'] ?>" <?= $customerId === (int)$c['customer_id'] ? 'selected' : '' ?>>
                    <?= h($c['full_name']) ?> (<?= h($c['email']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label">Статус замовлення *</label>
        <select name="status" class="form-select" required>
            <?php foreach ($statuses as $st): ?>
                <option value="<?= h($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= h($st) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <hr>
    <h2 class="h6 text-muted mb-3">Перша позиція замовлення (інші можна додати у складі замовлення)</h2>

    <div class="mb-3">
        <label class="form-label">Товар *</label>
        <select name="product_id" class="form-select" required>
            <option value="">-- Оберіть товар --</option>
            <?php foreach ($products as $p): ?>
                <option value="<?= (int)$p['product_id'] ?>" <?= $productId === (int)$p['product_id'] ? 'selected' : '' ?>>
                    <?= h($p['name']) ?> — <?= number_format((float)$p['price'], 2, '.', ' ') ?> грн (залишок: <?= (int)$p['stock_quantity'] ?> шт.)
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label">Кількість *</label>
        <input type="number" name="quantity" class="form-control" min="1" required value="<?= (int)$quantity ?>">
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Створити замовлення</button>
        <a href="/orders/index.php" class="btn btn-outline-secondary">Скасувати</a>
    </div>
</form>

<?php require_once __DIR__ . '/../../src/footer.php'; ?>