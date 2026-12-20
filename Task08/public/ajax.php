<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getDbConnection();
header('Content-Type: application/json; charset=utf-8');

$action = (string)($_GET['action'] ?? '');

if ($action === 'masters') {
    $serviceId = (int)($_GET['service_id'] ?? 0);
    $stmt = $pdo->prepare("
        SELECT m.id, m.full_name
        FROM master_specializations ms
        JOIN masters m ON m.id = ms.master_id
        WHERE ms.service_id = :s AND m.is_active = 1
        ORDER BY m.full_name
    ");
    $stmt->execute([':s' => $serviceId]);
    echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'times') {
    $masterId = (int)($_GET['master_id'] ?? 0);
    $date = (string)($_GET['date'] ?? date('Y-m-d'));

    // weekday: 0=Пн ... 6=Вс. PHP date('N') даёт 1=Пн ... 7=Вс
    $dow = ((int)date('N', strtotime($date))) - 1;

    $stmt = $pdo->prepare("
        SELECT start_time, end_time FROM master_schedule
        WHERE master_id = :m AND weekday = :w
        ORDER BY start_time
    ");
    $stmt->execute([':m' => $masterId, ':w' => $dow]);
    $slots = $stmt->fetchAll();

    $times = [];
    foreach ($slots as $slot) {
        $t = strtotime((string)$slot['start_time']);
        $end = strtotime((string)$slot['end_time']);
        while ($t < $end) {
            $times[] = date('H:i', $t);
            $t += 3600; // шаг 1 час
        }
    }

    // Убираем занятые слоты
    $busyStmt = $pdo->prepare("
        SELECT scheduled_at FROM appointments
        WHERE master_id = :m
          AND date(scheduled_at) = :d
          AND status <> 'cancelled'
    ");
    $busyStmt->execute([':m' => $masterId, ':d' => $date]);
    $busy = [];
    foreach ($busyStmt->fetchAll() as $b) {
        $busy[] = date('H:i', strtotime((string)$b['scheduled_at']));
    }
    $times = array_values(array_diff($times, $busy));

    echo json_encode($times);
    exit;
}

if ($action === 'cars') {
    $clientId = (int)($_GET['client_id'] ?? 0);
    $stmt = $pdo->prepare("
        SELECT id, brand, model, license_plate
        FROM cars
        WHERE client_id = :c
        ORDER BY brand, model
    ");
    $stmt->execute([':c' => $clientId]);
    echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(400);
echo json_encode(['error' => 'unknown action']);
