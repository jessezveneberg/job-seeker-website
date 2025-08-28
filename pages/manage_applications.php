<?php
// Перевірка авторизації
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'admin') {
    header("Location: index.php?page=dashboard");
    exit();
}

// Отримання списку заявок
$query = "SELECT a.*, v.title, c.full_name as candidate_name, e.company_name 
          FROM applications a 
          JOIN vacancies v ON a.vacancy_id = v.id 
          JOIN candidates c ON a.candidate_id = c.id 
          JOIN users u ON c.user_id = u.id 
          JOIN employers e ON v.employer_id = e.id 
          ORDER BY a.application_date DESC";
$applications = $conn->query($query);

// Обробка видалення
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $query = "DELETE FROM applications WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $stmt->close();
    header("Location: index.php?page=manage_applications");
    exit();
}

// Обробка редагування/додавання
$edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$application_data = ['vacancy_id' => '', 'candidate_id' => '', 'status' => 'pending', 'cover_letter' => ''];

if ($edit_id) {
    $query = "SELECT a.* FROM applications a WHERE a.id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $application_data = $stmt->get_result()->fetch_assoc() ?: $application_data;
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $vacancy_id = (int)$_POST['vacancy_id'];
    $candidate_id = (int)$_POST['candidate_id'];
    $status = sanitize($conn, $_POST['status']);
    $cover_letter = sanitize($conn, $_POST['cover_letter']);

    if (isset($_POST['edit_id']) && $_POST['edit_id']) {
        $edit_id = (int)$_POST['edit_id'];
        $query = "UPDATE applications SET vacancy_id = ?, candidate_id = ?, status = ?, cover_letter = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("iiiss", $vacancy_id, $candidate_id, $status, $cover_letter, $edit_id);
    } else {
        $query = "INSERT INTO applications (vacancy_id, candidate_id, status, cover_letter, application_date) VALUES (?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("iiss", $vacancy_id, $candidate_id, $status, $cover_letter);
    }

    if ($stmt->execute()) {
        $_SESSION['message'] = "Заявка " . ($edit_id ? 'оновлена' : 'додана') . " успішно!";
        $_SESSION['message_type'] = 'success';
    } else {
        $_SESSION['message'] = "Помилка: " . $conn->error;
        $_SESSION['message_type'] = 'danger';
    }
    $stmt->close();
    header("Location: index.php?page=manage_applications");
    exit();
}

// Отримання списку вакансій і кандидатів для форми
$vacancies = $conn->query("SELECT id, title FROM vacancies");
$candidates = $conn->query("SELECT c.id, u.full_name FROM candidates c JOIN users u ON c.user_id = u.id");
?>

<div class="manage-applications-page">
    <h2>Керування заявками</h2>
    
    <form method="post" action="" class="application-form">
        <input type="hidden" name="edit_id" value="<?= $edit_id ?>">
        
        <div class="form-group">
            <label for="vacancy_id">Вакансія*</label>
            <select id="vacancy_id" name="vacancy_id" class="form-control" required>
                <?php while ($vac = $vacancies->fetch_assoc()): ?>
                    <option value="<?= $vac['id'] ?>" <?= $application_data['vacancy_id'] == $vac['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($vac['title']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="candidate_id">Кандидат*</label>
            <select id="candidate_id" name="candidate_id" class="form-control" required>
                <?php while ($cand = $candidates->fetch_assoc()): ?>
                    <option value="<?= $cand['id'] ?>" <?= $application_data['candidate_id'] == $cand['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cand['full_name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="status">Статус*</label>
            <select id="status" name="status" class="form-control" required>
                <option value="pending" <?= $application_data['status'] == 'pending' ? 'selected' : '' ?>>Очікує</option>
                <option value="reviewed" <?= $application_data['status'] == 'reviewed' ? 'selected' : '' ?>>Переглянуто</option>
                <option value="accepted" <?= $application_data['status'] == 'accepted' ? 'selected' : '' ?>>Прийнято</option>
                <option value="rejected" <?= $application_data['status'] == 'rejected' ? 'selected' : '' ?>>Відхилено</option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="cover_letter">Супровідний лист</label>
            <textarea id="cover_letter" name="cover_letter" class="form-control" rows="3"><?= htmlspecialchars($application_data['cover_letter'] ?? '') ?></textarea>
        </div>
        
        <button type="submit" class="btn"><?= $edit_id ? 'Оновити' : 'Додати' ?></button>
        <a href="index.php?page=admin" class="btn">Повернутися</a>
    </form>
    
    <h3>Список заявок</h3>
    <table class="applications-table">
        <thead>
            <tr>
                <th>Вакансія</th>
                <th>Кандидат</th>
                <th>Компанія</th>
                <th>Статус</th>
                <th>Дата</th>
                <th>Дії</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($app = $applications->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($app['title']) ?></td>
                    <td><?= htmlspecialchars($app['candidate_name']) ?></td>
                    <td><?= htmlspecialchars($app['company_name']) ?></td>
                    <td><?= htmlspecialchars($app['status']) ?></td>
                    <td><?= date('d.m.Y', strtotime($app['application_date'])) ?></td>
                    <td>
                        <a href="index.php?page=manage_applications&edit=<?= $app['id'] ?>" class="btn">Редагувати</a>
                        <a href="index.php?page=manage_applications&delete=<?= $app['id'] ?>" class="btn delete-btn" onclick="return confirm('Ви впевнені?');">Видалити</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>