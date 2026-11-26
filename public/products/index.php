<?php
require_once __DIR__ . '/../../src/db.php';
$pageTitle = 'Товари';
require_once __DIR__ . '/../../src/header.php';

$pdo = db();
$q = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 5;
$offset = ($page - 1) * $perPage;

$where = '';
if ($q !== '') {
    $where = 'WHERE p.name LIKE :q1 OR c.name LIKE :q2';
}

$countSql = "SELECT COUNT(*) FROM products p JOIN categories c ON p.category_id = c.category_id $where";
$countStmt = $pdo->prepare($countSql);
if ($q !== '') {
    $like = '%' . $q . '%';
    $countStmt->bindValue(':q1', $like, PDO::PARAM_STR);
    $countStmt->bindValue(':q2', $like, PDO::PARAM_STR);
}
$countStmt->execute();
$totalRows = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));

$sql = "SELECT p.product_id, p.name, p.price, p.stock_quantity, c.name AS category_name
        FROM products p
        JOIN categories c ON p.category_id = c.category_id
        $where
        ORDER BY p.product_id DESC
        LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt->bindValue(':q1', $like, PDO::PARAM_STR);
    $stmt->bindValue(':q2', $like, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3">Каталог товарів (<?= $totalRows ?>)</h1>
    <a href="create.php" class="btn btn-success">+ Додати товар</a>
</div>

<form method="get" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="text" name="q" class="form-control" placeholder="Пошук за назвою товару або категорією..." value="<?= h($q) ?>">
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-primary">Знайти</button>
        <?php if ($q !== ''): ?><a href="index.php" class="btn btn-outline-secondary">Скинути</a><?php endif; ?>
    </div>
</form>

<table class="table table-bordered table-striped bg-white">
    <thead class="table-dark">
    <tr>
        <th>ID</th>
        <th>Назва товару</th>
        <th>Категорія</th>
        <th>Ціна (грн)</th>
        <th>Залишок</th>
        <th style="width:200px">Дії</th>
    </tr>
    </thead>
    <tbody>
    <?php if (!$products): ?>
        <tr><td colspan="6" class="text-center text-muted">Товарів не знайдено.</td></tr>
    <?php endif; ?>
    <?php foreach ($products as $p): ?>
        <tr>
            <td><?= (int)$p['product_id'] ?></td>
            <td><?= h($p['name']) ?></td>
            <td><?= h($p['category_name']) ?></td>
            <td><?= number_format((float)$p['price'], 2, '.', ' ') ?></td>
            <td><?= (int)$p['stock_quantity'] ?></td>
            <td>
                <a href="edit.php?id=<?= (int)$p['product_id'] ?>" class="btn btn-warning btn-sm">Редагувати</a>
                <form action="delete.php" method="post" class="d-inline" onsubmit="return confirm('Видалити товар?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$p['product_id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Видалити</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php if ($totalPages > 1): ?>
<nav>
    <ul class="pagination">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                <a class="page-link" href="?page=<?= $i ?>&q=<?= urlencode($q) ?>"><?= $i ?></a>
            </li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>
<?php require_once __DIR__ . '/../../src/footer.php'; ?>