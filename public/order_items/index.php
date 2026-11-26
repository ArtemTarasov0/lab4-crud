<?php
require_once __DIR__ . '/../../src/db.php';
$pageTitle = 'Склад замовлень — TechShop';
require_once __DIR__ . '/../../src/header.php';

$pdo = db();
$orderFilter = (int)($_GET['order_id'] ?? 0);
$q = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$ordersList = $pdo->query('
    SELECT o.order_id, c.full_name, o.status
    FROM orders o
    JOIN customers c ON c.customer_id = o.customer_id
    ORDER BY o.order_id DESC
')->fetchAll();

$conditions = [];
$params = [];

if ($orderFilter > 0) {
    $conditions[] = 'oi.order_id = :order_id';
    $params[':order_id'] = $orderFilter;
}
if ($q !== '') {
    $conditions[] = '(p.name LIKE :q1 OR c.full_name LIKE :q2)';
    $params[':q1'] = '%' . $q . '%';
    $params[':q2'] = '%' . $q . '%';
}

$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$countStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM order_items oi
    JOIN orders o ON o.order_id = oi.order_id
    JOIN customers c ON c.customer_id = o.customer_id
    JOIN products p ON p.product_id = oi.product_id
    $where
");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));

$sql = "
    SELECT
        oi.order_id,
        oi.product_id,
        oi.quantity,
        oi.unit_price,
        (oi.quantity * oi.unit_price) AS line_total,
        o.status AS order_status,
        c.full_name AS customer_name,
        p.name AS product_name
    FROM order_items oi
    JOIN orders o ON o.order_id = oi.order_id
    JOIN customers c ON c.customer_id = o.customer_id
    JOIN products p ON p.product_id = oi.product_id
    $where
    ORDER BY oi.order_id DESC, p.name ASC
    LIMIT :limit OFFSET :offset
";
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$items = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">
        Склад замовлень <?= $orderFilter > 0 ? "(замовлення #$orderFilter)" : "($total)" ?>
    </h1>
    <a href="/order_items/create.php<?= $orderFilter > 0 ? '?order_id=' . $orderFilter : '' ?>" class="btn btn-primary">+ Додати позицію</a>
</div>

<form method="get" class="row g-2 mb-3">
    <div class="col-md-4">
        <select name="order_id" class="form-select">
            <option value="0">Усі замовлення</option>
            <?php foreach ($ordersList as $ord): ?>
                <option value="<?= (int)$ord['order_id'] ?>" <?= $orderFilter === (int)$ord['order_id'] ? 'selected' : '' ?>>
                    Замовлення #<?= (int)$ord['order_id'] ?> — <?= h($ord['full_name']) ?> (<?= h($ord['status']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4">
        <input type="text" name="q" class="form-control" placeholder="Пошук за товаром або клієнтом..." value="<?= h($q) ?>">
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-outline-secondary">Фільтрувати</button>
        <?php if ($orderFilter > 0 || $q !== ''): ?>
            <a href="/order_items/index.php" class="btn btn-outline-danger">Скинути</a>
        <?php endif; ?>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Замовлення</th>
                    <th>Клієнт</th>
                    <th>Товар</th>
                    <th>Кількість</th>
                    <th>Ціна за од.</th>
                    <th>Разом</th>
                    <th class="text-end">Дії</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$items): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Позицій замовлень не знайдено.</td></tr>
            <?php else: ?>
                <?php foreach ($items as $it): ?>
                    <tr>
                        <td>
                            <a href="/orders/edit.php?id=<?= (int)$it['order_id'] ?>" class="fw-bold text-decoration-none">
                                #<?= (int)$it['order_id'] ?>
                            </a>
                            <small class="text-muted d-block"><?= h($it['order_status']) ?></small>
                        </td>
                        <td><?= h($it['customer_name']) ?></td>
                        <td class="fw-semibold"><?= h($it['product_name']) ?></td>
                        <td><?= (int)$it['quantity'] ?> шт.</td>
                        <td><?= number_format((float)$it['unit_price'], 2, '.', ' ') ?> грн</td>
                        <td class="fw-semibold"><?= number_format((float)$it['line_total'], 2, '.', ' ') ?> грн</td>
                        <td class="text-end">
                            <a href="/order_items/edit.php?order_id=<?= (int)$it['order_id'] ?>&product_id=<?= (int)$it['product_id'] ?>" class="btn btn-sm btn-outline-primary">Редагувати</a>
                            <form method="post" action="/order_items/delete.php" class="d-inline" onsubmit="return confirm('Видалити цю позицію із замовлення?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="order_id" value="<?= (int)$it['order_id'] ?>">
                                <input type="hidden" name="product_id" value="<?= (int)$it['product_id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Видалити</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php if ($totalPages > 1): ?>
    <nav class="mt-3">
        <ul class="pagination">
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $p ?>&order_id=<?= $orderFilter ?>&q=<?= urlencode($q) ?>"><?= $p ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
<?php endif; ?>

<?php require_once __DIR__ . '/../../src/footer.php'; ?>