<?php
require_once 'config/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $last_name = trim($_POST['last_name']);
    $first_name = trim($_POST['first_name']);
    $middle_name = trim($_POST['middle_name'] ?? '');
    $email = trim($_POST['email']);
    $login = trim($_POST['login']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];
    $role = 'student'; // По умолчанию все регистрируются как студенты

    $errors = [];
    
    if (empty($last_name)) $errors[] = 'Фамилия обязательна';
    if (empty($first_name)) $errors[] = 'Имя обязательно';
    if (empty($email)) $errors[] = 'Email обязателен';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Некорректный email';
    if (empty($login)) $errors[] = 'Логин обязателен';
    if (strlen($login) < 3) $errors[] = 'Логин должен быть не менее 3 символов';
    if (empty($password)) $errors[] = 'Пароль обязателен';
    if (strlen($password) < 6) $errors[] = 'Пароль должен быть не менее 6 символов';
    if ($password !== $password_confirm) $errors[] = 'Пароли не совпадают';

    if (empty($errors)) {
        try {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("
                INSERT INTO users (last_name, first_name, middle_name, email, login, password_hash, role) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $last_name, 
                $first_name, 
                $middle_name ?: null, 
                $email, 
                $login, 
                $password_hash, 
                $role
            ]);
            
            $success = 'Регистрация прошла успешно! Теперь вы можете <a href="login.php">войти в систему</a>.';
        } catch (PDOException $e) {
            if ($e->getCode() == 23505) { // Нарушение уникальности
                $errorInfo = $e->errorInfo;
                if (strpos($errorInfo[2], 'email') !== false) {
                    $error = 'Пользователь с таким email уже существует';
                } elseif (strpos($errorInfo[2], 'login') !== false) {
                    $error = 'Пользователь с таким логином уже существует';
                } else {
                    $error = 'Такой пользователь уже существует';
                }
            } else {
                $error = 'Ошибка при регистрации: ' . $e->getMessage();
            }
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

require_once 'includes/header.php';
?>

<div class="card">
    <h2>Регистрация нового пользователя</h2>
    
    <?php if ($error): ?>
        <div class="message error"><?= $error ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="message success"><?= $success ?></div>
    <?php else: ?>
        <form method="POST" action="">
            <label for="last_name">Фамилия *</label>
            <input type="text" id="last_name" name="last_name" value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>" required>
            
            <label for="first_name">Имя *</label>
            <input type="text" id="first_name" name="first_name" value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>" required>
            
            <label for="middle_name">Отчество</label>
            <input type="text" id="middle_name" name="middle_name" value="<?= htmlspecialchars($_POST['middle_name'] ?? '') ?>">
            
            <label for="email">Email *</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            
            <label for="login">Логин *</label>
            <input type="text" id="login" name="login" value="<?= htmlspecialchars($_POST['login'] ?? '') ?>" required>
            
            <label for="password">Пароль * (минимум 6 символов)</label>
            <input type="password" id="password" name="password" required>
            
            <label for="password_confirm">Подтвердите пароль *</label>
            <input type="password" id="password_confirm" name="password_confirm" required>
            
            <button type="submit">Зарегистрироваться</button>
        </form>
        <p style="margin-top: 1rem;">Уже есть аккаунт? <a href="login.php">Войти</a></p>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>