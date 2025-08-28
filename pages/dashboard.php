<?php
// Перевірка авторизації
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php?page=login");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

// Використання підготовлених запитів для безпеки
if ($user_type == 'candidate') {
    // Отримання інформації про кандидата
    $query = "SELECT c.* FROM candidates c WHERE c.user_id = ?";
    $stmt = $conn->prepare($query);
    if ($stmt === false) {
        die("Помилка підготовки запиту: " . $conn->error . " (Запит: $query)");
    }
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $profile = $result->fetch_assoc();
    $stmt->close();

    // Кількість активних заявок
    $query = "SELECT COUNT(*) as total FROM applications a 
              JOIN candidates c ON a.candidate_id = c.id 
              WHERE c.user_id = ? AND a.status = 'pending'";
    $stmt = $conn->prepare($query);
    if ($stmt === false) {
        die("Помилка підготовки запиту: " . $conn->error . " (Запит: $query)");
    }
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $pending_applications = $result->fetch_assoc()['total'];
    $stmt->close();

    // Майбутні співбесіди
    $query = "SELECT i.*, p.title as job_title, e.company_name 
              FROM interviews i
              JOIN applications a ON i.application_id = a.id
              JOIN vacancies v ON a.vacancy_id = v.id
              JOIN positions p ON v.position_id = p.id
              JOIN employers e ON v.employer_id = e.id
              JOIN candidates c ON a.candidate_id = c.id
              WHERE c.user_id = ? AND i.status = 'scheduled' 
              AND i.interview_date > NOW()
              ORDER BY i.interview_date ASC LIMIT 3";
    $stmt = $conn->prepare($query);
    if ($stmt === false) {
        die("Помилка підготовки запиту: " . $conn->error . " (Запит: $query)");
    }
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $interviews = $stmt->get_result();
    $stmt->close();

} elseif ($user_type == 'employer') {
    // Отримання інформації про роботодавця
    $query = "SELECT e.* FROM employers e WHERE e.user_id = ?";
    $stmt = $conn->prepare($query);
    if ($stmt === false) {
        die("Помилка підготовки запиту: " . $conn->error . " (Запит: $query)");
    }
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $profile = $result->fetch_assoc();
    $employer_id = $profile['id'];
    $stmt->close();

    // Кількість активних вакансій
    $query = "SELECT COUNT(*) as total FROM vacancies WHERE employer_id = ? AND status = 'active'";
    $stmt = $conn->prepare($query);
    if ($stmt === false) {
        die("Помилка підготовки запиту: " . $conn->error . " (Запит: $query)");
    }
    $stmt->bind_param("i", $employer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $active_jobs = $result->fetch_assoc()['total'];
    $stmt->close();

    // Кількість нових заявок
    $query = "SELECT COUNT(*) as total FROM applications a 
              JOIN vacancies v ON a.vacancy_id = v.id 
              WHERE v.employer_id = ? AND a.status = 'pending'";
    $stmt = $conn->prepare($query);
    if ($stmt === false) {
        die("Помилка підготовки запиту: " . $conn->error . " (Запит: $query)");
    }
    $stmt->bind_param("i", $employer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $new_applications = $result->fetch_assoc()['total'];
    $stmt->close();

    // Майбутні співбесіди
    $query = "SELECT i.*, p.title as job_title, c.id as candidate_id, u.full_name as candidate_name 
              FROM interviews i
              JOIN applications a ON i.application_id = a.id
              JOIN vacancies v ON a.vacancy_id = v.id
              JOIN positions p ON v.position_id = p.id
              JOIN candidates c ON a.candidate_id = c.id
              JOIN users u ON c.user_id = u.id
              WHERE v.employer_id = ? AND i.status = 'scheduled' 
              AND i.interview_date > NOW()
              ORDER BY i.interview_date ASC LIMIT 3";
    $stmt = $conn->prepare($query);
    if ($stmt === false) {
        die("Помилка підготовки запиту: " . $conn->error . " (Запит: $query)");
    }
    $stmt->bind_param("i", $employer_id);
    $stmt->execute();
    $interviews = $stmt->get_result();
    $stmt->close();
}
?>

<div class="dashboard">
    <h2>Ласкаво просимо, <?= htmlspecialchars($_SESSION['full_name']) ?>!</h2>
    
    <?php if ($user_type == 'candidate'): ?>
        <div class="stats">
            <div class="stat-card">
                <h3>Активні заявки</h3>
                <p><?= $pending_applications ?></p>
            </div>
        </div>
        
        <div class="upcoming-interviews">
            <h3>Майбутні співбесіди</h3>
            <?php if ($interviews->num_rows > 0): ?>
                <div class="interviews-list">
                    <?php while ($interview = $interviews->fetch_assoc()): ?>
                        <div class="card">
                            <div class="card-header">
                                <h4><?= htmlspecialchars($interview['job_title']) ?></h4>
                                <p><?= htmlspecialchars($interview['company_name']) ?></p>
                            </div>
                            <div class="card-body">
                                <p><strong>Дата:</strong> <?= date('d.m.Y H:i', strtotime($interview['interview_date'])) ?></p>
                                <p><strong>Місце:</strong> <?= htmlspecialchars($interview['location']) ?></p>
                            </div>
                            <div class="card-footer">
                                <a href="index.php?page=interview_details&id=<?= $interview['id'] ?>" class="btn">Деталі</a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p>У вас немає запланованих співбесід.</p>
            <?php endif; ?>
        </div>
        
        <div class="actions">
            <a href="index.php?page=jobs" class="btn">Пошук вакансій</a>
            <a href="index.php?page=profile" class="btn">Редагувати профіль</a>
            <a href="index.php?page=education" class="btn">Додати освіту</a>
            <a href="index.php?page=work_experience" class="btn">Додати досвід роботи</a>
        </div>
        
    <?php elseif ($user_type == 'employer'): ?>
        <div class="stats">
            <div class="stat-card">
                <h3>Активні вакансії</h3>
                <p><?= $active_jobs ?></p>
            </div>
            <div class="stat-card">
                <h3>Нові заявки</h3>
                <p><?= $new_applications ?></p>
            </div>
        </div>
        
        <div class="upcoming-interviews">
            <h3>Майбутні співбесіди</h3>
            <?php if ($interviews->num_rows > 0): ?>
                <div class="interviews-list">
                    <?php while ($interview = $interviews->fetch_assoc()): ?>
                        <div class="card">
                            <div class="card-header">
                                <h4><?= htmlspecialchars($interview['job_title']) ?></h4>
                                <p><?= htmlspecialchars($interview['candidate_name']) ?></p>
                            </div>
                            <div class="card-body">
                                <p><strong>Дата:</strong> <?= date('d.m.Y H:i', strtotime($interview['interview_date'])) ?></p>
                                <p><strong>Місце:</strong> <?= htmlspecialchars($interview['location']) ?></p>
                            </div>
                            <div class="card-footer">
                                <a href="index.php?page=interview_details&id=<?= $interview['id'] ?>" class="btn">Деталі</a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p>У вас немає запланованих співбесід.</p>
            <?php endif; ?>
        </div>
        
        <div class="actions">
            <a href="index.php?page=post_job" class="btn">Створити вакансію</a>
            <a href="index.php?page=profile" class="btn">Редагувати профіль</a>
            <a href="index.php?page=manage_jobs" class="btn">Управління вакансіями</a>
            <a href="index.php?page=employees" class="btn">Співробітники</a>
        </div>
    <?php endif; ?>
</div>