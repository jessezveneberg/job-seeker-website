<?php
// Перевірка авторизації
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'employer') {
    header("Location: index.php?page=dashboard");
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php?page=manage_vacancies");
    exit();
}

$job_id = (int)sanitize($conn, $_GET['id']);

// Перевірка, що вакансія належить цьому роботодавцю
$user_id = $_SESSION['user_id'];
$query = "SELECT v.* 
          FROM vacancies v 
          JOIN employers e ON v.employer_id = e.id 
          WHERE v.id = ? AND e.user_id = ?";
$stmt = $conn->prepare($query);
if ($stmt === false) {
    die("Помилка підготовки запиту: " . $conn->error . " (Запит: $query)");
}
$stmt->bind_param("ii", $job_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();

if ($result->num_rows == 0) {
    $_SESSION['message'] = "Вакансія не знайдена або доступ заборонено.";
    $_SESSION['message_type'] = 'danger';
    header("Location: index.php?page=manage_vacancies");
    exit();
}

$job = $result->fetch_assoc();

// Отримання списку позицій для форми
$query = "SELECT id, title FROM positions";
$positions = $conn->query($query);
if ($positions === false) {
    die("Помилка виконання запиту (positions): " . $conn->error . " (Запит: $query)");
}

// Обробка форми оновлення
// Обробка форми оновлення
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $position_id = (int)$_POST['position_id'];
    $description = sanitize($conn, $_POST['description']);
    $requirements = sanitize($conn, $_POST['requirements']);
    $salary = sanitize($conn, $_POST['salary']);
    $location = sanitize($conn, $_POST['location']);
    $status = sanitize($conn, $_POST['status']);
    
    $query = "UPDATE vacancies SET 
              position_id = ?, 
              description = ?, 
              requirements = ?, 
              salary = ?, 
              location = ?, 
              status = ? 
              WHERE id = ?";
    $stmt = $conn->prepare($query);
    if ($stmt === false) {
        die("Помилка підготовки оновлення: " . $conn->error . " (Запит: $query)");
    }
    // Corrected bind_param - now with 7 parameters matching the 7 placeholders
    $stmt->bind_param("isssssi", $position_id, $description, $requirements, $salary, $location, $status, $job_id);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Вакансію успішно оновлено!";
        $_SESSION['message_type'] = 'success';
        header("Location: index.php?page=manage_vacancies");
        exit();
    } else {
        $_SESSION['message'] = "Помилка при оновленні вакансії: " . $conn->error;
        $_SESSION['message_type'] = 'danger';
    }
    $stmt->close();
}
?>

<div class="edit-job">
    <h2>Редагування вакансії</h2>
    
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?= $_SESSION['message_type'] ?>"><?= htmlspecialchars($_SESSION['message']) ?></div>
        <?php unset($_SESSION['message']); unset($_SESSION['message_type']); ?>
    <?php endif; ?>
    
    <form method="post" action="">
        <div class="form-group">
            <label for="position_id">Позиція*</label>
            <select id="position_id" name="position_id" class="form-control" required>
                <?php while ($pos = $positions->fetch_assoc()): ?>
                    <option value="<?= $pos['id'] ?>" <?= $job['position_id'] == $pos['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($pos['title']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="description">Опис вакансії*</label>
            <textarea id="description" name="description" class="form-control" rows="8" required><?= htmlspecialchars($job['description']) ?></textarea>
        </div>
        
        <div class="form-group">
            <label for="requirements">Вимоги до кандидата*</label>
            <textarea id="requirements" name="requirements" class="form-control" rows="8" required><?= htmlspecialchars($job['requirements']) ?></textarea>
        </div>
        
        <div class="form-group">
            <label for="salary">Зарплата</label>
            <input type="text" id="salary" name="salary" class="form-control" 
                   value="<?= htmlspecialchars($job['salary'] ?? '') ?>">
        </div>
        
        <div class="form-group">
            <label for="location">Місце роботи*</label>
            <input type="text" id="location" name="location" class="form-control" 
                   value="<?= htmlspecialchars($job['location'] ?? '') ?>" required>
        </div>
        
        <div class="form-group">
            <label for="status">Статус*</label>
            <select id="status" name="status" class="form-control" required>
                <option value="active" <?= $job['status'] == 'active' ? 'selected' : '' ?>>Активна</option>
                <option value="inactive" <?= $job['status'] == 'inactive' ? 'selected' : '' ?>>Неактивна</option>
                <option value="filled" <?= $job['status'] == 'filled' ? 'selected' : '' ?>>Закрита</option>
            </select>
        </div>
        
        <button type="submit" class="btn">Зберегти зміни</button>
        <a href="index.php?page=manage_vacancies" class="btn">Скасувати</a>
    </form>
</div>