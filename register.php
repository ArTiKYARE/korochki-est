<?php
require_once 'db.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    // Валидация логина
    if (!preg_match('/^[a-zA-Z0-9]{6,}$/', $login)) {
        $errors['login'] = 'Логин: только латиница и цифры, минимум 6 символов';
    } else {
        // Проверка уникальности
        $stmt = $pdo->prepare("SELECT id FROM users WHERE login = ?");
        $stmt->execute([$login]);
        if ($stmt->fetch()) {
            $errors['login'] = 'Этот логин уже занят';
        }
    }
    
    // Валидация пароля
    if (strlen($password) < 8) {
        $errors['password'] = 'Пароль должен быть не менее 8 символов';
    }
    
    // Валидация ФИО
    if (!preg_match('/^[а-яА-ЯёЁ\s]+$/u', $full_name) || empty($full_name)) {
        $errors['full_name'] = 'ФИО: только кириллица и пробелы';
    }
    
    // Валидация телефона
    if (!preg_match('/^8\(\d{3}\)\d{3}-\d{2}-\d{2}$/', $phone)) {
        $errors['phone'] = 'Формат: 8(XXX)XXX-XX-XX';
    }
    
    // Валидация email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Введите корректный email';
    }
    
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (login, password, full_name, phone, email) VALUES (?, ?, ?, ?, ?)");
        
        try {
            $stmt->execute([$login, $hashed_password, $full_name, $phone, $email]);
            $success = true;
        } catch (PDOException $e) {
            $errors['general'] = 'Ошибка при регистрации: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Корочки.есть - Регистрация</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>📝 Регистрация</h1>
        
        <?php if ($success): ?>
            <div class="message message-success">
                Регистрация успешна! <a href="index.php">Войти</a>
            </div>
        <?php else: ?>
            <?php if (isset($errors['general'])): ?>
                <div class="message message-error"><?= $errors['general'] ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" id="registerForm">
                <div class="form-group">
                    <label for="login">Логин (латиница и цифры, мин. 6)</label>
                    <input type="text" id="login" name="login" required
                           class="<?= isset($errors['login']) ? 'error' : '' ?>"
                           value="<?= htmlspecialchars($_POST['login'] ?? '') ?>">
                    <div class="error-text <?= isset($errors['login']) ? 'show' : '' ?>">
                        <?= $errors['login'] ?? '' ?>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="password">Пароль (мин. 8 символов)</label>
                    <input type="password" id="password" name="password" required
                           class="<?= isset($errors['password']) ? 'error' : '' ?>">
                    <div class="error-text <?= isset($errors['password']) ? 'show' : '' ?>">
                        <?= $errors['password'] ?? '' ?>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="full_name">ФИО (кириллица)</label>
                    <input type="text" id="full_name" name="full_name" required
                           class="<?= isset($errors['full_name']) ? 'error' : '' ?>"
                           value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
                    <div class="error-text <?= isset($errors['full_name']) ? 'show' : '' ?>">
                        <?= $errors['full_name'] ?? '' ?>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="phone">Телефон (8(XXX)XXX-XX-XX)</label>
                    <input type="text" id="phone" name="phone" required
                           placeholder="8(999)123-45-67"
                           class="<?= isset($errors['phone']) ? 'error' : '' ?>"
                           value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                    <div class="error-text <?= isset($errors['phone']) ? 'show' : '' ?>">
                        <?= $errors['phone'] ?? '' ?>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required
                           class="<?= isset($errors['email']) ? 'error' : '' ?>"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    <div class="error-text <?= isset($errors['email']) ? 'show' : '' ?>">
                        <?= $errors['email'] ?? '' ?>
                    </div>
                </div>
                
                <button type="submit">Создать пользователя</button>
            </form>
            
            <div class="link">
                Уже есть аккаунт? <a href="index.php">Авторизация</a>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
    // Маска для телефона
    document.getElementById('phone').addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '');
        if (value.length > 0) {
            if (value[0] !== '8') value = '8' + value;
            let formatted = '8';
            if (value.length > 1) formatted += '(' + value.substring(1, 4);
            if (value.length >= 4) formatted += ')';
            if (value.length > 4) formatted += value.substring(4, 7);
            if (value.length >= 7) formatted += '-';
            if (value.length > 7) formatted += value.substring(7, 9);
            if (value.length >= 9) formatted += '-';
            if (value.length > 9) formatted += value.substring(9, 11);
            e.target.value = formatted;
        }
    });
    </script>
</body>
</html>