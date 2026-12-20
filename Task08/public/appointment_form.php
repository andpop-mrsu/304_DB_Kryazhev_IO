<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getDbConnection();

$sStmt = $pdo->prepare("SELECT id, name, price FROM services ORDER BY name");
$sStmt->execute();
$services = $sStmt->fetchAll();

$cStmt = $pdo->prepare("SELECT id, full_name FROM clients ORDER BY full_name");
$cStmt->execute();
$clients = $cStmt->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $serviceId = (int)($_POST['service_id'] ?? 0);
    $masterId = (int)($_POST['master_id'] ?? 0);
    $clientId = (int)($_POST['client_id'] ?? 0);
    $carId = (int)($_POST['car_id'] ?? 0);
    $date = trim((string)($_POST['date'] ?? ''));
    $time = trim((string)($_POST['time'] ?? ''));

    if ($serviceId <= 0 || $masterId <= 0 || $clientId <= 0 || $carId <= 0 || $date === '' || $time === '') {
        $error = 'Заполните все поля.';
    } else {
        $chk = $pdo->prepare("SELECT 1 FROM master_specializations WHERE master_id = :m AND service_id = :s");
        $chk->execute([':m' => $masterId, ':s' => $serviceId]);
        if (!$chk->fetch()) {
            $error = 'Мастер не оказывает выбранную услугу.';
        } else {
            $apptAt = $date . ' ' . $time . ':00';
            $ins = $pdo->prepare("
                INSERT INTO appointments (client_id, car_id, master_id, service_id, scheduled_at, status)
                VALUES (:c, :car, :m, :s, :a, 'planned')
            ");
            $ins->execute([
                ':c' => $clientId,
                ':car' => $carId,
                ':m' => $masterId,
                ':s' => $serviceId,
                ':a' => $apptAt,
            ]);
            header('Location: index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Предварительная запись</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px; }
        label { display: block; margin-top: 12px; }
        select, input { padding: 5px; min-width: 280px; }
    </style>
</head>
<body>
    <h1>Предварительная запись</h1>
    <p><a href="index.php">← Назад</a></p>
    <?php if ($error !== ''): ?><p style="color:#b91c1c"><?= h($error) ?></p><?php endif; ?>

    <form method="post">
        <label>1. Услуга:
            <select name="service_id" id="service_select" required>
                <option value="">-- выберите услугу --</option>
                <?php foreach ($services as $s): ?>
                    <option value="<?= (int)$s['id'] ?>"><?= h((string)$s['name']) ?> (<?= number_format((float)$s['price'], 0, '.', ' ') ?> руб.)</option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>2. Мастер:
            <select name="master_id" id="master_select" required>
                <option value="">-- сначала выберите услугу --</option>
            </select>
        </label>

        <label>3. Клиент:
            <select name="client_id" id="client_select" required>
                <option value="">-- выберите клиента --</option>
                <?php foreach ($clients as $c): ?>
                    <option value="<?= (int)$c['id'] ?>"><?= h((string)$c['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>4. Автомобиль:
            <select name="car_id" id="car_select" required>
                <option value="">-- сначала выберите клиента --</option>
            </select>
        </label>

        <label>5. Дата:
            <input type="date" name="date" id="date_input" value="<?= h(date('Y-m-d')) ?>" required>
        </label>

        <label>6. Время:
            <select name="time" id="time_select" required>
                <option value="">-- выберите дату и мастера --</option>
            </select>
        </label>

        <p><button type="submit">Записаться</button></p>
    </form>

<script>
const serviceSelect = document.getElementById('service_select');
const masterSelect  = document.getElementById('master_select');
const clientSelect  = document.getElementById('client_select');
const carSelect     = document.getElementById('car_select');
const dateInput     = document.getElementById('date_input');
const timeSelect    = document.getElementById('time_select');

serviceSelect.addEventListener('change', async () => {
    masterSelect.innerHTML = '<option value="">загрузка...</option>';
    timeSelect.innerHTML = '<option value="">--</option>';
    if (!serviceSelect.value) {
        masterSelect.innerHTML = '<option value="">-- сначала выберите услугу --</option>';
        return;
    }
    const r = await fetch(`ajax.php?action=masters&service_id=${serviceSelect.value}`);
    const masters = await r.json();
    masterSelect.innerHTML = '<option value="">-- выберите мастера --</option>';
    for (const m of masters) {
        masterSelect.innerHTML += `<option value="${m.id}">${m.full_name}</option>`;
    }
    if (masters.length === 0) {
        masterSelect.innerHTML = '<option value="">нет мастеров для услуги</option>';
    }
});

clientSelect.addEventListener('change', async () => {
    carSelect.innerHTML = '<option value="">загрузка...</option>';
    if (!clientSelect.value) {
        carSelect.innerHTML = '<option value="">-- сначала выберите клиента --</option>';
        return;
    }
    const r = await fetch(`ajax.php?action=cars&client_id=${clientSelect.value}`);
    const cars = await r.json();
    carSelect.innerHTML = '<option value="">-- выберите автомобиль --</option>';
    for (const c of cars) {
        carSelect.innerHTML += `<option value="${c.id}">${c.brand} ${c.model} (${c.license_plate})</option>`;
    }
    if (cars.length === 0) {
        carSelect.innerHTML = '<option value="">у клиента нет авто</option>';
    }
});

async function loadTimes() {
    if (!masterSelect.value || !dateInput.value) {
        timeSelect.innerHTML = '<option value="">--</option>';
        return;
    }
    timeSelect.innerHTML = '<option value="">загрузка...</option>';
    const r = await fetch(`ajax.php?action=times&master_id=${masterSelect.value}&date=${dateInput.value}`);
    const times = await r.json();
    timeSelect.innerHTML = '<option value="">-- выберите время --</option>';
    for (const t of times) {
        timeSelect.innerHTML += `<option value="${t}">${t}</option>`;
    }
    if (times.length === 0) {
        timeSelect.innerHTML = '<option value="">нет свободного времени</option>';
    }
}

masterSelect.addEventListener('change', loadTimes);
dateInput.addEventListener('change', loadTimes);
</script>
</body>
</html>
