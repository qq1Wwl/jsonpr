<?php
require_once 'config/database.php';
require_once 'includes/header.php';

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$user_name = $_SESSION['user_name'];
?>

<div class="card">
    <h2>Личный кабинет</h2>
    <p>Добро пожаловать, <strong><?= htmlspecialchars($user_name) ?></strong>!</p>
    <p>Роль: <strong><?= htmlspecialchars($user_role) ?></strong></p>
</div>

<?php if ($user_role === 'admin'): ?>
    <!-- АДМИНИСТРАТОР -->
    <div class="card">
        <h3>Управление пользователями</h3>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Фамилия</th>
                    <th>Имя</th>
                    <th>Отчество</th>
                    <th>Email</th>
                    <th>Логин</th>
                    <th>Роль</th>
                    <th>Дата регистрации</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $users = $pdo->query("
                    SELECT id, last_name, first_name, middle_name, email, login, role, created_at 
                    FROM users 
                    ORDER BY id
                ")->fetchAll();
                
                foreach ($users as $user):
                ?>
                    <tr>
                        <td><?= $user['id'] ?></td>
                        <td><?= htmlspecialchars($user['last_name']) ?></td>
                        <td><?= htmlspecialchars($user['first_name']) ?></td>
                        <td><?= htmlspecialchars($user['middle_name'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td><?= htmlspecialchars($user['login']) ?></td>
                        <td><?= htmlspecialchars($user['role']) ?></td>
                        <td><?= date('d.m.Y H:i', strtotime($user['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h3>Все курсы в системе</h3>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Название</th>
                    <th>Преподаватель</th>
                    <th>Студентов</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $courses = $pdo->query("
                    SELECT c.id, c.title, 
                           u.last_name || ' ' || u.first_name AS teacher_name,
                           COUNT(cs.student_id) AS student_count
                    FROM courses c
                    JOIN users u ON c.teacher_id = u.id
                    LEFT JOIN course_schedule cs ON c.id = cs.course_id
                    GROUP BY c.id, c.title, u.last_name, u.first_name
                    ORDER BY c.id
                ")->fetchAll();
                
                foreach ($courses as $course):
                ?>
                    <tr>
                        <td><?= $course['id'] ?></td>
                        <td><?= htmlspecialchars($course['title']) ?></td>
                        <td><?= htmlspecialchars($course['teacher_name']) ?></td>
                        <td><?= $course['student_count'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php elseif ($user_role === 'teacher'): ?>
    <!-- ПРЕПОДАВАТЕЛЬ -->
    <div class="card">
        <h3>Мои курсы</h3>
        <?php
        $my_courses = $pdo->prepare("
            SELECT c.*, COUNT(cs.student_id) AS student_count
            FROM courses c
            LEFT JOIN course_schedule cs ON c.id = cs.course_id
            WHERE c.teacher_id = ?
            GROUP BY c.id
            ORDER BY c.id
        ");
        $my_courses->execute([$user_id]);
        $courses = $my_courses->fetchAll();
        ?>
        
        <?php if ($courses): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Название</th>
                        <th>Описание</th>
                        <th>Студентов</th>
                        <th>Дата создания</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($courses as $course): ?>
                        <tr>
                            <td><?= $course['id'] ?></td>
                            <td><?= htmlspecialchars($course['title']) ?></td>
                            <td><?= htmlspecialchars($course['description'] ?? '-') ?></td>
                            <td><?= $course['student_count'] ?></td>
                            <td><?= date('d.m.Y', strtotime($course['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>У вас пока нет созданных курсов. <a href="courses.php">Создать курс</a></p>
        <?php endif; ?>
    </div>

<?php elseif ($user_role === 'student'): ?>
    <!-- СТУДЕНТ -->
    <div class="card">
        <h3>Моё расписание</h3>
        <?php
        $schedule = $pdo->prepare("
            SELECT cs.weekday, cs.start_time, cs.end_time, cs.room,
                   c.title AS course_title,
                   u.last_name || ' ' || u.first_name AS teacher_name
            FROM course_schedule cs
            JOIN courses c ON cs.course_id = c.id
            JOIN users u ON c.teacher_id = u.id
            WHERE cs.student_id = ?
            ORDER BY 
                CASE cs.weekday
                    WHEN 'Monday' THEN 1 
                    WHEN 'Tuesday' THEN 2 
                    WHEN 'Wednesday' THEN 3 
                    WHEN 'Thursday' THEN 4 
                    WHEN 'Friday' THEN 5 
                    WHEN 'Saturday' THEN 6
                END, 
                cs.start_time
        ");
        $schedule->execute([$user_id]);
        $lessons = $schedule->fetchAll();
        ?>
        
        <?php if ($lessons): ?>
            <table>
                <thead>
                    <tr>
                        <th>День недели</th>
                        <th>Время</th>
                        <th>Курс</th>
                        <th>Преподаватель</th>
                        <th>Аудитория</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $days = [
                        'Monday' => 'Понедельник',
                        'Tuesday' => 'Вторник',
                        'Wednesday' => 'Среда',
                        'Thursday' => 'Четверг',
                        'Friday' => 'Пятница',
                        'Saturday' => 'Суббота'
                    ];
                    foreach ($lessons as $lesson): 
                    ?>
                        <tr>
                            <td><?= $days[$lesson['weekday']] ?></td>
                            <td><?= substr($lesson['start_time'], 0, 5) ?> - <?= substr($lesson['end_time'], 0, 5) ?></td>
                            <td><?= htmlspecialchars($lesson['course_title']) ?></td>
                            <td><?= htmlspecialchars($lesson['teacher_name']) ?></td>
                            <td><?= htmlspecialchars($lesson['room'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="message info">У вас пока нет занятий в расписании. <a href="schedule.php">Записаться на курс</a></div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3>Мои курсы</h3>
        <?php
        $my_courses = $pdo->prepare("
            SELECT DISTINCT c.id, c.title, c.description,
                   u.last_name || ' ' || u.first_name AS teacher_name
            FROM course_schedule cs
            JOIN courses c ON cs.course_id = c.id
            JOIN users u ON c.teacher_id = u.id
            WHERE cs.student_id = ?
            ORDER BY c.id
        ");
        $my_courses->execute([$user_id]);
        $courses = $my_courses->fetchAll();
        ?>
        
        <?php if ($courses): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Название</th>
                        <th>Преподаватель</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($courses as $course): ?>
                        <tr>
                            <td><?= $course['id'] ?></td>
                            <td><?= htmlspecialchars($course['title']) ?></td>
                            <td><?= htmlspecialchars($course['teacher_name']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Вы ещё не записаны ни на один курс.</p>
        <?php endif; ?>
    </div>

<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>