<?php require_once 'includes/header.php'; ?>

<div class="card">
    <h1>Добро пожаловать в систему управления обучением</h1>
    <p style="font-size: 1.1rem; margin: 1rem 0;">
        Это платформа для организации учебного процесса. Здесь вы можете:
    </p>
    <ul style="margin-left: 2rem; line-height: 2;">
        <li>Просматривать доступные курсы</li>
        <li>Составлять и просматривать расписание занятий</li>
        <li>Управлять учебным процессом (для преподавателей)</li>
        <li>Администрировать систему (для администраторов)</li>
    </ul>
    
    <?php if (!isset($_SESSION['user_id'])): ?>
        <p style="margin-top: 2rem;">
            <a href="register.php" class="btn-register" style="padding: 0.8rem 2rem; display: inline-block;">Зарегистрироваться</a>
            <span style="margin: 0 1rem;">или</span>
            <a href="login.php">Войти в систему</a>
        </p>
    <?php endif; ?>
</div>

<?php if (isset($_SESSION['user_id'])): ?>
    <div class="card">
        <h3>Быстрые действия</h3>
        <p>
            <?php if ($_SESSION['user_role'] === 'student'): ?>
                <a href="schedule.php">📅 Моё расписание</a> | 
                <a href="courses.php">📚 Доступные курсы</a>
            <?php elseif ($_SESSION['user_role'] === 'teacher'): ?>
                <a href="courses.php">📚 Мои курсы</a> | 
                <a href="dashboard.php">👨‍🏫 Панель преподавателя</a>
            <?php elseif ($_SESSION['user_role'] === 'admin'): ?>
                <a href="dashboard.php">⚙️ Панель администратора</a> | 
                <a href="courses.php">📚 Все курсы</a>
            <?php endif; ?>
        </p>
    </div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>