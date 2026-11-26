<?php
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';

$pdo = db();
$ordersList = $pdo->query('
    SELECT o.order_id, c.full_name, o.status
    FROM orders o
    JOIN customers c ON c.customer_id = o.customer_id
    ORDER BY o.order_id DESC
')->fetchAll();
$products = $pdo->query('SELECT product_id, name, price, stock_quantity FROM products ORDER BY name')->fetchAll();

$errors = [];
$orderId = (int)($_GET['order_id'] ?? 0);
$productId = 0;
$quantity = 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $orderId = (int)($_POST['order_id'] ?? 0);
    $productId = (int)($_POST['product_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 0);

    if ($orderId <= 0) {
        $errors[] = 'Оберіть замовлення.';
    }
    if ($productId <= 0) {
        $errors[] = 'Оберіть товар.';
    }
    if ($quantity <= 0) {
        $errors[] = 'Кількість має бути більшою за 0.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $ordStmt = $pdo->prepare('SELECT order_id, status FROM orders WHERE order_id = :oid FOR UPDATE');
            $ordStmt->execute([':oid' => $orderId]);
            $order = $ordStmt->fetch();
            if (!$order) {
                throw new RuntimeException('Обране замовлення не знайдено.');
            }

            $dupStmt = $pdo->prepare('SELECT 1 FROM order_items WHERE order_id = :oid AND product_id = :pid');
            $dupStmt->execute([':oid' => $orderId, ':pid' => $productId]);
            if ($dupStmt->fetch()) {
                throw new RuntimeException('Цей товар уже доданий до замовлення. Змініть його кількість через кнопку «Редагувати».');
            }

            $prodStmt = $pdo->prepare('SELECT product_id, name, price, stock_quantity FROM products WHERE product_id = :pid FOR UPDATE');
            $prodStmt->execute([':pid' => $productId]);
            $product = $prodStmt->fetch();
            if (!$product) {
                throw new RuntimeException('Обраний товар не знайдено.');
            }

            if ($order['status'] !== 'скасовано' && (int)$product['stock_quantity'] < $quantity) {
                throw new RuntimeException("Недостатньо товару «{$product['name']}» на складі (доступно: {$product['stock_quantity']} шт.).");
            }

            $insStmt = $pdo->prepare('
                INSERT INTO order_items (order_id, product_id, quantity, unit_price)
                VALUES (:oid, :pid, :qty, :price)
            ');
            $insStmt->execute([
                ':oid'   => $orderId,
                ':pid'   => $productId,
                ':qty'   => $quantity,
                ':price' => $product['price'],
            ]);

            if ($order['status'] !== 'скасовано') {
                $updStock = $pdo->prepare('UPDATE products SET stock_quantity = stock_quantity - :qty WHERE product_id = :pid');
                $updStock->execute([':qty' => $quantity, ':pid' => $productId]);
            }

            $pdo->commit();
            flash('success', "Товар додано до замовлення #$orderId.");
            redirect('/order_items/index.php?order_id=' . $orderId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Помилка транзакції під час додавання позиції.';
        }
    }
}

$pageTitle = 'Додати позицію замовлення — TechShop';
require_once __DIR__ . '/../../src/header.php';
?>

<h1 class="h3 mb-3">Додати товар до замовлення</h1>

<?php if ($errors): ?>
    <div class="alert alert-danger" style="max-width: 650px;">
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
        <label class="form-label">Замовлення *</label>
        <select name="order_id" class="form-select" required>
            <option value="">-- Оберіть замовлення --</option>
            <?php foreach ($ordersList as $ord): ?>
                <option value="<?= (int)$ord['order_id'] ?>" <?= $orderId === (int)$ord['order_id'] ? 'selected' : '' ?>>
                    Замовлення #<?= (int)$ord['order_id'] ?> — <?= h($ord['full_name']) ?> (<?= h($ord['status']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label">Товар *</label>
        <select name="product_id" class="form-select" required>
            <option value="">-- Оберіть товар --</option>
            <?php foreach ($products as $p): ?>
                <option value="<?= (int)$p['product_id'] ?>" <?= $productId === (int)$p['product_id'] ? 'selected' : '' ?>>
                    <?= h($p['name']) ?> — <?= number_format((float)$p['price'], 2, '.', ' ') ?> грн (на складі: <?= (int)$p['stock_quantity'] ?> шт.)
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label">Кількість *</label>
        <input type="number" name="quantity" class="form-control" min="1" required value="<?= (int)$quantity ?>">
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Додати позицію</button>
        <a href="/order_items/index.php<?= $orderId > 0 ? '?order_id=' . $orderId : '' ?>" class="btn btn-outline-secondary">Скасувати</a>
    </div>
</form>

<?php require_once __DIR__ . '/../../src/footer.php'; ?>