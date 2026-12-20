<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getDbConnection();
$masterId = isset($_GET['master_id']) && ctype_digit((string)$_GET['master_id']) ? (int)$_GET['master_id'] : 0;
$id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT * FROM master_schedule WHERE id = :id AND master_id = :m");
$stmt->execute([':id' => $id, ':m' => $masterId]);
$slot = $stmt->fetch();
if (!$slot) {
    header('Location: schedule_list.php?master_id=' . $masterId);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['confirm'] ?? '') === 'yes') {
    $del = $pdo->prepare("DELETE FROM master_schedule WHERE id = :id AND master_id = :m");
    $del->execute([':id' => $id, ':m' => $masterId]);
    header('Location: schedule_list.php?master_id=' . $masterId);
    exit;
}

$days = [0=>'Пн',1=>'Вт',2=>'Ср',3=>'Чт',4=>'Пт',5=>'Сб',6=>'Вс'];
?>
<!DOCTYPE html>
<html lang="ru">
<head><meta charset="UTF-8"><title>Удаление слота</title></head>
<body style="font-family: Arial, sans-serif; margin: 24px;">
    <h1>Подтверждение удаления</h1>
    <p>Удалить слот: <?= h($days[(int)$slot['weekday']] ?? '') ?>,
        <?= h((string)$slot['start_time']) ?>–<?= h((string)$slot['end_time']) ?>?</p>
    <form method="post">
        <button type="submit" name="confirm" value="yes">Удалить</button>
        <a href="schedule_list.php?master_id=<?= (int)$masterId ?>">Отмена</a>
    </form>
</body>
</html>
