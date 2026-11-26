<?php
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';

$errors = [];
$name = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');

    if ($name === '') {
        $errors['name'] = 'Назва категорії є обов’язковою.';
    } elseif (mb_strlen($name) > 255) {
        $errors['name'] = 'Максимальна довжина — 255 символів.';
    }

    if (!$errors) {
        $stmt = db()->prepare('INSERT INTO categories (name) VALUES (:name)');
        $stmt->execute([':name' => $name]);
        flash('ok', 'Категорію додано.');
        redirect('index.php');
    }
}

$pageTitle = 'Додати категорію';
require_once __DIR__ . '/../../src/header.php';
?>
<h1 class="h3 mb-3">Додати категорію</h1>
<form method="post" class="bg-white p-4 rounded shadow-sm" style="max-width:500px">
    <?= csrf_field() ?>
    <div class="mb-3">
        <label class="form-label">Назва категорії *</label>
        <input type="text" name="name" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" value="<?= h($name) ?>">
        <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= h($errors['name']) ?></div><?php endif; ?>
    </div>
    <button type="submit" class="btn btn-primary">Зберегти</button>
    <a href="index.php" class="btn btn-secondary">Скасувати</a>
</form>
<?php require_once __DIR__ . '/../../src/footer.php'; ?>