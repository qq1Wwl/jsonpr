<?php
require_once 'config/database.php';

// Удаляем старого админа если есть
$pdo->exec("DELETE FROM users WHERE login = 'admin'");

// Создаём нового админа с точно правильным хешем
$login = 'admin';
$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("INSERT INTO users (last_name, first_name, middle_name, email, login, password_hash, role) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->execute(['Админов', 'Админ', 'Админович', 'admin@lms.ru', $login, $hash, 'admin']);

echo "<h2>Администратор создан!</h2>";
echo "<p>Логин: <b>admin</b></p>";
echo "<p>Пароль: <b>admin123</b></p>";
echo "<p>Хеш: " . $hash . "</p>";
echo "<p><a href='login.php'>Перейти на страницу входа</a></p>";


$pdo->exec("DELETE FROM users WHERE login IN ('teacher', 'student')");

$stmt = $pdo->prepare("INSERT INTO users (last_name, first_name, email, login, password_hash, role) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->execute(['Петрова', 'Мария', 'teacher@lms.ru', 'teacher', $hash, 'teacher']);
$stmt->execute(['Сидоров', 'Алексей', 'student@lms.ru', 'student', $hash, 'student']);

echo "<p style='color:green'>✅ Все пользователи пересозданы с новыми паролями!</p>";
?>