<?php
// Перевірка авторизації
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'employer') {
    header("Location: index.php?page=dashboard");
    exit();
}

if (!isset($_GET['application_id']) || !is_numeric($_GET['application_id'])) {
    header("Location: index.php?page=applications");
    exit();
}

$application_id = (int)sanitize($conn, $_GET['application_id']);

// Перевірка, що заявка належить вакансії цього роботодавця
$user_id = $_SESSION['user_id'];
$query = "SELECT a.*, p.title AS job_title, u.full_name AS seeker_name
          FROM applications a
          JOIN vacancies v ON a.vacancy_id = v.id
          JOIN employers e ON v.employer_id = e.id
          JOIN positions p ON v.position_id = p.id
          JOIN candidates c ON a.candidate_id = c.id
          JOIN users u ON c.user_id = u.id
          WHERE a.id = ? AND e.user_id = ?";
$stmt = $conn->prepare($query);
if ($stmt === false) {
    die("Помилка підготовки запиту: " . $conn->error . " (Запит: $query)");
}
$stmt->bind_param("ii", $application_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();

if ($result->num_rows == 0) {
    $_SESSION['message'] = "Заявка не знайдена або доступ заборонено.";
    $_SESSION['message_type'] = 'danger';
    header("Location: index.php?page=applications");
    exit();
}

$application = $result->fetch_assoc();

// Обробка форми
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $interview_date = sanitize($conn, $_POST['interview_date']) . ' ' . sanitize($conn, $_POST['interview_time']);
    $location = sanitize($conn, $_POST['location']);
    $notes = sanitize($conn, $_POST['notes']);
    
    $query = "INSERT INTO interviews (application_id, interview_date, location, notes, status) 
              VALUES (?, ?, ?, ?, 'scheduled')";
    $stmt = $conn->prepare($query);
    if ($stmt === false) {
        die("Помилка підготовки запиту: " . $conn->error . " (Запит: $query)");
    }
    $stmt->bind_param("isss", $application_id, $interview_date, $location, $notes);
    
    if ($stmt->execute()) {
        // Оновлення статусу заявки на "прийнято", якщо ще не було
        if ($application['status'] != 'accepted') {
            $update_query = "UPDATE applications SET status = 'accepted' WHERE id = ?";
            $stmt_update = $conn->prepare($update_query);
            $stmt_update->bind_param("i", $application_id);
            $stmt_update->execute();
            $stmt_update->close();
        }
        
        $_SESSION['message'] = "Співбесіду успішно заплановано!";
        $_SESSION['message_type'] = 'success';
        header("Location: index.php?page=applications");
        exit();
    } else {
        $_SESSION['message'] = "Помилка при плануванні співбесіди: " . $conn->error;
        $_SESSION['message_type'] = 'danger';
    }
    $stmt->close();
}
?>

<div class="schedule-interview">
    <h2>Планування співбесіди</h2>
    
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?= $_SESSION['message_type'] ?>"><?= htmlspecialchars($_SESSION['message']) ?></div>
        <?php unset($_SESSION['message']); unset($_SESSION['message_type']); ?>
    <?php endif; ?>
    
    <div class="application-info">
        <h3>Заявка на вакансію: <?= htmlspecialchars($application['job_title']) ?></h3>
        <p>Кандидат: <?= htmlspecialchars($application['seeker_name']) ?></p>
    </div>
    
    <form method="post" action="" onsubmit="return validateForm()">
        <div class="form-group">
            <label for="interview_date">Дата співбесіди*</label>
            <input type="date" id="interview_date" name="interview_date" class="form-control" required 
                   min="<?= date('Y-m-d', strtotime('now')) ?>" 
                   max="<?= date('Y-m-d', strtotime('+1 year')) ?>">
        </div>
        
        <div class="form-group">
            <label for="interview_time">Час співбесіди*</label>
            <input type="time" id="interview_time" name="interview_time" class="form-control" required>
        </div>
        
        <div class="form-group">
            <label for="location">Місце проведення*</label>
            <input type="text" id="location" name="location" class="form-control" required>
        </div>
        
        <div class="form-group">
            <label for="notes">Додаткові нотатки</label>
            <textarea id="notes" name="notes" class="form-control" rows="4"></textarea>
        </div>
        
        <button type="submit" class="btn">Запланувати співбесіду</button>
        <a href="index.php?page=applications" class="btn">Скасувати</a>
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
    // Перевірка формату дати (YYYY-MM-DD)
    if (!/^\d{4}-\d{2}-\d{2}$/.test(interviewDate)) {
        alert('Некоректний формат дати. Використовуйте РРРР-ММ-ДД (наприклад, 2025-06-08).');
        return false;
    }
    return true;
}
</script>