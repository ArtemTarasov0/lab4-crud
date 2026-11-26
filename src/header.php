<?php
require_once __DIR__ . '/helpers.php';
$pageTitle = $pageTitle ?? 'TechShop — Магазин електроніки';
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="/index.php">TechShop</a>
        <div class="navbar-nav">
            <a class="nav-link" href="/categories/index.php">Категорії</a>
            <a class="nav-link" href="/products/index.php">Товари</a>
            <a class="nav-link" href="/customers/index.php">Клієнти</a>
            <a class="nav-link" href="/orders/index.php">Замовлення</a>
            <a class="nav-link" href="/order_items/index.php">Склад замовлень</a>
        </div>
    </div>
</nav>
<div class="container">
    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : 'success' ?> alert-dismissible fade show">
            <?= h($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>