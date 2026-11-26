<?php
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT category_id, name FROM categories WHERE category_id = :id');
$stmt->execute([':id' => $id]);
$category = $stmt->fetch();

if (!$category) {
    http_response_code(404);
    $pageTitle = '404 — Не знайдено';
    require_once __DIR__ . '/../../src/header.php';
    echo '<div class="alert alert-danger">Категорію не знайдено (404).</div>';
    require_once __DIR__ . '/../../src/footer.php';
    exit;
}

$errors = [];
$name = $category['name'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');

    if ($name === '') {
        $errors['name'] = 'Назва категорії є обов’язковою.';
    } elseif (mb_strlen($name) > 255) {
        $errors['name'] = 'Максимальна довжина — 255 символів.';
    }

    if (!$errors) {
        $stmt = db()->prepare('UPDATE categories SET name = :name WHERE category_id = :id');
        $stmt->execute([':name' => $name, ':id' => $id]);
        flash('ok', 'Категорію оновлено.');
        redirect('index.php');
    }
}

$pageTitle = 'Редагувати категорію';
require_once __DIR__ . '/../../src/header.php';
?>
<h1 class="h3 mb-3">Редагувати категорію #<?= $id ?></h1>
<form method="post" class="bg-white p-4 rounded shadow-sm" style="max-width:500px">
    <?= csrf_field() ?>
    <div class="mb-3">
        <label class="form-label">Назва категорії *</label>
        <input type="text" name="name" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" value="<?= h($name) ?>">
        <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= h($errors['name']) ?></div><?php endif; ?>
    </div>
    <button type="submit" class="btn btn-primary">Оновити</button>
    <a href="index.php" class="btn btn-secondary">Скасувати</a>
</form>
<?php require_once __DIR__ . '/../../src/footer.php'; ?>