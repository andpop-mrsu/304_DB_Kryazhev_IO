<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getDbConnection();

$sql = "
    SELECT
        m.id,
        m.full_name,
        m.phone,
        m.is_active,
        GROUP_CONCAT(DISTINCT s.name) AS specializations
    FROM masters m
    LEFT JOIN master_specializations ms ON ms.master_id = m.id
    LEFT JOIN services s ON s.id = ms.service_id
    GROUP BY m.id
    ORDER BY m.full_name ASC
";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$masters = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>ЛР8: Мастера СТО</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px; color: #1e293b; }
        table { width: 100%; border-collapse: collapse; margin: 16px 0; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
        th { background: #f1f5f9; }
        .actions a { margin-right: 8px; }
        .btn { display: inline-block; padding: 8px 14px; background: #2563eb; color: #fff;
               text-decoration: none; border-radius: 4px; margin-right: 6px; }
        .btn-add { background: #16a34a; }
        .inactive { color: #94a3b8; }
    </style>
</head>
<body>
    <h1>Мастера СТО</h1>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>ФИО</th>
                <th>Специализации</th>
                <th>Телефон</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($masters)): ?>
                <tr><td colspan="5">Записей нет</td></tr>
            <?php else: ?>
                <?php foreach ($masters as $m): ?>
                    <tr class="<?= (int)$m['is_active'] === 0 ? 'inactive' : '' ?>">
                        <td><?= (int)$m['id'] ?></td>
                        <td><?= h((string)$m['full_name']) ?></td>
                        <td><?= h((string)($m['specializations'] ?? '—')) ?></td>
                        <td><?= h((string)($m['phone'] ?? '')) ?></td>
                        <td class="actions">
                            <a href="master_form.php?id=<?= (int)$m['id'] ?>">Редактировать</a>
                            <a href="master_delete.php?id=<?= (int)$m['id'] ?>">Удалить</a>
                            <a href="schedule_list.php?master_id=<?= (int)$m['id'] ?>">График</a>
                            <a href="works_list.php?master_id=<?= (int)$m['id'] ?>">Выполненные работы</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <a class="btn btn-add" href="master_form.php">Добавить мастера</a>
    <a class="btn" href="appointment_form.php">Предварительная запись</a>
</body>
</html>
