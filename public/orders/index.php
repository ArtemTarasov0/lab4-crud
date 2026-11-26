<?php
require_once __DIR__ . '/../../src/db.php';
$pageTitle = 'Замовлення — TechShop';
require_once __DIR__ . '/../../src/header.php';

$pdo = db();
$statuses = ['нове', 'в обробці', 'відправлено', 'виконано', 'скасовано'];
$q = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$conditions = [];
$params = [];

if ($q !== '') {
    $conditions[] = '(c.full_name LIKE :q1 OR CAST(o.order_id AS CHAR) = :q2)';
    $params[':q1'] = '%' . $q . '%';
    $params[':q2'] = $q;
}
if (in_array($statusFilter, $statuses, true)) {
    $conditions[] = 'o.status = :status';
    $params[':status'] = $statusFilter;
}

$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$countStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM orders o
    JOIN customers c ON c.customer_id = o.customer_id
    $where
");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));

$sql = "
    SELECT
        o.order_id,
        o.customer_id,
        o.order_date,
        o.status,
        c.full_name AS customer_name,
        c.email AS customer_email,
        COUNT(oi.product_id) AS items_count,
        COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS total_amount
    FROM orders o
    JOIN customers c ON c.customer_id = o.customer_id
    LEFT JOIN order_items oi ON oi.order_id = o.order_id
    $where
    GROUP BY o.order_id, o.customer_id, o.order_date, o.status, c.full_name, c.email
    ORDER BY o.order_id DESC
    LIMIT :limit OFFSET :offset
";
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$orders = $stmt->fetchAll();

$badgeMap = [
    'нове'        => 'primary',
    'в обробці'   => 'warning text-dark',
    'відправлено' => 'info text-dark',
    'виконано'    => 'success',
    'скасовано'   => 'danger',
];
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Замовлення (<?= $total ?>)</h1>
    <a href="/orders/create.php" class="btn btn-primary">+ Оформити замовлення</a>
</div>

<form method="get" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="text" name="q" class="form-control" placeholder="Номер замовлення або ПІБ клієнта..." value="<?= h($q) ?>">
    </div>
    <div class="col-md-3">
        <select name="status" class="form-select">
            <option value="">Усі статуси</option>
            <?php foreach ($statuses as $st): ?>
                <option value="<?= h($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= h($st) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-outline-secondary">Фільтрувати</button>
        <?php if ($q !== '' || $statusFilter !== ''): ?>
            <a href="/orders/index.php" class="btn btn-outline-danger">Скинути</a>
        <?php endif; ?>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>№</th>
                    <th>Клієнт</th>
                    <th>Дата</th>
                    <th>Статус</th>
                    <th>Позицій</th>
                    <th>Сума</th>
                    <th class="text-end">Дії</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$orders): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Замовлень не знайдено.</td></tr>
            <?php else: ?>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td class="fw-bold">#<?= (int)$o['order_id'] ?></td>
                        <td>
                            <?= h($o['customer_name']) ?><br>
                            <small class="text-muted"><?= h($o['customer_email']) ?></small>
                        </td>
                        <td><?= h($o['order_date']) ?></td>
                        <td>
                            <span class="badge bg-<?= $badgeMap[$o['status']] ?? 'secondary' ?>">
                                <?= h($o['status']) ?>
                            </span>
                        </td>
                        <td><?= (int)$o['items_count'] ?></td>
                        <td class="fw-semibold"><?= number_format((float)$o['total_amount'], 2, '.', ' ') ?> грн</td>
                        <td class="text-end">
                            <a href="/order_items/index.php?order_id=<?= (int)$o['order_id'] ?>" class="btn btn-sm btn-outline-dark">Склад</a>
                            <a href="/orders/edit.php?id=<?= (int)$o['order_id'] ?>" class="btn btn-sm btn-outline-primary">Редагувати</a>
                            <form method="post" action="/orders/delete.php" class="d-inline" onsubmit="return confirm('Видалити замовлення #<?= (int)$o['order_id'] ?>?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$o['order_id'] ?>">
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
                    <a class="page-link" href="?page=<?= $p ?>&q=<?= urlencode($q) ?>&status=<?= urlencode($statusFilter) ?>"><?= $p ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
<?php endif; ?>

<?php require_once __DIR__ . '/../../src/footer.php'; ?>