<?php
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/order_items/index.php');
}

csrf_check();
$pdo = db();
$orderId = (int)($_POST['order_id'] ?? 0);
$productId = (int)($_POST['product_id'] ?? 0);

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('
        SELECT oi.quantity, o.status
        FROM order_items oi
        JOIN orders o ON o.order_id = oi.order_id
        WHERE oi.order_id = :oid AND oi.product_id = :pid
        FOR UPDATE
    ');
    $stmt->execute([':oid' => $orderId, ':pid' => $productId]);
    $row = $stmt->fetch();

    if ($row) {
        $del = $pdo->prepare('DELETE FROM order_items WHERE order_id = :oid AND product_id = :pid');
        $del->execute([':oid' => $orderId, ':pid' => $productId]);

        if ($row['status'] !== 'скасовано') {
            $ret = $pdo->prepare('UPDATE products SET stock_quantity = stock_quantity + :qty WHERE product_id = :pid');
            $ret->execute([':qty' => $row['quantity'], ':pid' => $productId]);
        }
    }

    $pdo->commit();
    flash('success', 'Позицію видалено із замовлення, товар повернуто на склад.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash('error', 'Помилка бази даних під час видалення позиції.');
}

redirect('/order_items/index.php' . ($orderId > 0 ? '?order_id=' . $orderId : ''));