<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_id = $_POST['course_id'];
    $weekday = $_POST['weekday'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $room = trim($_POST['room'] ?? '');

    if (!empty($course_id) && !empty($weekday) && !empty($start_time) && !empty($end_time)) {
        if ($start_time < $end_time) {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO course_schedule (course_id, student_id, weekday, start_time, end_time, room) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$course_id, $_SESSION['user_id'], $weekday, $start_time, $end_time, $room]);
                
                header('Location: schedule.php?success=1');
                exit;
                
            } catch (PDOException $e) {
                if ($e->getCode() == 23505) {
                    header('Location: schedule.php?error=busy');
                } else {
                    header('Location: schedule.php?error=db');
                }
                exit;
            }
        } else {
            header('Location: schedule.php?error=time');
            exit;
        }
    } else {
        header('Location: schedule.php?error=empty');
        exit;
    }
}

header('Location: schedule.php');
exit;
?>