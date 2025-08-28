<?php
// Перевірка ідентифікатора заявки
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php?page=dashboard");
    exit();
}

$application_id = (int)sanitize($conn, $_GET['id']);
$user_id = $_SESSION['user_id'] ?? 0; // Захист від неініціалізованих сесій
$user_type = $_SESSION['user_type'] ?? '';

// Перевірка авторизації
if (empty($user_type)) {
    header("Location: index.php?page=login");
    exit();
}

// Підготовка запиту залежно від типу користувача
if ($user_type == 'employer') {
    $query = "SELECT a.*, p.title AS job_title, c.id AS candidate_id, u.full_name AS seeker_name, 
              u.email AS seeker_email, u.phone AS seeker_phone
              FROM applications a
              JOIN vacancies v ON a.vacancy_id = v.id
              JOIN employers e ON v.employer_id = e.id
              JOIN positions p ON v.position_id = p.id
              JOIN candidates c ON a.candidate_id = c.id
              JOIN users u ON c.user_id = u.id
              WHERE a.id = ? AND e.user_id = ?";
    $params = [$application_id, $user_id];
} elseif ($user_type == 'candidate') {
    $query = "SELECT a.*, p.title AS job_title, e.company_name, u.full_name AS employer_name
              FROM applications a
              JOIN vacancies v ON a.vacancy_id = v.id
              JOIN employers e ON v.employer_id = e.id
              JOIN positions p ON v.position_id = p.id
              JOIN candidates c ON a.candidate_id = c.id
              JOIN users u ON e.user_id = u.id
              WHERE a.id = ? AND c.user_id = ?";
    $params = [$application_id, $user_id];
} else {
    header("Location: index.php?page=dashboard");
    exit();
}

$stmt = $conn->prepare($query);
if ($stmt === false) {
    die("Помилка підготовки запиту: " . $conn->error . " (Запит: $query)");
}
$stmt->bind_param("ii", ...$params);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $_SESSION['message'] = "Заявка не знайдена або доступ заборонено.";
    $_SESSION['message_type'] = 'danger';
    header("Location: index.php?page=dashboard");
    exit();
}

$application = $result->fetch_assoc();
$stmt->close();

// Отримання інформації про співбесіди для цієї заявки
$query = "SELECT * FROM interviews WHERE application_id = ? ORDER BY interview_date DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $application_id);
$stmt->execute();
$interviews = $stmt->get_result();
$stmt->close();

