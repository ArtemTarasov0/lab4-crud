<?php
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/customers/index.php');
}

csrf_check();
$id = (int)($_POST['id'] ?? 0);

try {
    $stmt = db()->prepare('DELETE FROM customers WHERE customer_id = :id');
    $stmt->execute([':id' => $id]);
    flash('success', 'Клієнта видалено.');
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        flash('error', 'Неможливо видалити клієнта, оскільки у нього є оформлені замовлення.');
    } else {
        flash('error', 'Помилка бази даних під час видалення клієнта.');
    }
}

redirect('/customers/index.php');