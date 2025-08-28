<?php
// Перевірка авторизації
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'candidate') {
    header("Location: index.php?page=login");
    exit();
}

$user_id = $_SESSION['user_id'];

// Отримання даних кандидата для зв’язку
$query = "SELECT id FROM candidates WHERE user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$candidate = $result->fetch_assoc();
$candidate_id = $candidate['id'];
$stmt->close();

// Отримання поточних записів про освіту
$query = "SELECT * FROM educations WHERE candidate_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $candidate_id);
$stmt->execute();
$educations = $stmt->get_result();
$stmt->close();

// Обробка додавання/редагування
$edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$education_data = ['institution_name' => '', 'degree' => '', 'major' => '', 'start_date' => '', 'end_date' => '', 'description' => ''];

if ($edit_id) {
    $query = "SELECT * FROM educations WHERE id = ? AND candidate_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $edit_id, $candidate_id);
    $stmt->execute();
    $education_data = $stmt->get_result()->fetch_assoc() ?: $education_data;
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $institution_name = sanitize($conn, $_POST['institution_name']);
    $degree = sanitize($conn, $_POST['degree']);
    $major = sanitize($conn, $_POST['major']);
    $start_date = !empty($_POST['start_date']) ? sanitize($conn, $_POST['start_date']) : null;
    $end_date = !empty($_POST['end_date']) ? sanitize($conn, $_POST['end_date']) : null;
    $description = !empty($_POST['description']) ? sanitize($conn, $_POST['description']) : null;

    if (isset($_POST['edit_id']) && $_POST['edit_id']) {
        $edit_id = (int)$_POST['edit_id'];
        $query = "UPDATE educations SET institution_name = ?, degree = ?, major = ?, start_date = ?, end_date = ?, description = ? WHERE id = ? AND candidate_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sssssii", $institution_name, $degree, $major, $start_date, $end_date, $description, $edit_id, $candidate_id);
    } else {
        $query = "INSERT INTO educations (candidate_id, institution_name, degree, major, start_date, end_date, description) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("isssss", $candidate_id, $institution_name, $degree, $major, $start_date, $end_date, $description);
    }

    if ($stmt->execute()) {
        $_SESSION['message'] = "Дані про освіту успішно " . (isset($_POST['edit_id']) ? 'оновлено' : 'додано') . "!";
        $_SESSION['message_type'] = 'success';
    } else {
        $_SESSION['message'] = "Помилка: " . $conn->error;
        $_SESSION['message_type'] = 'danger';
    }
    $stmt->close();
    header("Location: index.php?page=education");
    exit();
}
?>

<div class="education-page">
    <h2>Освіта</h2>
    
    <form method="post" action="" class="education-form">
        <input type="hidden" name="edit_id" value="<?= $edit_id ?>">
        
        <div class="form-group">
            <label for="institution_name">Назва закладу*</label>
            <input type="text" id="institution_name" name="institution_name" class="form-control" 
                   value="<?= htmlspecialchars($education_data['institution_name']) ?>" required>
        </div>
        
        <div class="form-group">
            <label for="degree">Ступінь</label>
            <input type="text" id="degree" name="degree" class="form-control" 
                   value="<?= htmlspecialchars($education_data['degree']) ?>">
        </div>
        
        <div class="form-group">
            <label for="major">Спеціальність</label>
            <input type="text" id="major" name="major" class="form-control" 
                   value="<?= htmlspecialchars($education_data['major']) ?>">
        </div>
        
        <div class="form-group">
            <label for="start_date">Дата початку</label>
            <input type="date" id="start_date" name="start_date" class="form-control" 
                   value="<?= htmlspecialchars($education_data['start_date'] ?? '') ?>">
        </div>
        
        <div class="form-group">
            <label for="end_date">Дата завершення</label>
            <input type="date" id="end_date" name="end_date" class="form-control" 
                   value="<?= htmlspecialchars($education_data['end_date'] ?? '') ?>">
        </div>
        
        <div class="form-group">
            <label for="description">Опис</label>
            <textarea id="description" name="description" class="form-control" rows="3"><?= htmlspecialchars($education_data['description'] ?? '') ?></textarea>
        </div>
        
        <button type="submit" class="btn"><?= $edit_id ? 'Оновити' : 'Додати' ?></button>
        <a href="index.php?page=profile" class="btn">Повернутися</a>
    </form>
    
    <h3>Мої записи про освіту</h3>
    <?php if ($educations->num_rows > 0): ?>
        <div class="education-list">
            <?php while ($edu = $educations->fetch_assoc()): ?>
                <div class="card">
                    <div class="card-body">
                        <p><strong>Заклад:</strong> <?= htmlspecialchars($edu['institution_name']) ?></p>
                        <p><strong>Ступінь:</strong> <?= htmlspecialchars($edu['degree'] ?? 'Не вказано') ?></p>
                        <p><strong>Спеціальність:</strong> <?= htmlspecialchars($edu['major'] ?? 'Не вказано') ?></p>
                        <p><strong>Період:</strong> <?= htmlspecialchars($edu['start_date'] ?? 'Не вказано') ?> - <?= htmlspecialchars($edu['end_date'] ?? 'Не вказано') ?></p>
                        <p><strong>Опис:</strong> <?= htmlspecialchars($edu['description'] ?? 'Не вказано') ?></p>
                    </div>
                    <div class="card-footer">
                        <a href="index.php?page=education&edit=<?= $edu['id'] ?>" class="btn">Редагувати</a>
                        <a href="index.php?page=education&delete=<?= $edu['id'] ?>" class="btn delete-btn" onclick="return confirm('Ви впевнені?');">Видалити</a>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <p>Ще немає записів про освіту.</p>
    <?php endif; ?>
</div>