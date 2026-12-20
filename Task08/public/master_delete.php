<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = getDbConnection();
$id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT * FROM masters WHERE id = :id");
$stmt->execute([':id' => $id]);
$master = $stmt->fetch();

if (!$master) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['confirm'] ?? '') === 'yes') {
    try {
        $del = $pdo->prepare("DELETE FROM masters WHERE id = :id");
        $del->execute([':id' => $id]);
        header('Location: index.php');
        exit;
    } catch (Throwable $e) {
        $error = 'Нельзя удалить мастера: есть связанные записи (работы/записи). ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head><meta charset="UTF-8"><title>Удаление мастера</title></head>
<body style="font-family: Arial, sans-serif; margin: 24px;">
    <h1>Подтверждение удаления</h1>
    <?php if ($error !== ''): ?><p style="color:#b91c1c"><?= h($error) ?></p><?php endif; ?>
    <p>Удалить мастера <strong><?= h((string)$master['full_name']) ?></strong>?</p>
    <form method="post">
        <button type="submit" name="confirm" value="yes">Удалить</button>
        <a href="index.php">Отмена</a>
    </form>
</body>
</html>
