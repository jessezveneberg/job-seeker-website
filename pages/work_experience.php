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

// Отримання поточних записів про досвід роботи
$query = "SELECT * FROM work_experiences WHERE candidate_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $candidate_id);
$stmt->execute();
$experiences = $stmt->get_result();
$stmt->close();

// Обробка додавання/редагування
$edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$experience_data = ['company_name' => '', 'position' => '', 'start_date' => '', 'end_date' => '', 'responsibilities' => ''];

if ($edit_id) {
    $query = "SELECT * FROM work_experiences WHERE id = ? AND candidate_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $edit_id, $candidate_id);
    $stmt->execute();
    $experience_data = $stmt->get_result()->fetch_assoc() ?: $experience_data;
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $company_name = sanitize($conn, $_POST['company_name']);
    $position = sanitize($conn, $_POST['position']);
    $start_date = !empty($_POST['start_date']) ? sanitize($conn, $_POST['start_date']) : null;
    $end_date = !empty($_POST['end_date']) ? sanitize($conn, $_POST['end_date']) : null;
    $responsibilities = !empty($_POST['responsibilities']) ? sanitize($conn, $_POST['responsibilities']) : null;

    if (isset($_POST['edit_id']) && $_POST['edit_id']) {
        $edit_id = (int)$_POST['edit_id'];
        $query = "UPDATE work_experiences SET company_name = ?, position = ?, start_date = ?, end_date = ?, responsibilities = ? WHERE id = ? AND candidate_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sssssii", $company_name, $position, $start_date, $end_date, $responsibilities, $edit_id, $candidate_id);
    } else {
        $query = "INSERT INTO work_experiences (candidate_id, company_name, position, start_date, end_date, responsibilities) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("isssss", $candidate_id, $company_name, $position, $start_date, $end_date, $responsibilities);
    }

    if ($stmt->execute()) {
        $_SESSION['message'] = "Дані про досвід роботи успішно " . (isset($_POST['edit_id']) ? 'оновлено' : 'додано') . "!";
        $_SESSION['message_type'] = 'success';
    } else {
        $_SESSION['message'] = "Помилка: " . $conn->error;
        $_SESSION['message_type'] = 'danger';
    }
    $stmt->close();
    header("Location: index.php?page=work_experience");
    exit();
}
?>

<div class="work-experience-page">
    <h2>Досвід роботи</h2>
    
    <form method="post" action="" class="experience-form">
        <input type="hidden" name="edit_id" value="<?= $edit_id ?>">
        
        <div class="form-group">
            <label for="company_name">Назва компанії*</label>
            <input type="text" id="company_name" name="company_name" class="form-control" 
                   value="<?= htmlspecialchars($experience_data['company_name']) ?>" required>
        </div>
        
        <div class="form-group">
            <label for="position">Посада*</label>
            <input type="text" id="position" name="position" class="form-control" 
                   value="<?= htmlspecialchars($experience_data['position']) ?>" required>
        </div>
        
        <div class="form-group">
            <label for="start_date">Дата початку</label>
            <input type="date" id="start_date" name="start_date" class="form-control" 
                   value="<?= htmlspecialchars($experience_data['start_date'] ?? '') ?>">
        </div>
        
        <div class="form-group">
            <label for="end_date">Дата завершення</label>
            <input type="date" id="end_date" name="end_date" class="form-control" 
                   value="<?= htmlspecialchars($experience_data['end_date'] ?? '') ?>">
        </div>
        
        <div class="form-group">
            <label for="responsibilities">Обов'язки</label>
            <textarea id="responsibilities" name="responsibilities" class="form-control" rows="3"><?= htmlspecialchars($experience_data['responsibilities'] ?? '') ?></textarea>
        </div>
        
        <button type="submit" class="btn"><?= $edit_id ? 'Оновити' : 'Додати' ?></button>
        <a href="index.php?page=profile" class="btn">Повернутися</a>
    </form>
    
    <h3>Мої записи про досвід роботи</h3>
    <?php if ($experiences->num_rows > 0): ?>
        <div class="experience-list">
            <?php while ($exp = $experiences->fetch_assoc()): ?>
                <div class="card">
                    <div class="card-body">
                        <p><strong>Компанія:</strong> <?= htmlspecialchars($exp['company_name']) ?></p>
                        <p><strong>Посада:</strong> <?= htmlspecialchars($exp['position']) ?></p>
                        <p><strong>Період:</strong> <?= htmlspecialchars($exp['start_date'] ?? 'Не вказано') ?> - <?= htmlspecialchars($exp['end_date'] ?? 'Не вказано') ?></p>
                        <p><strong>Обов'язки:</strong> <?= htmlspecialchars($exp['responsibilities'] ?? 'Не вказано') ?></p>
                    </div>
                    <div class="card-footer">
                        <a href="index.php?page=work_experience&edit=<?= $exp['id'] ?>" class="btn">Редагувати</a>
                        <a href="index.php?page=work_experience&delete=<?= $exp['id'] ?>" class="btn delete-btn" onclick="return confirm('Ви впевнені?');">Видалити</a>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <p>Ще немає записів про досвід роботи.</p>
    <?php endif; ?>
</div>