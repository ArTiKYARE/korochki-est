<?php
$host = 'localhost';
$dbname = 'korochki_est';
$username = 'root';      // замените на вашего пользователя phpMyAdmin
$password = '';          // замените на ваш пароль phpMyAdmin

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Ошибка подключения к БД: " . $e->getMessage());
}

session_start();

// Проверка авторизации
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Проверка админа
function isAdmin() {
    return isset($_SESSION['login']) && $_SESSION['login'] === 'Admin';
}

// Редирект если не авторизован
function requireAuth() {
    if (!isLoggedIn()) {
        header('Location: index.php');
        exit;
    }
}

// Редирект если не админ
function requireAdmin() {
    if (!isAdmin()) {
        header('Location: dashboard.php');
        exit;
    }
}
?>