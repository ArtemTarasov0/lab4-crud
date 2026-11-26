<?php
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';

$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM products WHERE product_id = :id');
$stmt->execute([':id' => $id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    $pageTitle = '404 — Не знайдено';
    require_once __DIR__ . '/../../src/header.php';
    echo '<div class="alert alert-danger">Товар не знайдено (404).</div>';
    require_once __DIR__ . '/../../src/footer.php';
    exit;
}

$categories = $pdo->query('SELECT category_id, name FROM categories ORDER BY name')->fetchAll();
$errors = [];
$data = $product;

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
        $errors['category_id'] = 'Оберіть коректну категорію.';
    }
    if (!is_numeric($data['price']) || (float)$data['price'] <= 0) {
        $errors['price'] = 'Ціна має бути більшою за 0.';
    }
    if (filter_var($data['stock_quantity'], FILTER_VALIDATE_INT) === false || (int)$data['stock_quantity'] < 0) {
        $errors['stock_quantity'] = 'Залишок має бути цілим числом >= 0.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('UPDATE products SET category_id = :cid, name = :name, price = :price, stock_quantity = :qty WHERE product_id = :id');
        $stmt->execute([
            ':cid'   => $data['category_id'],
            ':name'  => $data['name'],
            ':price' => (float)$data['price'],
            ':qty'   => (int)$data['stock_quantity'],
            ':id'    => $id,
        ]);
        flash('ok', 'Товар оновлено.');
        redirect('index.php');
    }
}

$pageTitle = 'Редагувати товар';
require_once __DIR__ . '/../../src/header.php';
?>
<h1 class="h3 mb-3">Редагувати товар #<?= $id ?></h1>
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
        <input type="number" step="0.01" name="price" class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>" value="<?= h((string)$data['price']) ?>">
        <?php if (isset($errors['price'])): ?><div class="invalid-feedback"><?= h($errors['price']) ?></div><?php endif; ?>
    </div>
    <div class="mb-3">
        <label class="form-label">Кількість на складі *</label>
        <input type="number" name="stock_quantity" class="form-control <?= isset($errors['stock_quantity']) ? 'is-invalid' : '' ?>" value="<?= h((string)$data['stock_quantity']) ?>">
        <?php if (isset($errors['stock_quantity'])): ?><div class="invalid-feedback"><?= h($errors['stock_quantity']) ?></div><?php endif; ?>
    </div>
    <button type="submit" class="btn btn-primary">Оновити</button>
    <a href="index.php" class="btn btn-secondary">Скасувати</a>
</form>
<?php require_once __DIR__ . '/../../src/footer.php'; ?>