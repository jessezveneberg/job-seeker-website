<?php
// Перевірка авторизації
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'employer') {
    header("Location: index.php?page=dashboard");
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php?page=applications");
    exit();
}

$interview_id = (int)sanitize($conn, $_GET['id']);

// Отримання даних співбесіди для перевірки та отримання candidate_id
$user_id = $_SESSION['user_id'];
$query = "SELECT i.*, a.candidate_id, p.title, u.full_name AS seeker_name, e.id AS employer_id
          FROM interviews i
          JOIN applications a ON i.application_id = a.id
          JOIN vacancies v ON a.vacancy_id = v.id
          JOIN employers e ON v.employer_id = e.id
          JOIN positions p ON v.position_id = p.id
          JOIN candidates c ON a.candidate_id = c.id
          JOIN users u ON c.user_id = u.id
          WHERE i.id = ? AND e.user_id = ? AND i.status = 'scheduled'";
$stmt = $conn->prepare($query);
if ($stmt === false) {
    die("Помилка підготовки запиту: " . $conn->error . " (Запит: $query)");
}
$stmt->bind_param("ii", $interview_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();

if ($result->num_rows == 0) {
    $_SESSION['message'] = "Співбесіда не знайдена, не належить вам або вже завершена/скасована.";
    $_SESSION['message_type'] = 'danger';
    header("Location: index.php?page=applications");
    exit();
}

$interview = $result->fetch_assoc();
$candidate_id = $interview['candidate_id'];
$employer_id = $interview['employer_id']; // Отримуємо employer_id з бази даних

// Діагностика введених даних
error_log("Received: interview_id=$interview_id, candidate_id=$candidate_id, employer_id=$employer_id");

// Обробка форми
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $rating = (int)$_POST['rating']; // Змінено на INT, оскільки тип у таблиці INT
    $comment = sanitize($conn, $_POST['comment']);

    // Перевірка коректності рейтингу
    if ($rating < 0 || $rating > 10) {
        $_SESSION['message'] = "Рейтинг повинен бути від 0 до 10.";
        $_SESSION['message_type'] = 'danger';
    } else {
        // Оновлення статусу співбесіди
        $update_interview_query = "UPDATE interviews SET status = 'completed' WHERE id = ?";
        $stmt_interview = $conn->prepare($update_interview_query);
        if ($stmt_interview === false) {
            die("Помилка підготовки оновлення співбесіди: " . $conn->error);
        }
        $stmt_interview->bind_param("i", $interview_id);
        $stmt_interview->execute();
        $stmt_interview->close();

        // Додавання рейтингу до таблиці feedbacks
        $insert_rating_query = "INSERT INTO feedbacks (interview_id, candidate_id, employer_id, rating, comment) 
                               VALUES (?, ?, ?, ?, ?)";
        $stmt_rating = $conn->prepare($insert_rating_query);
        if ($stmt_rating === false) {
            die("Помилка підготовки вставки рейтингу: " . $conn->error);
        }
        $stmt_rating->bind_param("iiisi", $interview_id, $candidate_id, $employer_id, $rating, $comment); // Змінено тип rating на "i"
        if ($stmt_rating->execute()) {
            $_SESSION['message'] = "Співбесіду завершено та рейтинг додано!";
            $_SESSION['message_type'] = 'success';
        } else {
            $_SESSION['message'] = "Помилка при додаванні рейтингу: " . $conn->error;
            $_SESSION['message_type'] = 'danger';
        }
        $stmt_rating->close();
    }

    header("Location: index.php?page=interview_details&id=$interview_id");
    exit();
}
?>

<div class="schedule-interview">
    <h2>Завершення співбесіди та оцінка кандидата</h2>
    
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?= $_SESSION['message_type'] ?>"><?= htmlspecialchars($_SESSION['message']) ?></div>
        <?php unset($_SESSION['message']); unset($_SESSION['message_type']); ?>
    <?php endif; ?>
    
    <div class="interview-info">
        <h3>Вакансія: <?= htmlspecialchars($interview['title']) ?? 'Невідома' ?></h3>
        <p>Кандидат: <?= htmlspecialchars($interview['seeker_name']) ?? 'Невідомо' ?></p>
    </div>
    
    <form method="post" action="" onsubmit="return validateForm()">
        <div class="form-group">
            <label for="rating">Рейтинг (0 - 10)*</label>
            <input type="number" id="rating" name="rating" class="form-control" step="1" min="0" max="10" required>
        </div>
        
        <div class="form-group">
            <label for="comment">Коментар</label>
            <textarea id="comment" name="comment" class="form-control" rows="4"></textarea>
        </div>
        
        <button type="submit" class="btn">Завершити співбесіду та зберегти рейтинг</button>
        <a href="index.php?page=interview_details&id=<?= $interview_id ?>" class="btn">Скасувати</a>
    </form>
</div>

<script>
function validateForm() {
    const rating = document.getElementById('rating').value;
    if (!rating) {
        alert('Рейтинг є обов\'язковим.');
        return false;
    }
    if (rating < 0 || rating > 10) {
        alert('Рейтинг повинен бути від 0 до 10.');
        return false;
    }
    return true;
}
</script>