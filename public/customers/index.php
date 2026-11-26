<?php
require_once __DIR__ . '/../../src/db.php';
$pageTitle = 'Клієнти — TechShop';
require_once __DIR__ . '/../../src/header.php';

$pdo = db();
$q = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$where = '';
$params = [];
if ($q !== '') {
    $where = 'WHERE c.full_name LIKE :q1 OR c.email LIKE :q2 OR c.phone LIKE :q3';
    $like = '%' . $q . '%';
    $params = [':q1' => $like, ':q2' => $like, ':q3' => $like];
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM customers c $where");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));

$sql = "
    SELECT c.customer_id, c.full_name, c.email, c.phone, COUNT(o.order_id) AS orders_count
    FROM customers c
    LEFT JOIN orders o ON o.customer_id = c.customer_id
    $where
    GROUP BY c.customer_id, c.full_name, c.email, c.phone
    ORDER BY c.customer_id DESC
    LIMIT :limit OFFSET :offset
";
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$customers = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Клієнти (<?= $total ?>)</h1>
    <a href="/customers/create.php" class="btn btn-primary">+ Додати клієнта</a>
</div>

<form method="get" class="row g-2 mb-3">
    <div class="col-md-6">
        <input type="text" name="q" class="form-control" placeholder="Пошук за ПІБ, email або телефоном..." value="<?= h($q) ?>">
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-outline-secondary">Знайти</button>
        <?php if ($q !== ''): ?>
            <a href="/customers/index.php" class="btn btn-outline-danger">Скинути</a>
        <?php endif; ?>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>ПІБ</th>
                    <th>Email</th>
                    <th>Телефон</th>
                    <th>Замовлень</th>
                    <th class="text-end">Дії</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$customers): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">Клієнтів не знайдено.</td></tr>
            <?php else: ?>
                <?php foreach ($customers as $c): ?>
                    <tr>
                        <td><?= (int)$c['customer_id'] ?></td>
                        <td class="fw-semibold"><?= h($c['full_name']) ?></td>
                        <td><?= h($c['email']) ?></td>
                        <td><?= h($c['phone'] ?: '—') ?></td>
                        <td><span class="badge bg-secondary"><?= (int)$c['orders_count'] ?></span></td>
                        <td class="text-end">
                            <a href="/customers/edit.php?id=<?= (int)$c['customer_id'] ?>" class="btn btn-sm btn-outline-primary">Редагувати</a>
                            <form method="post" action="/customers/delete.php" class="d-inline" onsubmit="return confirm('Видалити цього клієнта?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$c['customer_id'] ?>">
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
                    <a class="page-link" href="?page=<?= $p ?>&q=<?= urlencode($q) ?>"><?= $p ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
<?php endif; ?>

<?php require_once __DIR__ . '/../../src/footer.php'; ?>