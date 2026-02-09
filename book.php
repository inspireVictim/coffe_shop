<?php
require_once __DIR__ . '/db.php';

// Сюда попадает форма бронирования, ничего лишнего
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Забираю данные из формы и подчищаю пробелы
$name  = trim($_POST['name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$date  = trim($_POST['date'] ?? '');
$time  = trim($_POST['time'] ?? '');

$errors = [];

// Минимальная валидация, чтобы совсем уж пустые заявки не писать в БД
if ($name === '') {
    $errors[] = 'Пожалуйста, укажите имя.';
}

if ($phone === '') {
    $errors[] = 'Пожалуйста, укажите телефон.';
}

if ($date === '') {
    $errors[] = 'Пожалуйста, выберите дату.';
}

if ($time === '') {
    $errors[] = 'Пожалуйста, выберите время.';
}

$success = false;

if (empty($errors)) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO reservations (customer_name, phone, date, time)
            VALUES (:name, :phone, :date, :time)
        ");

        $stmt->execute([
            ':name'  => $name,
            ':phone' => $phone,
            ':date'  => $date,
            ':time'  => $time,
        ]);

        $success = true;
    } catch (PDOException $e) {
        $errors[] = 'Не удалось сохранить бронь: ' .
            htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Бронирование — Coffee Place</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Google Fonts (та же, что и на главной) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="style.css">
</head>
<body class="page-simple">
    <div class="container simple-container">
        <div class="card">
            <?php if ($success): ?>
                <h1 class="section-title">Спасибо за бронь!</h1>
                <p>
                    Ваша заявка на столик принята.
                    Мы свяжемся с вами по телефону
                    <strong><?php echo htmlspecialchars($phone, ENT_QUOTES, 'UTF-8'); ?></strong>
                    для подтверждения.
                </p>
                <p>
                    Дата: <strong><?php echo htmlspecialchars($date, ENT_QUOTES, 'UTF-8'); ?></strong><br>
                    Время: <strong><?php echo htmlspecialchars($time, ENT_QUOTES, 'UTF-8'); ?></strong>
                </p>
                <a href="index.php" class="btn primary">Вернуться на главную</a>
            <?php else: ?>
                <h1 class="section-title">Ошибка при бронировании</h1>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <ul>
                            <?php foreach ($errors as $err): ?>
                                <li><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <a href="index.php#booking" class="btn primary">Вернуться к форме</a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

