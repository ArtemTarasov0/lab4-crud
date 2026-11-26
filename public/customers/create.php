<?php
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';

$errors = [];
$fullName = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if ($fullName === '' || mb_strlen($fullName) > 255) {
        $errors[] = 'Вкажіть коректне ПІБ клієнта (від 1 до 255 символів).';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254) {
        $errors[] = 'Вкажіть коректну електронну адресу (email).';
    }
    if (mb_strlen($phone) > 50) {
        $errors[] = 'Номер телефону не може перевищувати 50 символів.';
    }

    if (!$errors) {
        try {
            $stmt = db()->prepare('INSERT INTO customers (full_name, email, phone) VALUES (:full_name, :email, :phone)');
            $stmt->execute([
                ':full_name' => $fullName,
                ':email'     => $email,
                ':phone'     => $phone !== '' ? $phone : null,
            ]);
            flash('success', 'Клієнта успішно додано.');
            redirect('/customers/index.php');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors[] = 'Клієнт із такою електронною адресою вже існує.';
            } else {
                $errors[] = 'Помилка бази даних під час збереження клієнта.';
            }
        }
    }
}

$pageTitle = 'Новий клієнт — TechShop';
require_once __DIR__ . '/../../src/header.php';
?>

<h1 class="h3 mb-3">Додати клієнта</h1>

<?php if ($errors): ?>
    <div class="alert alert-danger">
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
        <label class="form-label">ПІБ *</label>
        <input type="text" name="full_name" class="form-control" required maxlength="255" value="<?= h($fullName) ?>">
    </div>

    <div class="mb-3">
        <label class="form-label">Email *</label>
        <input type="email" name="email" class="form-control" required maxlength="254" value="<?= h($email) ?>">
    </div>

    <div class="mb-3">
        <label class="form-label">Телефон</label>
        <input type="text" name="phone" class="form-control" maxlength="50" placeholder="+380..." value="<?= h($phone) ?>">
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Зберегти</button>
        <a href="/customers/index.php" class="btn btn-outline-secondary">Скасувати</a>
    </div>
</form>

<?php require_once __DIR__ . '/../../src/footer.php'; ?>