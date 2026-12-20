<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getDbConnection();
$masterId = isset($_GET['master_id']) && ctype_digit((string)$_GET['master_id']) ? (int)$_GET['master_id'] : 0;

$mStmt = $pdo->prepare("SELECT * FROM masters WHERE id = :id");
$mStmt->execute([':id' => $masterId]);
$master = $mStmt->fetch();
if (!$master) {
    header('Location: index.php');
    exit;
}

$wStmt = $pdo->prepare("
    SELECT w.id, w.completed_at, s.name AS service_name, w.price_charged
    FROM work_log w
    JOIN services s ON s.id = w.service_id
    WHERE w.master_id = :m
    ORDER BY w.completed_at DESC
");
$wStmt->execute([':m' => $masterId]);
$works = $wStmt->fetchAll();

$total = 0.0;
foreach ($works as $w) {
    $total += (float)$w['price_charged'];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Работы: <?= h((string)$master['full_name']) ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px; color: #1e293b; }
        table { width: 100%; border-collapse: collapse; margin: 16px 0; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; }
        th { background: #f1f5f9; }
    </style>
</head>
<body>
    <h1>Выполненные работы: <?= h((string)$master['full_name']) ?></h1>
    <p><a href="index.php">← Назад к мастерам</a></p>

    <table>
        <thead>
            <tr><th>Дата</th><th>Услуга</th><th>Стоимость</th></tr>
        </thead>
        <tbody>
            <?php if (empty($works)): ?>
                <tr><td colspan="3">Работ нет</td></tr>
            <?php else: ?>
                <?php foreach ($works as $w): ?>
                    <tr>
                        <td><?= h(date('Y-m-d H:i', strtotime((string)$w['completed_at']))) ?></td>
                        <td><?= h((string)$w['service_name']) ?></td>
                        <td><?= number_format((float)$w['price_charged'], 2, '.', ' ') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    <p><strong>Итого: <?= number_format($total, 2, '.', ' ') ?> руб.</strong></p>
</body>
</html>
