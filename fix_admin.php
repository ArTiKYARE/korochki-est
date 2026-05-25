<?php
require_once 'db.php';

// Удаляем старого админа
$pdo->prepare("DELETE FROM users WHERE login = ?")->execute(['Admin']);

// Генерируем правильный хеш для пароля "KorokNET"
$password = 'KorokNET';
$hash = password_hash($password, PASSWORD_DEFAULT);

// Создаем админа с правильным хешем
$stmt = $pdo->prepare("INSERT INTO users (login, password, full_name, phone, email) VALUES (?, ?, ?, ?, ?)");
$stmt->execute(['Admin', $hash, 'Администратор', '8(999)999-99-99', 'admin@korochki.ru']);

echo "✅ Администратор создан!<br>";
echo "Логин: Admin<br>";
echo "Пароль: KorokNET<br>";
echo "Хеш: " . $hash . "<br><br>";

// Проверяем
$check = password_verify('KorokNET', $hash);
echo "Проверка пароля: " . ($check ? "✅ ВЕРНО" : "❌ НЕВЕРНО") . "<br><br>";
echo "<b>Удалите этот файл (fix_admin.php) после использования!</b>";
?>