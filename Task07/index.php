<?php
$dbFile = __DIR__ . '/sto.db';
if (!file_exists($dbFile)) {
    die("Ошибка: Файл базы данных не найден.");
}

try {
    $pdo = new PDO("sqlite:" . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Ошибка подключения к БД: " . $e->getMessage());
}

$stmt = $pdo->query("
    SELECT DISTINCT m.id, m.full_name 
    FROM masters m
    JOIN work_log w ON m.id = w.master_id
    ORDER BY m.id
");
$masters = $stmt->fetchAll();

$masterId = isset($_GET['master_id']) ? trim($_GET['master_id']) : '';
$selectedMaster = null;

if ($masterId !== '' && ctype_digit($masterId)) {
    $masterId = (int)$masterId;
    foreach ($masters as $m) {
        if ($m['id'] === $masterId) {
            $selectedMaster = $masterId;
            break;
        }
    }
}

$sql = "
    SELECT 
        m.id AS master_id,
        m.full_name AS master_name,
        w.completed_at AS work_date,
        s.name AS service_name,
        w.price_charged AS price
    FROM work_log w
    JOIN masters m ON w.master_id = m.id
    JOIN services s ON w.service_id = s.id
";
if ($selectedMaster !== null) {
    $sql .= " WHERE m.id = :master_id";
}
$sql .= " ORDER BY m.full_name, w.completed_at";

$stmt = $pdo->prepare($sql);
if ($selectedMaster !== null) {
    $stmt->bindValue(':master_id', $selectedMaster, PDO::PARAM_INT);
}
$stmt->execute();
$results = $stmt->fetchAll();

$total = 0;
foreach ($results as $row) {
    $total += $row['price'];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>ЛР7: Услуги СТО</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f9f9f9; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; background: #fff; }
        th, td { border: 1px solid #ccc; padding: 8px 12px; text-align: left; }
        th { background-color: #4a90d9; color: white; }
        .total { font-weight: bold; background-color: #e8f4f8; }
        form { margin-bottom: 20px; padding: 15px; background: #fff; border: 1px solid #ddd; }
    </style>
</head>
<body>
    <h1>Список оказанных услуг мастерами СТО</h1>

    <form method="GET">
        <label for="master_id">Фильтр по мастеру:</label>
        <select name="master_id" id="master_id">
            <option value="">-- Все мастера --</option>
            <?php foreach ($masters as $master): ?>
                <option value="<?= htmlspecialchars($master['id']) ?>" 
                    <?= ($selectedMaster === $master['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($master['full_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Показать</button>
    </form>

    <?php if (empty($results)): ?>
        <p style="color: red;">Нет данных об оказанных услугах.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID мастера</th>
                    <th>ФИО мастера</th>
                    <th>Дата</th>
                    <th>Услуга</th>
                    <th>Стоимость (руб.)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($results as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['master_id']) ?></td>
                        <td><?= htmlspecialchars($row['master_name']) ?></td>
                        <td><?= date('Y-m-d H:i', strtotime($row['work_date'])) ?></td>
                        <td><?= htmlspecialchars($row['service_name']) ?></td>
                        <td><?= number_format($row['price'], 2, '.', ' ') ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="total">
                    <td colspan="4" style="text-align: right;">ИТОГО:</td>
                    <td><?= number_format($total, 2, '.', ' ') ?></td>
                </tr>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
