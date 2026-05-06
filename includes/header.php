<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LMS - Система управления обучением</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header>
        <div class="header-top">
            <h1 class="logo">LMS Система</h1>
            <div class="user-info">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span>👤 <?= htmlspecialchars($_SESSION['user_name']) ?> (<?= htmlspecialchars($_SESSION['user_role']) ?>)</span>
                    <a href="logout.php" class="btn-logout">Выйти</a>
                <?php else: ?>
                    <a href="login.php" class="btn-login">Войти</a>
                    <a href="register.php" class="btn-register">Регистрация</a>
                <?php endif; ?>
            </div>
        </div>
        <nav class="main-nav">
            <ul>
                <li><a href="index.php">Главная</a></li>
                <li><a href="courses.php">Курсы</a></li>
                <li><a href="schedule.php">Расписание</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li><a href="dashboard.php">Личный кабинет</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>
    <main class="container">