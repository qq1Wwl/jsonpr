<?php
require_once 'config/database.php';
require_once 'includes/header.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id']) && 
    in_array($_SESSION['user_role'], ['teacher', 'admin'])) {
    
    $title = trim($_POST['title']);
    $description = trim($_POST['description'] ?? '');

    if (empty($title)) {
        $error = 'Название курса обязательно';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO courses (title, description, teacher_id) VALUES (?, ?, ?)");
            $stmt->execute([$title, $description, $_SESSION['user_id']]);
            $success = 'Курс успешно создан!';
        } catch (PDOException $e) {
            $error = 'Ошибка при создании курса: ' . $e->getMessage();
        }
    }
}
?>

<div class="card">
    <h2>Курсы</h2>
    
    <?php if ($success): ?>
        <div class="message success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="message error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (isset($_SESSION['user_id']) && in_array($_SESSION['user_role'], ['teacher', 'admin'])): ?>
        <h3>Создать новый курс</h3>
        <form method="POST" action="">
            <label for="title">Название курса *</label>
            <input type="text" id="title" name="title" required>
            
            <label for="description">Описание курса</label>
            <textarea id="description" name="description" placeholder="Опишите содержание курса..."></textarea>
            
            <button type="submit">Создать курс</button>
        </form>
        <hr>
    <?php endif; ?>
</div>

<div class="card">
    <h3>Все доступные курсы</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Название</th>
                <th>Описание</th>
                <th>Преподаватель</th>
                <th>Дата создания</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $courses = $pdo->query("
                SELECT c.*, 
                       u.last_name || ' ' || u.first_name AS teacher_name
                FROM courses c 
                JOIN users u ON c.teacher_id = u.id 
                ORDER BY c.id DESC
            ")->fetchAll();
            
            if ($courses):
                foreach ($courses as $course):
            ?>
                <tr>
                    <td><?= $course['id'] ?></td>
                    <td><?= htmlspecialchars($course['title']) ?></td>
                    <td><?= htmlspecialchars($course['description'] ?? 'Нет описания') ?></td>
                    <td><?= htmlspecialchars($course['teacher_name']) ?></td>
                    <td><?= date('d.m.Y', strtotime($course['created_at'])) ?></td>
                </tr>
            <?php 
                endforeach;
            else:
            ?>
                <tr>
                    <td colspan="5" style="text-align: center;">Курсы пока не добавлены</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once 'includes/footer.php'; ?>