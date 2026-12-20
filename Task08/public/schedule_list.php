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

$sStmt = $pdo->prepare("
    SELECT id, weekday, start_time, end_time
    FROM master_schedule
    WHERE master_id = :m
    ORDER BY weekday, start_time
");
$sStmt->execute([':m' => $masterId]);
$schedule = $sStmt->fetchAll();

$days = [0=>'Пн',1=>'Вт',2=>'Ср',3=>'Чт',4=>'Пт',5=>'Сб',6=>'Вс'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>График: <?= h((string)$master['full_name']) ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px; color: #1e293b; }
        table { width: 100%; border-collapse: collapse; margin: 16px 0; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; }
        th { background: #f1f5f9; }
        .actions a { margin-right: 8px; }
        .btn { display: inline-block; padding: 8px 14px; background: #2563eb; color: #fff;
               text-decoration: none; border-radius: 4px; margin-right: 6px; }
    </style>
</head>
<body>
    <h1>График работы: <?= h((string)$master['full_name']) ?></h1>
    <p><a href="index.php">← Назад к мастерам</a></p>
    <a class="btn" href="schedule_form.php?master_id=<?= (int)$masterId ?>">Добавить слот</a>

    <table>
        <thead>
            <tr><th>День</th><th>Начало</th><th>Конец</th><th>Действия</th></tr>
        </thead>
        <tbody>
            <?php if (empty($schedule)): ?>
                <tr><td colspan="4">Слотов нет</td></tr>
            <?php else: ?>
                <?php foreach ($schedule as $s): ?>
                    <tr>
                        <td><?= h($days[(int)$s['weekday']] ?? (string)$s['weekday']) ?></td>
                        <td><?= h((string)$s['start_time']) ?></td>
                        <td><?= h((string)$s['end_time']) ?></td>
                        <td class="actions">
                            <a href="schedule_form.php?master_id=<?= (int)$masterId ?>&id=<?= (int)$s['id'] ?>">Редактировать</a>
                            <a href="schedule_delete.php?master_id=<?= (int)$masterId ?>&id=<?= (int)$s['id'] ?>">Удалить</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
