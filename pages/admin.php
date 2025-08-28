<?php
// Перевірка авторизації
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'admin') {
    header("Location: index.php?page=dashboard");
    exit();
}

// Статистика
$users_count = $conn->query("SELECT COUNT(*) as total FROM users")->fetch_assoc()['total'];
$query = "SELECT COUNT(*) as total FROM vacancies";
$jobs_count = $conn->query($query)->fetch_assoc()['total'];
$query = "SELECT COUNT(*) as total FROM applications";
$applications_count = $conn->query($query)->fetch_assoc()['total'];
$query = "SELECT COUNT(*) as total FROM interviews";
$interviews_count = $conn->query($query)->fetch_assoc()['total'];

// Останні користувачі
$recent_users = $conn->query("SELECT id, full_name, email, user_type, created_at FROM users ORDER BY created_at DESC LIMIT 5");

// Останні вакансії
$query = "SELECT v.*, p.title, e.company_name 
          FROM vacancies v 
          JOIN employers e ON v.employer_id = e.id 
          JOIN positions p ON v.position_id = p.id 
          ORDER BY v.posted_at DESC LIMIT 5";
$recent_jobs = $conn->query($query);
?>

<div class="admin-dashboard">
    <h2>Адміністративна панель</h2>
    
    <div class="stats">
        <div class="stat-card">
            <h3>Користувачі</h3>
            <p><?= $users_count ?></p>
        </div>
        <div class="stat-card">
            <h3>Вакансії</h3>
            <p><?= $jobs_count ?></p>
        </div>
        <div class="stat-card">
            <h3>Заявки</h3>
            <p><?= $applications_count ?></p>
        </div>
        <div class="stat-card">
            <h3>Співбесіди</h3>
            <p><?= $interviews_count ?></p>
        </div>
    </div>
    
    <div class="recent-data">
        <div class="recent-users">
            <h3>Останні користувачі</h3>
            <table>
                <thead>
                    <tr>
                        <th>Ім'я</th>
                        <th>Email</th>
                        <th>Тип</th>
                        <th>Дата реєстрації</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = $recent_users->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($user['full_name'] ?? 'Не вказано') ?></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td><?= htmlspecialchars($user['user_type']) ?></td>
                            <td><?= date('d.m.Y', strtotime($user['created_at'])) ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <div class="recent-jobs">
            <h3>Останні вакансії</h3>
            <table>
                <thead>
                    <tr>
                        <th>Позиція</th>
                        <th>Компанія</th>
                        <th>Локація</th>
                        <th>Статус</th>
                        <th>Дата</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($job = $recent_jobs->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($job['title']) ?></td>
                            <td><?= htmlspecialchars($job['company_name']) ?></td>
                            <td><?= htmlspecialchars($job['location']) ?></td>
                            <td><?= htmlspecialchars($job['status']) ?></td>
                            <td><?= date('d.m.Y', strtotime($job['posted_at'])) ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div class="admin-actions">
        <a href="index.php?page=manage_users" class="btn">Керування користувачами</a>
        <a href="index.php?page=manage_vacancies" class="btn">Керування вакансіями</a>
        <a href="index.php?page=manage_applications" class="btn">Керування заявками</a>
    </div>
</div>