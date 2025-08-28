<section id="showcase">
    <div class="container">
        <h1>Професійне працевлаштування</h1>
        <p>Знайдіть ідеальну роботу або ідеального кандидата з нашою допомогою</p>
    </div>
</section>

<section id="boxes">
    <div class="container">
        <div class="box">
            <h3>Для шукачів роботи</h3>
            <p>Знайдіть роботу, яка відповідає вашим навичкам та амбіціям.</p>
            <?php if (!isset($_SESSION['user_id'])): ?>
                <a href="index.php?page=register&type=candidate" class="btn">Зареєструватися</a>
            <?php endif; ?>
        </div>
        <div class="box">
            <h3>Для роботодавців</h3>
            <p>Знайдіть кваліфікованих спеціалістів для свого бізнесу.</p>
            <?php if (!isset($_SESSION['user_id'])): ?>
                <a href="index.php?page=register&type=employer" class="btn">Зареєструватися</a>
            <?php endif; ?>
        </div>
        <div class="box">
            <h3>Наші послуги</h3>
            <p>Підбір персоналу, консультації, тестування, співбесіди.</p>
            <a href="index.php?page=about" class="btn">Дізнатися більше</a>
        </div>
    </div>
</section>

<?php
// Показуємо останні вакансії
$query = "SELECT v.*, p.title, e.company_name 
          FROM vacancies v 
          JOIN employers e ON v.employer_id = e.id 
          JOIN positions p ON v.position_id = p.id 
          WHERE v.status = 'active' 
          ORDER BY v.posted_at DESC LIMIT 5";
$stmt = $conn->prepare($query);
if ($stmt === false) {
    die("Помилка підготовки запиту: " . $conn->error . " (Запит: $query)");
}
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0): ?>
    <section id="latest-jobs">
        <div class="container">
            <h2>Останні вакансії</h2>
            <div class="jobs-list">
                <?php while ($job = $result->fetch_assoc()): ?>
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><?= htmlspecialchars($job['title']) ?></h3>
                            <p class="card-subtitle"><?= htmlspecialchars($job['company_name']) ?></p>
                        </div>
                        <div class="card-body">
                            <p><strong>Локація:</strong> <?= htmlspecialchars($job['location']) ?></p>
                            <p><strong>Зарплата:</strong> <?= htmlspecialchars($job['salary'] ?: 'Не вказано') ?></p>
                            <p><?= substr(htmlspecialchars($job['description']), 0, 150) ?>...</p>
                        </div>
                        <div class="card-footer">
                            <a href="index.php?page=job_details&id=<?= $job['id'] ?>" class="btn">Детальніше</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </section>
<?php endif;
$stmt->close();
?>