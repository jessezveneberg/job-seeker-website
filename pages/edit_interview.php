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

// Перевірка, що співбесіда належить вакансії цього роботодавця
$user_id = $_SESSION['user_id'];
$query = "SELECT i.*, p.title AS job_title, u.full_name AS seeker_name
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
    $_SESSION['message'] = "Співбесіда не знайдена, не належить вам або вже не є запланованою.";
    $_SESSION['message_type'] = 'danger';
    header("Location: index.php?page=applications");
    exit();
}

$interview = $result->fetch_assoc();

// Обробка форми оновлення
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $interview_date = sanitize($conn, $_POST['interview_date']) . ' ' . sanitize($conn, $_POST['interview_time']);
    $location = sanitize($conn, $_POST['location']);
    $notes = sanitize($conn, $_POST['notes']);
    
    $query = "UPDATE interviews SET interview_date = ?, location = ?, notes = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    if ($stmt === false) {
        die("Помилка підготовки оновлення: " . $conn->error . " (Запит: $query)");
    }
    $stmt->bind_param("sssi", $interview_date, $location, $notes, $interview_id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Співбесіду успішно оновлено!";
        $_SESSION['message_type'] = 'success';
        header("Location: index.php?page=interview_details&id=$interview_id");
        exit();
    } else {
        $_SESSION['message'] = "Помилка при оновленні співбесіди: " . $conn->error;
        $_SESSION['message_type'] = 'danger';
    }
    $stmt->close();
}

// Розділяємо дату та час для полів форми
$interview_datetime = new DateTime($interview['interview_date'], new DateTimeZone('Europe/Kiev')); // EEST
$interview_date = $interview_datetime->format('Y-m-d');
$interview_time = $interview_datetime->format('H:i');
?>

<div class="edit-interview">
    <h2>Редагування співбесіди</h2>
    
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?= $_SESSION['message_type'] ?>"><?= htmlspecialchars($_SESSION['message']) ?></div>
        <?php unset($_SESSION['message']); unset($_SESSION['message_type']); ?>
    <?php endif; ?>
    
    <div class="interview-info">
        <h3>Вакансія: <?= htmlspecialchars($interview['job_title']) ?></h3>
        <p>Кандидат: <?= htmlspecialchars($interview['seeker_name']) ?></p>
    </div>
    
    <form method="post" action="" onsubmit="return validateForm()">
        <div class="form-group">
            <label for="interview_date">Дата співбесіди*</label>
            <input type="date" id="interview_date" name="interview_date" class="form-control" 
                   value="<?= htmlspecialchars($interview_date) ?>" required 
                   min="<?= date('Y-m-d', strtotime('now')) ?>" 
                   max="<?= date('Y-m-d', strtotime('+1 year')) ?>">
        </div>
        
        <div class="form-group">
            <label for="interview_time">Час співбесіди*</label>
            <input type="time" id="interview_time" name="interview_time" class="form-control" 
                   value="<?= htmlspecialchars($interview_time) ?>" required>
        </div>
        
        <div class="form-group">
            <label for="location">Місце проведення*</label>
            <input type="text" id="location" name="location" class="form-control" 
                   value="<?= htmlspecialchars($interview['location']) ?>" required>
        </div>
        
        <div class="form-group">
            <label for="notes">Додаткові нотатки</label>
            <textarea id="notes" name="notes" class="form-control" rows="4"><?= htmlspecialchars($interview['notes']) ?></textarea>
        </div>
        
        <button type="submit" class="btn">Зберегти зміни</button>
        <a href="index.php?page=interview_details&id=<?= $interview_id ?>" class="btn">Скасувати</a>
    </form>
</div>

<script>
function validateForm() {
    const interviewDate = document.getElementById('interview_date').value;
    const interviewTime = document.getElementById('interview_time').value;

    if (!interviewDate || !interviewTime) {
        alert('Дата та час співбесіди є обов\'язковими.');
        return false;
    }
    if (!/^\d{4}-\d{2}-\d{2}$/.test(interviewDate)) {
        alert('Некоректний формат дати. Використовуйте РРРР-ММ-ДД (наприклад, 2025-06-08).');
        return false;
    }
    return true;
}
</script>