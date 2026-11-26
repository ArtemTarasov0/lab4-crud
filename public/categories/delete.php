<?php
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Метод не дозволено.');
}

csrf_check();
$id = (int)($_POST['id'] ?? 0);

try {
    $stmt = db()->prepare('DELETE FROM categories WHERE category_id = :id');
    $stmt->execute([':id' => $id]);
    flash('ok', 'Категорію видалено.');
} catch (PDOException $e) {
    if (($e->errorInfo[1] ?? 0) === 1451) {
        flash('error', 'Неможливо видалити категорію, оскільки до неї прив’язані товари (помилка 1451).');
    } else {
        flash('error', 'Помилка бази даних: ' . $e->getMessage());
    }
}

redirect('index.php');