<?php
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';

$pdo = db();
$orderId = (int)($_GET['order_id'] ?? 0);
$productId = (int)($_GET['product_id'] ?? 0);

$stmt = $pdo->prepare('
    SELECT oi.*, p.name AS product_name, p.stock_quantity, o.status AS order_status
    FROM order_items oi
    JOIN products p ON p.product_id = oi.product_id
    JOIN orders o ON o.order_id = oi.order_id
    WHERE oi.order_id = :oid AND oi.product_id = :pid
');
$stmt->execute([':oid' => $orderId, ':pid' => $productId]);
$item = $stmt->fetch();

if (!$item) {
    flash('error', 'Позицію замовлення не знайдено.');
    redirect('/order_items/index.php');
}

$errors = [];
$quantity = (int)$item['quantity'];
$unitPrice = (string)$item['unit_price'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $quantity = (int)($_POST['quantity'] ?? 0);
    $unitPrice = trim($_POST['unit_price'] ?? '');

    if ($quantity <= 0) {
        $errors[] = 'Кількість має бути більшою за 0.';
    }
    if (!is_numeric($unitPrice) || (float)$unitPrice <= 0) {
        $errors[] = 'Ціна за одиницю має бути більшою за 0.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $lockItem = $pdo->prepare('SELECT quantity FROM order_items WHERE order_id = :oid AND product_id = :pid FOR UPDATE');
            $lockItem->execute([':oid' => $orderId, ':pid' => $productId]);
            $current = $lockItem->fetch();
            if (!$current) {
                throw new RuntimeException('Позицію не знайдено.');
            }

            $diff = $quantity - (int)$current['quantity'];
            if ($item['order_status'] !== 'скасовано' && $diff !== 0) {
                $lockProd = $pdo->prepare('SELECT stock_quantity FROM products WHERE product_id = :pid FOR UPDATE');
                $lockProd->execute([':pid' => $productId]);
                $prod = $lockProd->fetch();

                if ($diff > 0 && (!$prod || (int)$prod['stock_quantity'] < $diff)) {
                    throw new RuntimeException("Недостатньо товару на складі для збільшення кількості (доступно ще: {$prod['stock_quantity']} шт.).");
                }

                $updStock = $pdo->prepare('UPDATE products SET stock_quantity = stock_quantity - :diff WHERE product_id = :pid');
                $updStock->execute([':diff' => $diff, ':pid' => $productId]);
            }

            $updItem = $pdo->prepare('
                UPDATE order_items
                SET quantity = :qty, unit_price = :price
                WHERE order_id = :oid AND product_id = :pid
            ');
            $updItem->execute([
                ':qty'   => $quantity,
                ':price' => number_format((float)$unitPrice, 2, '.', ''),
                ':oid'   => $orderId,
                ':pid'   => $productId,
            ]);

            $pdo->commit();
            flash('success', 'Позицію замовлення оновлено.');
            redirect('/order_items/index.php?order_id=' . $orderId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Помилка бази даних під час оновлення позиції.';
        }
    }
}

$pageTitle = 'Редагування позиції — TechShop';
require_once __DIR__ . '/../../src/header.php';
?>

<h1 class="h3 mb-3">Редагувати позицію у замовленні #<?= $orderId ?></h1>

<?php if ($errors): ?>
    <div class="alert alert-danger" style="max-width: 600px;">
        <ul class="mb-0">
            <?php foreach ($errors as $err): ?>
                <li><?= h($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" class="card card-body shadow-sm" style="max-width: 600px;">
    <?= csrf_field() ?>

    <div class="mb-3">
        <label class="form-label">Товар</label>
        <input type="text" class="form-control" disabled value="<?= h($item['product_name']) ?> (на складі: <?= (int)$item['stock_quantity'] ?> шт.)">
    </div>

    <div class="mb-3">
        <label class="form-label">Кількість *</label>
        <input type="number" name="quantity" class="form-control" min="1" required value="<?= (int)$quantity ?>">
    </div>

    <div class="mb-3">
        <label class="form-label">Ціна за одиницю (грн) *</label>
        <input type="number" name="unit_price" class="form-control" step="0.01" min="0.01" required value="<?= h($unitPrice) ?>">
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Оновити</button>
        <a href="/order_items/index.php?order_id=<?= $orderId ?>" class="btn btn-outline-secondary">Скасувати</a>
    </div>
</form>

<?php require_once __DIR__ . '/../../src/footer.php'; ?>