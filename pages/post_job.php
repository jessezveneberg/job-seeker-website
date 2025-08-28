<?php
// Перевірка авторизації
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'employer') {
    header("Location: index.php?page=dashboard");
    exit();
}

// Отримання ID роботодавця
$user_id = $_SESSION['user_id'];
$query = "SELECT id FROM employers WHERE user_id = ?";
$stmt = $conn->prepare($query);
if ($stmt === false) {
    die("Помилка підготовки запиту (employers): " . $conn->error . " (Запит: $query)");
}
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$employer = $result->fetch_assoc();
$employer_id = $employer['id'];
$stmt->close();

// Отримання списку позицій для форми
$query = "SELECT id, title FROM positions";
$positions = $conn->query($query);
if ($positions === false) {
    die("Помилка виконання запиту (positions): " . $conn->error . " (Запит: $query)");
}

// Обробка форми
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $position_id = (int)$_POST['position_id'];
    $description = sanitize($conn, $_POST['description']);
    $requirements = sanitize($conn, $_POST['requirements']);
    $salary = sanitize($conn, $_POST['salary']);
    $location = sanitize($conn, $_POST['location']);
    
    $query = "INSERT INTO vacancies (employer_id, position_id, description, requirements, salary, location, posted_at) 
              VALUES (?, ?, ?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($query);
    if ($stmt === false) {
        die("Помилка підготовки запиту (vacancies): " . $conn->error . " (Запит: $query)");
    }
    $stmt->bind_param("iissss", $employer_id, $position_id, $description, $requirements, $salary, $location);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Вакансію успішно створено!";
        $_SESSION['message_type'] = 'success';
        header("Location: index.php?page=manage_vacancies");
        exit();
    } else {
        $_SESSION['message'] = "Помилка при створенні вакансії: " . $conn->error;
        $_SESSION['message_type'] = 'danger';
    }
    $stmt->close();
}
?>

<div class="post-job">
    <h2>Створення нової вакансії</h2>
    
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?= $_SESSION['message_type'] ?>"><?= htmlspecialchars($_SESSION['message']) ?></div>
        <?php unset($_SESSION['message']); unset($_SESSION['message_type']); ?>
    <?php endif; ?>
    
    <form method="post" action="">
        <div class="form-group">
            <label for="position_id">Позиція*</label>
            <select id="position_id" name="position_id" class="form-control" required>
                <option value="">Оберіть позицію</option>
                <?php while ($pos = $positions->fetch_assoc()): ?>
                    <option value="<?= $pos['id'] ?>">
                        <?= htmlspecialchars($pos['title']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="description">Опис вакансії*</label>
            <textarea id="description" name="description" class="form-control" rows="8" required></textarea>
        </div>
        
        <div class="form-group">
            <label for="requirements">Вимоги до кандидата*</label>
            <textarea id="requirements" name="requirements" class="form-control" rows="8" required></textarea>
        </div>
        
        <div class="form-group">
            <label for="salary">Зарплата</label>
            <input type="text" id="salary" name="salary" class="form-control">
        </div>
        
        <div class="form-group">
            <label for="location">Місце роботи*</label>
            <input type="text" id="location" name="location" class="form-control" required>
        </div>
        
        <button type="submit" class="btn">Опублікувати вакансію</button>
        <a href="index.php?page=manage_vacancies" class="btn">Скасувати</a>
    </form>
</div>