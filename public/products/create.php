<?php
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';

$pdo = db();
$categories = $pdo->query('SELECT category_id, name FROM categories ORDER BY name')->fetchAll();
$errors = [];
$data = ['name' => '', 'category_id' => '', 'price' => '', 'stock_quantity' => '0'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data['name'] = trim($_POST['name'] ?? '');
    $data['category_id'] = (int)($_POST['category_id'] ?? 0);
    $data['price'] = trim($_POST['price'] ?? '');
    $data['stock_quantity'] = trim($_POST['stock_quantity'] ?? '');

    if ($data['name'] === '' || mb_strlen($data['name']) > 255) {
        $errors['name'] = 'Введіть назву товару (1–255 символів).';
    }
    $chk = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE category_id = :id');
    $chk->execute([':id' => $data['category_id']]);
    if ((int)$chk->fetchColumn() === 0) {
        $errors['category_id'] = 'Оберіть коректну категорію зі списку.';
    }
    if (!is_numeric($data['price']) || (float)$data['price'] <= 0) {
        $errors['price'] = 'Ціна має бути числом більшим за 0.';
    }
    if (filter_var($data['stock_quantity'], FILTER_VALIDATE_INT) === false || (int)$data['stock_quantity'] < 0) {
        $errors['stock_quantity'] = 'Залишок має бути цілим невід’ємним числом.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('INSERT INTO products (category_id, name, price, stock_quantity) VALUES (:cid, :name, :price, :qty)');
        $stmt->execute([
            ':cid'   => $data['category_id'],
            ':name'  => $data['name'],
            ':price' => (float)$data['price'],
            ':qty'   => (int)$data['stock_quantity'],
        ]);
        flash('ok', 'Товар успішно додано.');
        redirect('index.php');
    }
}

$pageTitle = 'Додати товар';
require_once __DIR__ . '/../../src/header.php';
?>
<h1 class="h3 mb-3">Додати товар</h1>
<form method="post" class="bg-white p-4 rounded shadow-sm" style="max-width:600px">
    <?= csrf_field() ?>
    <div class="mb-3">
        <label class="form-label">Назва товару *</label>
        <input type="text" name="name" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" value="<?= h($data['name']) ?>">
        <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= h($errors['name']) ?></div><?php endif; ?>
    </div>
    <div class="mb-3">
        <label class="form-label">Категорія *</label>
        <select name="category_id" class="form-select <?= isset($errors['category_id']) ? 'is-invalid' : '' ?>">
            <option value="">-- Оберіть категорію --</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int)$c['category_id'] ?>" <?= (int)$data['category_id'] === (int)$c['category_id'] ? 'selected' : '' ?>>
                    <?= h($c['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['category_id'])): ?><div class="invalid-feedback"><?= h($errors['category_id']) ?></div><?php endif; ?>
    </div>
    <div class="mb-3">
        <label class="form-label">Ціна (грн) *</label>
        <input type="number" step="0.01" name="price" class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>" value="<?= h($data['price']) ?>">
        <?php if (isset($errors['price'])): ?><div class="invalid-feedback"><?= h($errors['price']) ?></div><?php endif; ?>
    </div>
    <div class="mb-3">
        <label class="form-label">Кількість на складі *</label>
        <input type="number" name="stock_quantity" class="form-control <?= isset($errors['stock_quantity']) ? 'is-invalid' : '' ?>" value="<?= h((string)$data['stock_quantity']) ?>">
        <?php if (isset($errors['stock_quantity'])): ?><div class="invalid-feedback"><?= h($errors['stock_quantity']) ?></div><?php endif; ?>
    </div>
    <button type="submit" class="btn btn-primary">Зберегти</button>
    <a href="index.php" class="btn btn-secondary">Скасувати</a>
</form>
<?php require_once __DIR__ . '/../../src/footer.php'; ?>