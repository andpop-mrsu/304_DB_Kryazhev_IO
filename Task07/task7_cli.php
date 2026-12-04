<?php
$dbFile = __DIR__ . '/sto.db';
if (!file_exists($dbFile)) {
    die("Ошибка: Файл базы данных не найден: $dbFile\n");
}

try {
    $pdo = new PDO("sqlite:" . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Ошибка подключения к БД: " . $e->getMessage() . "\n");
}

$stmt = $pdo->query("
    SELECT DISTINCT m.id, m.full_name 
    FROM masters m
    JOIN work_log w ON m.id = w.master_id
    ORDER BY m.id

");
$masters = $stmt->fetchAll();

echo "Доступные мастера:\n";
foreach ($masters as $m) {
    echo "  ID: {$m['id']} - {$m['full_name']}\n";
}


echo "\nВведите номер мастера для фильтрации (или нажмите Enter для вывода всех): ";
$input = trim(fgets(STDIN));

$masterId = null;
if ($input !== '') {
    if (!ctype_digit($input)) {
        die("Ошибка: Введите корректный числовой ID.\n");
    }
    $masterId = (int)$input;
    
    // Валидация: есть ли такой мастер
    $valid = false;
    foreach ($masters as $m) {
        if ($m['id'] === $masterId) {
            $valid = true;
            break;
        }
    }
    if (!$valid) {
        die("Ошибка: Мастера с таким ID нет в списке.\n");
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

if ($masterId !== null) {
    $sql .= " WHERE m.id = :master_id";
}

$sql .= " ORDER BY m.full_name, w.completed_at";

$stmt = $pdo->prepare($sql);
if ($masterId !== null) {
    $stmt->bindValue(':master_id', $masterId, PDO::PARAM_INT);
}
$stmt->execute();
$results = $stmt->fetchAll();

if (empty($results)) {
    die("Нет данных об оказанных услугах.\n");
}

function padStr($str, $length, $padType = STR_PAD_RIGHT) {
    $strLen = mb_strlen($str, 'UTF-8');
    $padLen = $length - $strLen;
    if ($padLen < 0) return mb_substr($str, 0, $length, 'UTF-8');
    return $str . str_repeat(' ', $padLen);
}

$lineLength = 92;
echo "\n" . str_repeat("=", $lineLength) . "\n";
echo "| " . padStr("ID", 4) . " | " . padStr("ФИО Мастера", 25) . " | " . padStr("Дата", 18) . " | " . padStr("Услуга", 22) . " | " . padStr("Стоимость", 8) . " |\n";
echo str_repeat("-", $lineLength) . "\n";

$total = 0;
foreach ($results as $row) {
    $idStr = padStr($row['master_id'], 4);
    $nameStr = padStr($row['master_name'], 25);
    $dateStr = padStr(date('Y-m-d H:i', strtotime($row['work_date'])), 18);
    $serviceStr = padStr($row['service_name'], 22);
    $priceStr = padStr(number_format($row['price'], 2, '.', ' '), 8, STR_PAD_LEFT);
    
    echo "| $idStr | $nameStr | $dateStr | $serviceStr | $priceStr |\n";
    $total += $row['price'];
}

echo str_repeat("-", $lineLength) . "\n";
$totalStr = padStr("ИТОГО:", 74);
$totalPriceStr = padStr(number_format($total, 2, '.', ' '), 8, STR_PAD_LEFT);
echo "| $totalStr | $totalPriceStr |\n";
echo str_repeat("=", $lineLength) . "\n";
