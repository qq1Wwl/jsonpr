<?php
require_once 'config/database.php';
require_once 'includes/header.php';

$success = '';
$error = '';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user_role === 'student') {
    $course_id = $_POST['course_id'];
    $weekday = $_POST['weekday'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $room = trim($_POST['room'] ?? '');

    if (empty($course_id) || empty($weekday) || empty($start_time) || empty($end_time)) {
        $error = 'Заполните все обязательные поля';
    } elseif ($start_time >= $end_time) {
        $error = 'Время начала должно быть меньше времени окончания';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO course_schedule (course_id, student_id, weekday, start_time, end_time, room) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$course_id, $user_id, $weekday, $start_time, $end_time, $room]);
            $success = 'Вы успешно записаны на курс!';
        } catch (PDOException $e) {
            if ($e->getCode() == 23505) {
                $error = 'У вас уже есть занятие на это время в этот день';
            } else {
                $error = 'Ошибка при записи: ' . $e->getMessage();
            }
        }
    }
}
?>

<div class="card">
    <h2>Расписание занятий</h2>
    
    <?php if ($success): ?>
        <div class="message success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="message error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
</div>

<?php if ($user_role === 'student'): ?>
    <!-- СТУДЕНТ: своё расписание + запись -->
    <div class="card">
        <h3>Моё расписание</h3>
        <?php
        $schedule = $pdo->prepare("
            SELECT cs.*, c.title AS course_title,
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
                        <th>ID</th>
                        <th>День недели</th>
                        <th>Время</th>
                        <th>Курс</th>
                        <th>Преподаватель</th>
                        <th>Аудитория</th>
                        <th>Дата записи</th>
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
                            <td><?= $lesson['id'] ?></td>
                            <td><?= $days[$lesson['weekday']] ?></td>
                            <td><?= substr($lesson['start_time'], 0, 5) ?> - <?= substr($lesson['end_time'], 0, 5) ?></td>
                            <td><?= htmlspecialchars($lesson['course_title']) ?></td>
                            <td><?= htmlspecialchars($lesson['teacher_name']) ?></td>
                            <td><?= htmlspecialchars($lesson['room'] ?? '-') ?></td>
                            <td><?= date('d.m.Y', strtotime($lesson['enrollment_date'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="message info">У вас пока нет занятий. Запишитесь на курс ниже.</div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3>Записаться на курс</h3>
        <form method="POST" action="">
            <label for="course_id">Выберите курс *</label>
            <select id="course_id" name="course_id" required>
                <option value="">-- Выберите курс --</option>
                <?php
                $courses = $pdo->query("SELECT id, title FROM courses ORDER BY title")->fetchAll();
                foreach ($courses as $course) {
                    echo "<option value='{$course['id']}'>" . htmlspecialchars($course['title']) . "</option>";
                }
                ?>
            </select>
            
            <label for="weekday">День недели *</label>
            <select id="weekday" name="weekday" required>
                <option value="">-- Выберите день --</option>
                <option value="Monday">Понедельник</option>
                <option value="Tuesday">Вторник</option>
                <option value="Wednesday">Среда</option>
                <option value="Thursday">Четверг</option>
                <option value="Friday">Пятница</option>
                <option value="Saturday">Суббота</option>
            </select>
            
            <label for="start_time">Время начала *</label>
            <input type="time" id="start_time" name="start_time" required>
            
            <label for="end_time">Время окончания *</label>
            <input type="time" id="end_time" name="end_time" required>
            
            <label for="room">Аудитория</label>
            <input type="text" id="room" name="room" placeholder="Например: 305">
            
            <button type="submit">Записаться</button>
        </form>
    </div>

<?php elseif ($user_role === 'teacher'): ?>
    <div class="card">
        <h3>Расписание моих курсов</h3>
        <?php
        $schedule = $pdo->prepare("
            SELECT cs.*, c.title AS course_title,
                   usr.last_name || ' ' || usr.first_name AS student_name
            FROM course_schedule cs
            JOIN courses c ON cs.course_id = c.id
            JOIN users usr ON cs.student_id = usr.id
            WHERE c.teacher_id = ?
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
                        <th>Студент</th>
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
                            <td><?= htmlspecialchars($lesson['student_name']) ?></td>
                            <td><?= htmlspecialchars($lesson['room'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="message info">На ваши курсы пока никто не записался.</div>
        <?php endif; ?>
    </div>

<?php elseif ($user_role === 'admin'): ?>
    <div class="card">
        <h3>Общее расписание</h3>
        <?php
        $schedule = $pdo->query("
            SELECT cs.*, 
                   c.title AS course_title,
                   t.last_name || ' ' || t.first_name AS teacher_name,
                   s.last_name || ' ' || s.first_name AS student_name
            FROM course_schedule cs
            JOIN courses c ON cs.course_id = c.id
            JOIN users t ON c.teacher_id = t.id
            JOIN users s ON cs.student_id = s.id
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
        ")->fetchAll();
        ?>
        
        <?php if ($schedule): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>День</th>
                        <th>Время</th>
                        <th>Курс</th>
                        <th>Преподаватель</th>
                        <th>Студент</th>
                        <th>Аудитория</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $days = [
                        'Monday' => 'Пн',
                        'Tuesday' => 'Вт',
                        'Wednesday' => 'Ср',
                        'Thursday' => 'Чт',
                        'Friday' => 'Пт',
                        'Saturday' => 'Сб'
                    ];
                    foreach ($schedule as $lesson): 
                    ?>
                        <tr>
                            <td><?= $lesson['id'] ?></td>
                            <td><?= $days[$lesson['weekday']] ?></td>
                            <td><?= substr($lesson['start_time'], 0, 5) ?>-<?= substr($lesson['end_time'], 0, 5) ?></td>
                            <td><?= htmlspecialchars($lesson['course_title']) ?></td>
                            <td><?= htmlspecialchars($lesson['teacher_name']) ?></td>
                            <td><?= htmlspecialchars($lesson['student_name']) ?></td>
                            <td><?= htmlspecialchars($lesson['room'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="message info">Расписание пока пустое.</div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>