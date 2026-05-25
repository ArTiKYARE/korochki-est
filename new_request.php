<?php
require_once 'db.php';
requireAuth();

$errors = [];
$success = false;

$courses = [
    'Основы алгоритмизации и программирования',
    'Основы веб-дизайна',
    'Основы проектирования баз данных'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_name = $_POST['course_name'] ?? '';
    $start_date = $_POST['start_date'] ?? '';
    $payment_method = $_POST['payment_method'] ?? '';
    
    if (empty($course_name) || !in_array($course_name, $courses)) {
        $errors[] = 'Выберите курс из списка';
    }
    
    if (empty($start_date)) {
        $errors[] = 'Укажите дату начала';
    } else {
        // Проверка формата ДД.ММ.ГГГГ
        if (!preg_match('/^\d{2}\.\d{2}\.\d{4}$/', $start_date)) {
            $errors[] = 'Дата должна быть в формате ДД.ММ.ГГГГ';
        } else {
            $parts = explode('.', $start_date);
            $start_date_sql = $parts[2] . '-' . $parts[1] . '-' . $parts[0];
        }
    }
    
    if (empty($payment_method) || !in_array($payment_method, ['cash', 'phone_transfer'])) {
        $errors[] = 'Выберите способ оплаты';
    }
    
    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO requests (user_id, course_name, start_date, payment_method) VALUES (?, ?, ?, ?)");
        try {
            $stmt->execute([$_SESSION['user_id'], $course_name, $start_date_sql, $payment_method]);
            $success = true;
        } catch (PDOException $e) {
            $errors[] = 'Ошибка при сохранении: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Корочки.есть - Новая заявка</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>📚 Новая заявка</h1>
        
        <?php if ($success): ?>
            <div class="message message-success">
                Заявка успешно отправлена! <a href="dashboard.php">Вернуться к заявкам</a>
            </div>
        <?php else: ?>
            <?php foreach ($errors as $error): ?>
                <div class="message message-error"><?= $error ?></div>
            <?php endforeach; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="course_name">Наименование курса</label>
                    <select id="course_name" name="course_name" required>
                        <option value="">-- Выберите курс --</option>
                        <?php foreach ($courses as $course): ?>
                            <option value="<?= $course ?>" <?= ($_POST['course_name'] ?? '') === $course ? 'selected' : '' ?>>
                                <?= $course ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="start_date">Желаемая дата начала (ДД.ММ.ГГГГ)</label>
                    <input type="text" id="start_date" name="start_date" required
                           placeholder="01.09.2026"
                           value="<?= htmlspecialchars($_POST['start_date'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label>Способ оплаты</label>
                    <div style="display: flex; gap: 20px; margin-top: 8px;">
                        <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;">
                            <input type="radio" name="payment_method" value="cash" 
                                <?= ($_POST['payment_method'] ?? '') === 'cash' ? 'checked' : '' ?> required>
                            Наличными
                        </label>
                        <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;">
                            <input type="radio" name="payment_method" value="phone_transfer"
                                <?= ($_POST['payment_method'] ?? '') === 'phone_transfer' ? 'checked' : '' ?> required>
                            Перевод по номеру телефона
                        </label>
                    </div>
                </div>
                
                <button type="submit">Отправить заявку</button>
            </form>
            
            <div class="link">
                <a href="dashboard.php">← Назад к заявкам</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>