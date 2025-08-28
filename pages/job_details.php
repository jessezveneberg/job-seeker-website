<?php
// Перевірка ідентифікатора співбесіди
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['message'] = "Некоректний ідентифікатор співбесіди.";
    $_SESSION['message_type'] = 'danger';
    header("Location: index.php?page=dashboard");
    exit();
}

$interview_id = (int)sanitize($conn, $_GET['id']);
$user_id = $_SESSION['user_id'] ?? 0;
$user_type = $_SESSION['user_type'] ?? '';

// Перевірка авторизації
if (empty($user_type)) {
    $_SESSION['message'] = "Необхідна авторизація.";
    $_SESSION['message_type'] = 'danger';
    header("Location: index.php?page=login");
    exit();
}

// Підготовка запиту залежно від типу користувача
if ($user_type == 'employer') {
    $query = "SELECT i.*, p.title AS job_title, c.id AS candidate_id, u.full_name AS seeker_name, 
              u.email AS seeker_email, u.phone AS seeker_phone
              FROM interviews i
              JOIN applications a ON i.application_id = a.id
              JOIN vacancies v ON a.vacancy_id = v.id
              JOIN employers e ON v.employer_id = e.id
              JOIN positions p ON v.position_id = p.id
              JOIN candidates c ON a.candidate_id = c.id
              JOIN users u ON c.user_id = u.id
              WHERE i.id = ? AND e.user_id = ?";
    $params = [$interview_id, $user_id];
} elseif ($user_type == 'candidate') {
    $query = "SELECT i.*, p.title AS job_title, e.company_name, u.full_name AS employer_name, 
              u.email AS employer_email, u.phone AS employer_phone
              FROM interviews i
              JOIN applications a ON i.application_id = a.id
              JOIN vacancies v ON a.vacancy_id = v.id
              JOIN employers e ON v.employer_id = e.id
              JOIN positions p ON v.position_id = p.id
              JOIN candidates c ON a.candidate_id = c.id
              JOIN users u ON e.user_id = u.id
              WHERE i.id = ? AND c.user_id = ?";
    $params = [$interview_id, $user_id];
} else {
    $_SESSION['message'] = "Недопустимий тип користувача.";
    $_SESSION['message_type'] = 'danger';
    header("Location: index.php?page=dashboard");
    exit();
}

$stmt = $conn->prepare($query);
if ($stmt === false) {
    $_SESSION['message'] = "Помилка підготовки запиту: " . $conn->error . " (Запит: $query)";
    $_SESSION['message_type'] = 'danger';
    header("Location: index.php?page=dashboard");
    exit();
}
$stmt->bind_param("ii", ...$params);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();

// Діагностика
if ($result->num_rows == 0) {
    error_log("Interview not found: interview_id=$interview_id, user_id=$user_id, user_type=$user_type");
    $_SESSION['message'] = "Співбесіда не знайдена або доступ заборонено.";
    $_SESSION['message_type'] = 'danger';
    header("Location: index.php?page=dashboard");
    exit();
}

$interview = $result->fetch_assoc();

// Перевірка актуальності співбесіди
$current_time = new DateTime('now', new DateTimeZone('Europe/Kiev')); // EEST
$interview_time = new DateTime($interview['interview_date'], new DateTimeZone('Europe/Kiev'));
$is_overdue = $interview_time < $current_time && $interview['status'] == 'scheduled';
?>

<div class="interview-details">
    <h2>Деталі співбесіди</h2>
    
    <div class="card">
        <div class="card-header">
            <h3><?= htmlspecialchars($interview['job_title']) ?></h3>
            <?php if ($user_type == 'employer'): ?>
                <p>Кандидат: <?= htmlspecialchars($interview['seeker_name']) ?></p>
            <?php else: ?>
                <p>Компанія: <?= htmlspecialchars($interview['company_name']) ?></p>
            <?php endif; ?>
            <?php if ($is_overdue): ?>
                <span class="overdue"> (прострочена)</span>
            <?php endif; ?>
        </div>
        
        <div class="card-body">
            <div class="interview-info">
                <p><strong>Дата та час:</strong> <?= date('d.m.Y H:i', strtotime($interview['interview_date'])) ?></p>
                <p><strong>Місце проведення:</strong> <?= htmlspecialchars($interview['location']) ?></p>
                <p><strong>Статус:</strong> 
                    <?= $interview['status'] == 'scheduled' ? 'Запланована' : 
                       ($interview['status'] == 'completed' ? 'Завершена' : 'Скасована') ?>
                </p>
                
                <?php if (!empty($interview['notes'])): ?>
                    <div class="notes">
                        <h4>Нотатки</h4>
                        <p><?= nl2br(htmlspecialchars($interview['notes'])) ?></p>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="contact-info">
                <h4>Контактна інформація</h4>
                <?php if ($user_type == 'employer'): ?>
                    <p><strong>Кандидат:</strong> <?= htmlspecialchars($interview['seeker_name']) ?></p>
                    <p><strong>Email:</strong> <?= htmlspecialchars($interview['seeker_email']) ?></p>
                    <p><strong>Телефон:</strong> <?= htmlspecialchars($interview['seeker_phone'] ?? 'Не вказано') ?></p>
                <?php else: ?>
                    <p><strong>Контактна особа:</strong> <?= htmlspecialchars($interview['employer_name']) ?></p>
                    <p><strong>Email:</strong> <?= htmlspecialchars($interview['employer_email']) ?></p>
                    <p><strong>Телефон:</strong> <?= htmlspecialchars($interview['employer_phone'] ?? 'Не вказано') ?></p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card-footer">
            <?php if ($user_type == 'employer' && $interview['status'] == 'scheduled' && !$is_overdue): ?>
                <a href="index.php?page=edit_interview&id=<?= $interview['id'] ?>" class="btn">Редагувати</a>
                <a href="index.php?page=complete_interview&id=<?= $interview['id'] ?>" class="btn">Завершити</a>
                <a href="index.php?page=cancel_interview&id=<?= $interview['id'] ?>" class="btn" 
                   onclick="return confirm('Ви впевнені, що хочете скасувати цю співбесіду?')">Скасувати</a>
            <?php endif; ?>
            
            <a href="index.php?page=application_details&id=<?= $interview['application_id'] ?>" class="btn">До заявки</a>
        </div>
    </div>
</div>