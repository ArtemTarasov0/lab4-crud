<?php
require_once __DIR__ . '/../../src/db.php';
require_once __DIR__ . '/../../src/helpers.php';

$pdo = db();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM customers WHERE customer_id = :id');
$stmt->execute([':id' => $id]);
$customer = $stmt->fetch();

if (!$customer) {
    flash('error', 'Клієнта не знайдено.');
    redirect('/customers/index.php');
}

$errors = [];
$fullName = $customer['full_name'];
$email = $customer['email'];
$phone = $customer['phone'] ?? '';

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
            $upd = $pdo->prepare('UPDATE customers SET full_name = :full_name, email = :email, phone = :phone WHERE customer_id = :id');
            $upd->execute([
                ':full_name' => $fullName,
                ':email'     => $email,
                ':phone'     => $phone !== '' ? $phone : null,
                ':id'        => $id,
            ]);
            flash('success', 'Дані клієнта оновлено.');
            redirect('/customers/index.php');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors[] = 'Інший клієнт уже використовує цю електронну адресу.';
            } else {
                $errors[] = 'Помилка бази даних під час оновлення клієнта.';
            }
        }
    }
}

$pageTitle = 'Редагування клієнта — TechShop';
require_once __DIR__ . '/../../src/header.php';
?>

<h1 class="h3 mb-3">Редагувати клієнта #<?= $id ?></h1>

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
        <input type="text" name="phone" class="form-control" maxlength="50" value="<?= h($phone) ?>">
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Оновити</button>
        <a href="/customers/index.php" class="btn btn-outline-secondary">Скасувати</a>
    </div>
</form>

<?php require_once __DIR__ . '/../../src/footer.php'; ?>