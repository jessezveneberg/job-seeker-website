<?php
// Перевірка авторизації (опціонально, залежно від вимог)
if (!isset($_SESSION['user_id'])) {
    // Дозволяємо доступ без авторизації, але обмежуємо дії для незареєстрованих
}

// Обробка пошукового запиту
$search = isset($_GET['search']) ? sanitize($conn, $_GET['search']) : '';
$location = isset($_GET['location']) ? sanitize($conn, $_GET['location']) : '';
$category = isset($_GET['category']) ? sanitize($conn, $_GET['category']) : '';

$query = "SELECT v.*, p.title, e.company_name 
          FROM vacancies v 
          JOIN employers e ON v.employer_id = e.id 
          JOIN positions p ON v.position_id = p.id 
          WHERE v.status = 'active'";

if (!empty($search)) {
    $search = "%" . $conn->real_escape_string($search) . "%";
    $query .= " AND (p.title LIKE ? OR v.description LIKE ? OR v.requirements LIKE ?)";
}

if (!empty($location)) {
    $location = "%" . $conn->real_escape_string($location) . "%";
    $query .= " AND v.location LIKE ?";
}

if (!empty($category)) {
    $query .= " AND p.category = ?";
}

$query .= " ORDER BY v.posted_at DESC";
$stmt = $conn->prepare($query);

if ($stmt === false) {
    die("Помилка підготовки запиту: " . $conn->error . " (Запит: $query)");
}

$types = "";
$params = [];
if (!empty($search)) {
    $types .= "sss";
    $params = array_merge($params, [$search, $search, $search]);
}
if (!empty($location)) {
    $types .= "s";
    $params[] = $location;
}
if (!empty($category)) {
    $types .= "s";
    $params[] = $category;
}

if (!empty($types)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
?>

<div class="jobs-page">
    <h2>Пошук вакансій</h2>
    
    <div class="search-container">
        <form method="get" action="">
            <input type="hidden" name="page" value="jobs">
            
            <div class="search-filters">
                <div class="form-group">
                    <label for="search">Позиція, ключові слова</label>
                    <input type="text" id="search" name="search" class="form-control" value="<?= htmlspecialchars($search) ?>">
                </div>
                
                <div class="form-group">
                    <label for="location">Місце роботи</label>
                    <input type="text" id="location" name="location" class="form-control" value="<?= htmlspecialchars($location) ?>">
                </div>
                
                <div class="form-group">
                    <label for="category">Категорія</label>
                    <select id="category" name="category" class="form-control">
                        <option value="">Всі категорії</option>
                        <option value="IT" <?= $category == 'IT' ? 'selected' : '' ?>>IT</option>
                        <option value="Маркетинг" <?= $category == 'Маркетинг' ? 'selected' : '' ?>>Маркетинг</option>
                        <option value="Фінанси" <?= $category == 'Фінанси' ? 'selected' : '' ?>>Фінанси</option>
                        <option value="Продажі" <?= $category == 'Продажі' ? 'selected' : '' ?>>Продажі</option>
                        <option value="Обслуговування" <?= $category == 'Обслуговування' ? 'selected' : '' ?>>Обслуговування</option>
                    </select>
                </div>
            </div>
            
            <button type="submit" class="btn">Пошук</button>
        </form>
    </div>
    
    <div class="jobs-list">
        <?php if ($result->num_rows > 0): ?>
            <?php while ($job = $result->fetch_assoc()): ?>
                <div class="card">
                    <div class="card-header">
                        <h3><?= htmlspecialchars($job['title']) ?></h3>
                        <p><?= htmlspecialchars($job['company_name']) ?></p>
                    </div>
                    <div class="card-body">
                        <p><strong>Локація:</strong> <?= htmlspecialchars($job['location']) ?></p>
                        <p><strong>Зарплата:</strong> <?= htmlspecialchars($job['salary'] ?: 'Не вказано') ?></p>
                        <p><?= substr(htmlspecialchars($job['description']), 0, 200) ?>...</p>
                    </div>
                    <div class="card-footer">
                        <a href="index.php?page=job_details&id=<?= $job['id'] ?>" class="btn">Детальніше</a>
                        <?php if (isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'candidate'): ?>
                            <a href="index.php?page=apply_job&id=<?= $job['id'] ?>" class="btn">Подати заявку</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>Вакансій за вашими критеріями не знайдено.</p>
        <?php endif; ?>
    </div>
</div>