// Отримання освіти та досвіду роботи для кандидата (для роботодавця)
$education = [];
$work_experience = [];
if ($user_type == 'employer') {
    $query = "SELECT * FROM educations WHERE candidate_id = ? ORDER BY start_date DESC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $application['candidate_id']);
    $stmt->execute();
    $education = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $query = "SELECT * FROM work_experiences WHERE candidate_id = ? ORDER BY start_date DESC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $application['candidate_id']);
    $stmt->execute();
    $work_experience = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Перевірка актуальності співбесід
$current_time = new DateTime('now', new DateTimeZone('Europe/Kiev')); // EEST час
?>

<div class="application-details">
    <h2>Деталі заявки</h2>
    
    <div class="card">
        <div class="card-header">
            <h3><?= htmlspecialchars($application['job_title']) ?></h3>
            <?php if ($user_type == 'employer'): ?>
                <p>Кандидат: <?= htmlspecialchars($application['seeker_name']) ?></p>
            <?php else: ?>
                <p>Компанія: <?= htmlspecialchars($application['company_name']) ?></p>
            <?php endif; ?>
        </div>
        
        <div class="card-body">
            <div class="application-info">
                <p><strong>Дата заявки:</strong> <?= date('d.m.Y H:i', strtotime($application['application_date'])) ?></p>
                <p><strong>Статус:</strong> 
                    <span class="status-badge <?= strtolower($application['status']) ?>">
                        <?= $application['status'] == 'pending' ? 'Нова' : 
                           ($application['status'] == 'reviewed' ? 'Переглянута' : 
                           ($application['status'] == 'accepted' ? 'Прийнята' : 'Відхилена')) ?>
                    </span>
                </p>
                
                <?php if (!empty($application['cover_letter'])): ?>
                    <div class="cover-letter">
                        <h4>Супровідний лист</h4>
                        <p><?= nl2br(htmlspecialchars($application['cover_letter'])) ?></p>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if ($user_type == 'employer'): ?>
                <div class="candidate-info">
                    <h4>Інформація про кандидата</h4>
                    <p><strong>Email:</strong> <?= htmlspecialchars($application['seeker_email']) ?></p>
                    <p><strong>Телефон:</strong> <?= htmlspecialchars($application['seeker_phone'] ?? 'Не вказано') ?></p>
                    
                    <?php if (!empty($education)): ?>
                        <div class="education">
                            <h5>Освіта</h5>
                            <?php foreach ($education as $edu): ?>
                                <p><?= htmlspecialchars($edu['institution_name']) ?> (<?= htmlspecialchars($edu['start_date'] ?? 'Не вказано') ?> - <?= htmlspecialchars($edu['end_date'] ?? 'Не вказано') ?>) - <?= htmlspecialchars($edu['degree'] ?? 'Не вказано') ?></p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($work_experience)): ?>
                        <div class="experience">
                            <h5>Досвід роботи</h5>
                            <?php foreach ($work_experience as $exp): ?>
                                <p><?= htmlspecialchars($exp['company_name']) ?> - <?= htmlspecialchars($exp['position']) ?> (<?= htmlspecialchars($exp['start_date'] ?? 'Не вказано') ?> - <?= htmlspecialchars($exp['end_date'] ?? 'Не вказано') ?>)</p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="card-footer">
            <?php if ($user_type == 'employer'): ?>
                <a href="index.php?page=schedule_interview&application_id=<?= $application['id'] ?>" class="btn">Запланувати співбесіду</a>
                
                <?php if ($application['status'] != 'reviewed'): ?>
                    <a href="index.php?page=applications&action=review&id=<?= $application['id'] ?>" class="btn">Позначити як переглянуту</a>
                <?php endif; ?>
                
                <?php if ($application['status'] != 'accepted'): ?>
                    <a href="index.php?page=applications&action=accept&id=<?= $application['id'] ?>" class="btn">Прийняти</a>
                <?php endif; ?>
                
                <?php if ($application['status'] != 'rejected'): ?>
                    <a href="index.php?page=applications&action=reject&id=<?= $application['id'] ?>" class="btn">Відхилити</a>
                <?php endif; ?>
            <?php endif; ?>
            
            <a href="<?= $user_type == 'employer' ? 'index.php?page=applications' : 'index.php?page=dashboard' ?>" class="btn">Назад</a>
        </div>
    </div>
    
    <?php if ($interviews->num_rows > 0): ?>
        <div class="interviews-section">
            <h3>Співбесіди</h3>
            
            <?php while ($interview = $interviews->fetch_assoc()): ?>
                <div class="card interview-card">
                    <div class="card-header">
                        <h4>Співбесіда від <?= date('d.m.Y', strtotime($interview['interview_date'])) ?></h4>
                        <p>О <?= date('H:i', strtotime($interview['interview_date'])) ?></p>
                        <?php
                        $interview_time = new DateTime($interview['interview_date'], new DateTimeZone('Europe/Kiev'));
                        if ($interview_time < $current_time && $interview['status'] == 'scheduled') {
                            echo '<span class="overdue"> (прострочена)</span>';
                        }
                        ?>
                    </div>
                    
                    <div class="card-body">
                        <p><strong>Місце:</strong> <?= htmlspecialchars($interview['location']) ?></p>
                        <p><strong>Статус:</strong> 
                            <?= $interview['status'] == 'scheduled' ? 'Запланована' : 
                               ($interview['status'] == 'completed' ? 'Завершена' : 'Скасована') ?>
                        </p>
                        
                        <?php if (!empty($interview['notes'])): ?>
                            <div class="notes">
                                <h5>Нотатки</h5>
                                <p><?= nl2br(htmlspecialchars($interview['notes'])) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="card-footer">
                        <a href="index.php?page=interview_details&id=<?= $interview['id'] ?>" class="btn">Деталі</a>
                        
                        <?php if ($user_type == 'employer' && $interview['status'] == 'scheduled'): ?>
                            <a href="index.php?page=edit_interview&id=<?= $interview['id'] ?>" class="btn">Редагувати</a>
                            <a href="index.php?page=cancel_interview&id=<?= $interview['id'] ?>" class="btn" 
                               onclick="return confirm('Ви впевнені, що хочете скасувати цю співбесіду?')">Скасувати</a>
                            <a href="index.php?page=complete_interview&id=<?= $interview['id'] ?>" class="btn">Завершити</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>
</div>