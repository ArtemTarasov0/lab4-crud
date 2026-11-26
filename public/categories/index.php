<?php
require_once __DIR__ . '/../../src/db.php';
$pageTitle = 'Категорії товарів';
require_once __DIR__ . '/../../src/header.php';

$categories = db()->query('SELECT category_id, name FROM categories ORDER BY category_id')->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3">Категорії товарів</h1>
    <a href="create.php" class="btn btn-success">+ Додати категорію</a>
</div>
<table class="table table-bordered table-striped bg-white">
    <thead class="table-dark">
    <tr><th style="width:80px">ID</th><th>Назва</th><th style="width:200px">Дії</th></tr>
    </thead>
    <tbody>
    <?php foreach ($categories as $c): ?>
        <tr>
            <td><?= (int)$c['category_id'] ?></td>
            <td><?= h($c['name']) ?></td>
            <td>
                <a href="edit.php?id=<?= (int)$c['category_id'] ?>" class="btn btn-warning btn-sm">Редагувати</a>
                <form action="delete.php" method="post" class="d-inline" onsubmit="return confirm('Видалити категорію?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$c['category_id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Видалити</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php require_once __DIR__ . '/../../src/footer.php'; ?>