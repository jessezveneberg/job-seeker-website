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
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$employer = $result->fetch_assoc();
$employer_id = $employer['id'];
$stmt->close();

// Отримання заявок на вакансії роботодавця
$query = "SELECT a.*, p.title AS job_title, c.id AS seeker_id, u.full_name AS seeker_name
          FROM applications a
          JOIN vacancies v ON a.vacancy_id = v.id
          JOIN positions p ON v.position_id = p.id
          JOIN candidates c ON a.candidate_id = c.id
          JOIN users u ON c.user_id = u.id
          WHERE v.employer_id = ?
          ORDER BY a.application_date DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $employer_id);
$stmt->execute();
$applications = $stmt->get_result();
$stmt->close();

// Обробка зміни статусу заявки та автоматичне зарахування на роботу
if (isset($_GET['action']) && isset($_GET['id'])) {
    $application_id = (int)sanitize($conn, $_GET['id']);
    $action = sanitize($conn, $_GET['action']);
    
    // Перевірка, що заявка належить вакансії цього роботодавця
    $check_query = "SELECT a.*, v.position_id 
                    FROM applications a
                    JOIN vacancies v ON a.vacancy_id = v.id
                    WHERE a.id = ? AND v.employer_id = ?";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param("ii", $application_id, $employer_id);
    $stmt->execute();
    $check_result = $stmt->get_result();
    $application = $check_result->fetch_assoc();
    $stmt->close();

    if ($application) {
        $new_status = '';
        
        if ($action == 'review') {
            $new_status = 'reviewed';
        } elseif ($action == 'accept') {
            $new_status = 'accepted';
        } elseif ($action == 'reject') {
            $new_status = 'rejected';
        }
        
        if (!empty($new_status)) {
            $update_query = "UPDATE applications SET status = ? WHERE id = ?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param("si", $new_status, $application_id);
            
            if ($stmt->execute()) {
                $_SESSION['message'] = "Статус заявки успішно оновлено!";
                $_SESSION['message_type'] = 'success';

                // Якщо статус змінено на 'accepted', додаємо співробітника
                if ($new_status === 'accepted') {
                    $candidate_id = $application['candidate_id'];
                    $position_id = $application['position_id'];
                    $hire_date = date('Y-m-d'); // Поточна дата як дата прийняття

                    $insert_query = "INSERT INTO employees (employer_id, candidate_id, position_id, hire_date, salary) 
                                     VALUES (?, ?, ?, ?, NULL)";
                    $stmt_insert = $conn->prepare($insert_query);
                    $stmt_insert->bind_param("iiis", $employer_id, $candidate_id, $position_id, $hire_date);
                    
                    if (!$stmt_insert->execute()) {
                        $_SESSION['message'] .= " Помилка при зарахуванні на роботу: " . $conn->error;
                        $_SESSION['message_type'] = 'danger';
                    }
                    $stmt_insert->close();
                }
            } else {
                $_SESSION['message'] = "Помилка при оновленні статусу: " . $conn->error;
                $_SESSION['message_type'] = 'danger';
            }
            $stmt->close();
        }
    } else {
        $_SESSION['message'] = "Заявка не знайдена або недоступна.";
        $_SESSION['message_type'] = 'danger';
    }
    
    header("Location: index.php?page=applications");
    exit();
}
?>

<div class="manage-applications">
    <h2>Управління заявками</h2>
    
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?= $_SESSION['message_type'] ?>"><?= htmlspecialchars($_SESSION['message']) ?></div>
        <?php unset($_SESSION['message']); unset($_SESSION['message_type']); ?>
    <?php endif; ?>
    
    <div class="applications-list">
        <?php if ($applications->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Вакансія</th>
                        <th>Кандидат</th>
                        <th>Дата заявки</th>
                        <th>Статус</th>
                        <th>Дії</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($application = $applications->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($application['job_title']) ?></td>
                            <td><?= htmlspecialchars($application['seeker_name']) ?></td>
                            <td><?= date('d.m.Y', strtotime($application['application_date'])) ?></td>
                            <td>
                                <span class="status-badge <?= strtolower($application['status']) ?>">
                                    <?= $application['status'] == 'pending' ? 'Нова' : 
                                       ($application['status'] == 'reviewed' ? 'Переглянута' : 
                                       ($application['status'] == 'accepted' ? 'Прийнята' : 'Відхилена')) ?>
                                </span>
                            </td>
                            <td class="actions">
                                <a href="index.php?page=application_details&id=<?= $application['id'] ?>" class="btn">Перегляд</a>
                                
                                <?php if ($application['status'] == 'pending' || $application['status'] == 'reviewed'): ?>
                                    <a href="index.php?page=schedule_interview&application_id=<?= $application['id'] ?>" class="btn">Запланувати співбесіду</a>
                                <?php endif; ?>
                                
                                <?php if ($application['status'] != 'reviewed'): ?>
                                    <a href="index.php?page=applications&action=review&id=<?= $application['id'] ?>" class="btn">Позначити як переглянуту</a>
                                <?php endif; ?>
                                
                                <?php if ($application['status'] != 'accepted'): ?>
                                    <a href="index.php?page=applications&action=accept&id=<?= $application['id'] ?>" class="btn">Прийняти</a>
                                <?php endif; ?>
                                
                                <?php if ($application['status'] != 'rejected'): ?>
                                    <a href="index.php?page=applications&action=reject&id=<?= $application['id'] ?>" class="btn">Відхилити</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>У вас ще немає заявок на вакансії.</p>
        <?php endif; ?>
    </div>
</div>