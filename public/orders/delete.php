<?php
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/orders/index.php');
}

csrf_check();
$pdo = db();
$id = (int)($_POST['id'] ?? 0);

try {
    $pdo->beginTransaction();

    $orderStmt = $pdo->prepare('SELECT status FROM orders WHERE order_id = :id FOR UPDATE');
    $orderStmt->execute([':id' => $id]);
    $order = $orderStmt->fetch();

    if ($order) {
        if ($order['status'] !== 'скасовано') {
            $itemsStmt = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = :oid');
            $itemsStmt->execute([':oid' => $id]);
            $retStmt = $pdo->prepare('UPDATE products SET stock_quantity = stock_quantity + :qty WHERE product_id = :pid');
            foreach ($itemsStmt->fetchAll() as $item) {
                $retStmt->execute([':qty' => $item['quantity'], ':pid' => $item['product_id']]);
            }
        }

        // Позиції в order_items видаляться автоматично завдяки ON DELETE CASCADE
        $delStmt = $pdo->prepare('DELETE FROM orders WHERE order_id = :id');
        $delStmt->execute([':id' => $id]);
    }

    $pdo->commit();
    flash('success', "Замовлення #$id видалено, залишки товарів повернуто на склад.");
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash('error', 'Помилка бази даних під час видалення замовлення.');
}

redirect('/orders/index.php');