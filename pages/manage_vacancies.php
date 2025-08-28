<?php
// Перевірка авторизації
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'admin') {
    header("Location: index.php?page=dashboard");
    exit();
}

// Отримання списку вакансій
$query = "SELECT v.*, p.title, e.company_name 
          FROM vacancies v 
          JOIN employers e ON v.employer_id = e.id 
          JOIN positions p ON v.position_id = p.id 
          ORDER BY v.posted_at DESC";
$vacancies = $conn->query($query);

// Обробка видалення
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $query = "DELETE FROM vacancies WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $stmt->close();
    header("Location: index.php?page=manage_vacancies");
    exit();
}

// Обробка редагування/додавання
$edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$vacancy_data = ['employer_id' => '', 'position_id' => '', 'description' => '', 'requirements' => '', 'salary' => '', 'location' => '', 'status' => 'active'];

if ($edit_id) {
    $query = "SELECT v.*, p.id as position_id FROM vacancies v 
              JOIN positions p ON v.position_id = p.id 
              WHERE v.id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $vacancy_data = $stmt->get_result()->fetch_assoc() ?: $vacancy_data;
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $employer_id = (int)$_POST['employer_id'];
    $position_id = (int)$_POST['position_id'];
    $description = sanitize($conn, $_POST['description']);
    $requirements = sanitize($conn, $_POST['requirements']);
    $salary = sanitize($conn, $_POST['salary']);
    $location = sanitize($conn, $_POST['location']);
    $status = sanitize($conn, $_POST['status']);

    if (isset($_POST['edit_id']) && $_POST['edit_id']) {
        $edit_id = (int)$_POST['edit_id'];
        $query = "UPDATE vacancies SET employer_id = ?, position_id = ?, description = ?, requirements = ?, salary = ?, location = ?, status = ?, posted_at = NOW() WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("iisssssi", $employer_id, $position_id, $description, $requirements, $salary, $location, $status, $edit_id);
    } else {
        $query = "INSERT INTO vacancies (employer_id, position_id, description, requirements, salary, location, status, posted_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("iisssss", $employer_id, $position_id, $description, $requirements, $salary, $location, $status);
    }

    if ($stmt->execute()) {
        $_SESSION['message'] = "Вакансія " . ($edit_id ? 'оновлена' : 'додана') . " успішно!";
        $_SESSION['message_type'] = 'success';
    } else {
        $_SESSION['message'] = "Помилка: " . $conn->error;
        $_SESSION['message_type'] = 'danger';
    }
    $stmt->close();
    header("Location: index.php?page=manage_vacancies");
    exit();
}

// Отримання списку роботодавців і позицій для форми
$employers = $conn->query("SELECT id, company_name FROM employers");
$positions = $conn->query("SELECT id, title FROM positions");
?>

<div class="manage-vacancies-page">
    <h2>Керування вакансіями</h2>
    
    <form method="post" action="" class="vacancy-form">
        <input type="hidden" name="edit_id" value="<?= $edit_id ?>">
        
        <div class="form-group">
            <label for="employer_id">Роботодавець*</label>
            <select id="employer_id" name="employer_id" class="form-control" required>
                <?php while ($emp = $employers->fetch_assoc()): ?>
                    <option value="<?= $emp['id'] ?>" <?= $vacancy_data['employer_id'] == $emp['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($emp['company_name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="position_id">Позиція*</label>
            <select id="position_id" name="position_id" class="form-control" required>
                <?php while ($pos = $positions->fetch_assoc()): ?>
                    <option value="<?= $pos['id'] ?>" <?= $vacancy_data['position_id'] == $pos['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($pos['title']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="description">Опис*</label>
            <textarea id="description" name="description" class="form-control" rows="3" required><?= htmlspecialchars($vacancy_data['description']) ?></textarea>
        </div>
        
        <div class="form-group">
            <label for="requirements">Вимоги*</label>
            <textarea id="requirements" name="requirements" class="form-control" rows="3" required><?= htmlspecialchars($vacancy_data['requirements']) ?></textarea>
        </div>
        
        <div class="form-group">
            <label for="salary">Зарплата</label>
            <input type="text" id="salary" name="salary" class="form-control" value="<?= htmlspecialchars($vacancy_data['salary'] ?? '') ?>">
        </div>
        
        <div class="form-group">
            <label for="location">Локація</label>
            <input type="text" id="location" name="location" class="form-control" value="<?= htmlspecialchars($vacancy_data['location'] ?? '') ?>">
        </div>
        
        <div class="form-group">
            <label for="status">Статус*</label>
            <select id="status" name="status" class="form-control" required>
                <option value="active" <?= $vacancy_data['status'] == 'active' ? 'selected' : '' ?>>Активна</option>
                <option value="inactive" <?= $vacancy_data['status'] == 'inactive' ? 'selected' : '' ?>>Неактивна</option>
                <option value="filled" <?= $vacancy_data['status'] == 'filled' ? 'selected' : '' ?>>Закрита</option>
            </select>
        </div>
        
        <button type="submit" class="btn"><?= $edit_id ? 'Оновити' : 'Додати' ?></button>
        <a href="index.php?page=admin" class="btn">Повернутися</a>
    </form>
    
    <h3>Список вакансій</h3>
    <table class="vacancies-table">
        <thead>
            <tr>
                <th>Позиція</th>
                <th>Компанія</th>
                <th>Локація</th>
                <th>Статус</th>
                <th>Дата</th>
                <th>Дії</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($vacancy = $vacancies->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($vacancy['title']) ?></td>
                    <td><?= htmlspecialchars($vacancy['company_name']) ?></td>
                    <td><?= htmlspecialchars($vacancy['location'] ?? 'Не вказано') ?></td>
                    <td><?= htmlspecialchars($vacancy['status']) ?></td>
                    <td><?= date('d.m.Y', strtotime($vacancy['posted_at'])) ?></td>
                    <td>
                        <a href="index.php?page=manage_vacancies&edit=<?= $vacancy['id'] ?>" class="btn">Редагувати</a>
                        <a href="index.php?page=manage_vacancies&delete=<?= $vacancy['id'] ?>" class="btn delete-btn" onclick="return confirm('Ви впевнені?');">Видалити</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>