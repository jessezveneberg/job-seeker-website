<?php
// Перевірка авторизації
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'candidate') {
    header("Location: index.php?page=login");
    exit();
}

// Отримання ID вакансії
$vacancy_id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

if ($vacancy_id <= 0) {
    $_SESSION['message'] = "Невірний ідентифікатор вакансії.";
    $_SESSION['message_type'] = 'danger';
    header("Location: index.php?page=jobs");
    exit();
}

// Перевірка існування вакансії
$stmt = $conn->prepare("SELECT id FROM vacancies WHERE id = ? AND status = 'active'");
$stmt->bind_param("i", $vacancy_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    $_SESSION['message'] = "Вакансія не знайдена або неактивна.";
    $_SESSION['message_type'] = 'danger';
    $stmt->close();
    header("Location: index.php?page=jobs");
    exit();
}
$stmt->close();

// Обробка форми подачі заявки
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $candidate_id = $_SESSION['user_id']; // Припускаємо, що user_id є ідентифікатором кандидата
    $cover_letter = sanitize($conn, $_POST['cover_letter']);

    $query = "INSERT INTO applications (vacancy_id, candidate_id, application_date, status, cover_letter) 
              VALUES (?, ?, NOW(), 'pending', ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iis", $vacancy_id, $candidate_id, $cover_letter);

    if ($stmt->execute()) {
        $_SESSION['message'] = "Заявку успішно подано!";
        $_SESSION['message_type'] = 'success';
    } else {
        $_SESSION['message'] = "Помилка при поданні заявки: " . $conn->error;
        $_SESSION['message_type'] = 'danger';
    }
    $stmt->close();
    header("Location: index.php?page=jobs");
    exit();
}

// Отримання деталей вакансії для відображення
$stmt = $conn->prepare("SELECT v.*, p.title, e.company_name 
                       FROM vacancies v 
                       JOIN employers e ON v.employer_id = e.id 
                       JOIN positions p ON v.position_id = p.id 
                       WHERE v.id = ? AND v.status = 'active'");
$stmt->bind_param("i", $vacancy_id);
$stmt->execute();
$vacancy = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$vacancy) {
    $_SESSION['message'] = "Вакансія не знайдена.";
    $_SESSION['message_type'] = 'danger';
    header("Location: index.php?page=jobs");
    exit();
}
?>

<div class="apply-job-page">
    <h2>Подати заявку на вакансію</h2>
    
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?= $_SESSION['message_type'] ?>"><?= htmlspecialchars($_SESSION['message']) ?></div>
        <?php unset($_SESSION['message']); unset($_SESSION['message_type']); ?>
    <?php endif; ?>
    
    <div class="job-details">
        <h3><?= htmlspecialchars($vacancy['title']) ?></h3>
        <p><strong>Компанія:</strong> <?= htmlspecialchars($vacancy['company_name']) ?></p>
        <p><strong>Локація:</strong> <?= htmlspecialchars($vacancy['location']) ?></p>
        <p><strong>Зарплата:</strong> <?= htmlspecialchars($vacancy['salary'] ?: 'Не вказано') ?></p>
        <p><?= htmlspecialchars($vacancy['description']) ?></p>
    </div>
    
    <form method="post" action="">
        <div class="form-group">
            <label for="cover_letter">Супровідний лист*</label>
            <textarea id="cover_letter" name="cover_letter" class="form-control" rows="5" required></textarea>
        </div>
        
        <button type="submit" class="btn">Подати заявку</button>
        <a href="index.php?page=jobs" class="btn">Повернутися</a>
    </form>
</div>