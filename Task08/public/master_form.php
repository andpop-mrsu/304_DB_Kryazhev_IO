<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getDbConnection();

$services = $pdo->prepare("SELECT id, name, price FROM services ORDER BY name");
$services->execute();
$allServices = $services->fetchAll();

$id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : null;
$error = '';

$master = [
    'id' => 0,
    'full_name' => '',
    'phone' => '',
    'salary_percent' => 30.0,
    'is_active' => 1,
];

$selectedServices = [];
if ($id !== null) {
    $stmt = $pdo->prepare("SELECT * FROM masters WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    if (!$row) {
        header('Location: index.php');
        exit;
    }
    $master = $row;

    $ms = $pdo->prepare("SELECT service_id FROM master_specializations WHERE master_id = :m");
    $ms->execute([':m' => $id]);
    $selectedServices = array_map('intval', array_column($ms->fetchAll(), 'service_id'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $master['full_name'] = trim((string)($_POST['full_name'] ?? ''));
    $master['phone'] = trim((string)($_POST['phone'] ?? ''));
    $master['salary_percent'] = (float)($_POST['salary_percent'] ?? 30);
    $master['is_active'] = isset($_POST['is_active']) ? 1 : 0;
    $postedServices = array_map('intval', $_POST['services'] ?? []);

    if ($master['full_name'] === '') {
        $error = 'Введите ФИО мастера.';
    } elseif ($master['salary_percent'] < 0 || $master['salary_percent'] > 100) {
        $error = 'Процент зарплаты должен быть от 0 до 100.';
    } else {
        try {
            if ($id !== null) {
                $stmt = $pdo->prepare("
                    UPDATE masters
                    SET full_name = :fn, phone = :ph, salary_percent = :sp, is_active = :ia
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':fn' => $master['full_name'],
                    ':ph' => $master['phone'] !== '' ? $master['phone'] : null,
                    ':sp' => $master['salary_percent'],
                    ':ia' => $master['is_active'],
                    ':id' => $id,
                ]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO masters (full_name, phone, salary_percent, is_active)
                    VALUES (:fn, :ph, :sp, :ia)
                ");
                $stmt->execute([
                    ':fn' => $master['full_name'],
                    ':ph' => $master['phone'] !== '' ? $master['phone'] : null,
                    ':sp' => $master['salary_percent'],
                    ':ia' => $master['is_active'],
                ]);
                $id = (int)$pdo->lastInsertId();
            }

            $del = $pdo->prepare("DELETE FROM master_specializations WHERE master_id = :m");
            $del->execute([':m' => $id]);

            $ins = $pdo->prepare("INSERT INTO master_specializations (master_id, service_id) VALUES (:m, :s)");
            foreach ($postedServices as $sid) {
                $ins->execute([':m' => $id, ':s' => $sid]);
            }

            header('Location: index.php');
            exit;
        } catch (Throwable $e) {
            $error = 'Ошибка сохранения: ' . $e->getMessage();
        }
    }
    $selectedServices = $postedServices;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= $id !== null ? 'Редактирование мастера' : 'Добавление мастера' ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px; color: #1e293b; }
        label { display: block; margin-top: 12px; }
        .error { color: #b91c1c; margin-bottom: 12px; }
        .services label { display: inline-block; margin-right: 14px; margin-top: 4px; }
        .services { margin-top: 12px; }
    </style>
</head>
<body>
    <h1><?= $id !== null ? 'Редактирование мастера' : 'Добавление мастера' ?></h1>
    <?php if ($error !== ''): ?><div class="error"><?= h($error) ?></div><?php endif; ?>

    <form method="post">
        <label>ФИО:
            <input type="text" name="full_name" value="<?= h((string)$master['full_name']) ?>" required>
        </label>

        <label>Телефон:
            <input type="text" name="phone" value="<?= h((string)($master['phone'] ?? '')) ?>">
        </label>

        <label>Процент от выручки (0–100):
            <input type="number" step="0.1" name="salary_percent" min="0" max="100"
                   value="<?= h((string)$master['salary_percent']) ?>">
        </label>

        <label>
            <input type="checkbox" name="is_active" value="1" <?= (int)$master['is_active'] === 1 ? 'checked' : '' ?>>
            Активен
        </label>

        <fieldset class="services">
            <legend>Услуги (специализации мастера)</legend>
            <?php foreach ($allServices as $s): ?>
                <label>
                    <input type="checkbox" name="services[]" value="<?= (int)$s['id'] ?>"
                        <?= in_array((int)$s['id'], $selectedServices, true) ? 'checked' : '' ?>>
                    <?= h((string)$s['name']) ?>
                </label>
            <?php endforeach; ?>
        </fieldset>

        <div style="margin-top: 18px;">
            <button type="submit">Сохранить</button>
            <a href="index.php">Отмена</a>
        </div>
    </form>
</body>
</html>
