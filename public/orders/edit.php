<?php
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';

$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$statuses = ['нове', 'в обробці', 'відправлено', 'виконано', 'скасовано'];

$stmt = $pdo->prepare('SELECT * FROM orders WHERE order_id = :id');
$stmt->execute([':id' => $id]);
$order = $stmt->fetch();

if (!$order) {
    flash('error', 'Замовлення не знайдено.');
    redirect('/orders/index.php');
}

$customers = $pdo->query('SELECT customer_id, full_name, email FROM customers ORDER BY full_name')->fetchAll();

$errors = [];
$customerId = (int)$order['customer_id'];
$status = $order['status'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $customerId = (int)($_POST['customer_id'] ?? 0);
    $status = $_POST['status'] ?? '';

    if ($customerId <= 0) {
        $errors[] = 'Оберіть клієнта.';
    }
    if (!in_array($status, $statuses, true)) {
        $errors[] = 'Обрано недопустимий статус замовлення.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $oldStatus = $order['status'];
            if ($oldStatus !== $status && ($oldStatus === 'скасовано' || $status === 'скасовано')) {
                $itemsStmt = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = :oid');
                $itemsStmt->execute([':oid' => $id]);
                $orderItems = $itemsStmt->fetchAll();

                if ($oldStatus !== 'скасовано' && $status === 'скасовано') {
                    // Повертаємо зарезервовані товари на склад
                    $retStmt = $pdo->prepare('UPDATE products SET stock_quantity = stock_quantity + :qty WHERE product_id = :pid');
                    foreach ($orderItems as $item) {
                        $retStmt->execute([':qty' => $item['quantity'], ':pid' => $item['product_id']]);
                    }
                } elseif ($oldStatus === 'скасовано' && $status !== 'скасовано') {
                    // Повторно списуємо товари зі складу з перевіркою залишку
                    $lockStmt = $pdo->prepare('SELECT name, stock_quantity FROM products WHERE product_id = :pid FOR UPDATE');
                    $dedStmt = $pdo->prepare('UPDATE products SET stock_quantity = stock_quantity - :qty WHERE product_id = :pid');
                    foreach ($orderItems as $item) {
                        $lockStmt->execute([':pid' => $item['product_id']]);
                        $prod = $lockStmt->fetch();
                        if (!$prod || (int)$prod['stock_quantity'] < (int)$item['quantity']) {
                            throw new RuntimeException('Недостатньо залишків на складі для відновлення замовлення.');
                        }
                        $dedStmt->execute([':qty' => $item['quantity'], ':pid' => $item['product_id']]);
                    }
                }
            }

            $upd = $pdo->prepare('UPDATE orders SET customer_id = :cid, status = :status WHERE order_id = :id');
            $upd->execute([
                ':cid'    => $customerId,
                ':status' => $status,
                ':id'     => $id,
            ]);

            $pdo->commit();
            flash('success', "Замовлення #$id оновлено.");
            redirect('/orders/index.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Помилка бази даних під час оновлення замовлення.';
        }
    }
}

$pageTitle = "Редагування замовлення #$id — TechShop";
require_once __DIR__ . '/../../src/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3" style="max-width: 650px;">
    <h1 class="h3 mb-0">Редагувати замовлення #<?= $id ?></h1>
    <a href="/order_items/index.php?order_id=<?= $id ?>" class="btn btn-outline-dark btn-sm">Перейти до складу замовлення</a>
</div>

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
        <label class="form-label">Дата оформлення</label>
        <input type="text" class="form-control" disabled value="<?= h($order['order_date']) ?>">
    </div>

    <div class="mb-3">
        <label class="form-label">Клієнт *</label>
        <select name="customer_id" class="form-select" required>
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

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Зберегти зміни</button>
        <a href="/orders/index.php" class="btn btn-outline-secondary">Скасувати</a>
    </div>
</form>

<?php require_once __DIR__ . '/../../src/footer.php'; ?>