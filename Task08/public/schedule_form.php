<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getDbConnection();
$masterId = isset($_GET['master_id']) && ctype_digit((string)$_GET['master_id']) ? (int)$_GET['master_id'] : 0;
$id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : null;

$mStmt = $pdo->prepare("SELECT * FROM masters WHERE id = :id");
$mStmt->execute([':id' => $masterId]);
$master = $mStmt->fetch();
if (!$master) {
    header('Location: index.php');
    exit;
}

$slot = [
    'id' => 0,
    'weekday' => 0,
    'start_time' => '09:00',
    'end_time' => '18:00',
];

if ($id !== null) {
    $stmt = $pdo->prepare("SELECT * FROM master_schedule WHERE id = :id AND master_id = :m");
    $stmt->execute([':id' => $id, ':m' => $masterId]);
    $row = $stmt->fetch();
    if ($row) {
        $slot = $row;
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $weekday = (int)($_POST['weekday'] ?? 0);
    $start = trim((string)($_POST['start_time'] ?? ''));
    $end = trim((string)($_POST['end_time'] ?? ''));

    $slot['weekday'] = $weekday;
    $slot['start_time'] = $start;
    $slot['end_time'] = $end;

    if ($weekday < 0 || $weekday > 6 || $start === '' || $end === '') {
        $error = 'Заполните все поля корректно.';
    } elseif ($start >= $end) {
        $error = 'Время окончания должно быть позже начала.';
    } else {
        try {
            if ($id !== null) {
                $stmt = $pdo->prepare("
                    UPDATE master_schedule
                    SET weekday = :w, start_time = :s, end_time = :e
                    WHERE id = :id AND master_id = :m
                ");
                $stmt->execute([':w' => $weekday, ':s' => $start, ':e' => $end, ':id' => $id, ':m' => $masterId]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO master_schedule (master_id, weekday, start_time, end_time)
                    VALUES (:m, :w, :s, :e)
                ");
                $stmt->execute([':m' => $masterId, ':w' => $weekday, ':s' => $start, ':e' => $end]);
            }
            header('Location: schedule_list.php?master_id=' . $masterId);
            exit;
        } catch (Throwable $e) {
            $error = 'Ошибка сохранения: ' . $e->getMessage();
        }
    }
}

$days = [0=>'Понедельник',1=>'Вторник',2=>'Среда',3=>'Четверг',4=>'Пятница',5=>'Суббота',6=>'Воскресенье'];
?>
<!DOCTYPE html>
<html lang="ru">
<head><meta charset="UTF-8"><title>Слот графика</title></head>
<body style="font-family: Arial, sans-serif; margin: 24px;">
    <h1><?= $id !== null ? 'Редактирование' : 'Добавление' ?> слота — <?= h((string)$master['full_name']) ?></h1>
    <?php if ($error !== ''): ?><p style="color:#b91c1c"><?= h($error) ?></p><?php endif; ?>

    <form method="post">
        <p>День:
            <select name="weekday">
                <?php foreach ($days as $k => $v): ?>
                    <option value="<?= (int)$k ?>" <?= (int)$slot['weekday'] === $k ? 'selected' : '' ?>><?= h($v) ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>Начало: <input type="time" name="start_time" value="<?= h((string)$slot['start_time']) ?>"></p>
        <p>Конец:  <input type="time" name="end_time" value="<?= h((string)$slot['end_time']) ?>"></p>
        <button type="submit">Сохранить</button>
        <a href="schedule_list.php?master_id=<?= (int)$masterId ?>">Отмена</a>
    </form>
</body>
</html>
