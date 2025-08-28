<?php
// Перевірка авторизації
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'employer') {
    header("Location: index.php?page=dashboard");
    exit();
}

// Перевірка наявності ідентифікатора співбесіди
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['message'] = "Невірний ідентифікатор співбесіди.";
    $_SESSION['message_type'] = 'danger';
    header("Location: index.php?page=applications");
    exit();
}

$interview_id = (int)sanitize($conn, $_GET['id']);

// Отримання ID роботодавця
$user_id = $_SESSION['user_id'];

// Перевірка, що співбесіда належить вакансії цього роботодавця
$stmt = $conn->prepare("SELECT i.* FROM interviews i
                       JOIN applications a ON i.application_id = a.id
                       JOIN vacancies v ON a.vacancy_id = v.id
                       JOIN employers e ON v.employer_id = e.id
                       WHERE i.id = ? AND e.user_id = ? AND i.status = 'scheduled'");
if ($stmt === false) {
    die("Помилка підготовки запиту: " . $conn->error);
}
$stmt->bind_param("ii", $interview_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 1) {
    $update_query = "UPDATE interviews SET status = 'canceled' WHERE id = ?";
    $stmt = $conn->prepare($update_query);
    if ($stmt === false) {
        die("Помилка підготовки оновлення: " . $conn->error);
    }
    $stmt->bind_param("i", $interview_id);
    if ($stmt->execute()) {
        $_SESSION['message'] = "Співбесіду успішно скасовано!";
        $_SESSION['message_type'] = 'success';
    } else {
        $_SESSION['message'] = "Помилка при скасуванні співбесіди: " . $conn->error;
        $_SESSION['message_type'] = 'danger';
    }
    $stmt->close();
} else {
    $_SESSION['message'] = "Співбесіда не знайдена або не належить вам, або вже не запланована.";
    $_SESSION['message_type'] = 'danger';
}

header("Location: index.php?page=applications");
exit();
?>