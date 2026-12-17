<?php
session_start();

if (!isset($_SESSION['user_id'])) {
  header("Location: index.php");
  exit();
}

include 'db-connection.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

$isManager = ($_SESSION['role'] == 'Менеджер ломбарду');
$search    = isset($_GET['search']) ? mysqli_escape_string($link, $_GET['search']) : '';
$filter    = isset($_GET['filter']) ? $_GET['filter'] : '';
$mail_sent = false;

$sql = "SELECT * FROM categories";

if ($filter == 'most_popular') {
  /* Запит 1. Найпопулярніші категорії */
  $sql = "SELECT c.CategoryName, COUNT(p.PawnID) as TotalCount 
          FROM categories c 
          LEFT JOIN pawns p ON c.CategoryID = p.CategoryID 
          GROUP BY c.CategoryID 
          ORDER BY TotalCount DESC";
} elseif ($filter == 'avg_loan') {
  /* Запит 2. Середній чек категорій */
  $sql = "SELECT c.CategoryName, AVG(p.LoanAmount) as AvgAmount 
          FROM categories c 
          JOIN pawns p ON c.CategoryID = p.CategoryID 
          GROUP BY c.CategoryID";
} elseif ($filter == 'above_avg') {
  /* Запит 3. Категорії вище середньої суми */
  $sql = "SELECT c.CategoryName, AVG(p.LoanAmount) as AvgAmount
          FROM categories c
          JOIN pawns p ON c.CategoryID = p.CategoryID
          GROUP BY c.CategoryID
          HAVING AVG(p.LoanAmount) > (SELECT AVG(LoanAmount) FROM pawns)
          ORDER BY AvgAmount DESC";
} elseif ($search != '') {
  /* Пошук */
  $sql = "SELECT * FROM categories WHERE 
          CategoryName LIKE '%$search%' OR Description LIKE '%$search%'";
}

$result = mysqli_query($link, $sql);

if ($filter != '' && isset($_GET['send_email'])) {
  $res2      = mysqli_query($link, $sql);
  $rows_data = [];
  while ($r = mysqli_fetch_assoc($res2)) $rows_data[] = $r;

  if ($filter == 'most_popular') {
    $subject   = 'Найпопулярніші категорії';
    $tableHTML = "<h2>$subject</h2><table border='1' cellpadding='8' cellspacing='0' style='border-collapse:collapse'><tr><th>Назва категорії</th><th>Кількість застав</th></tr>";
    foreach ($rows_data as $r)
      $tableHTML .= "<tr><td>" . htmlspecialchars($r['CategoryName']) . "</td><td>" . $r['TotalCount'] . "</td></tr>";
  } elseif ($filter == 'avg_loan') {
    $subject   = 'Середній чек категорій';
    $tableHTML = "<h2>$subject</h2><table border='1' cellpadding='8' cellspacing='0' style='border-collapse:collapse'><tr><th>Назва категорії</th><th>Середня сума</th></tr>";
    foreach ($rows_data as $r)
      $tableHTML .= "<tr><td>" . htmlspecialchars($r['CategoryName']) . "</td><td>" . number_format($r['AvgAmount'], 2, '.', ' ') . " грн.</td></tr>";
  } elseif ($filter == 'above_avg') {
    $subject   = 'Категорії вище середньої суми';
    $tableHTML = "<h2>$subject</h2><table border='1' cellpadding='8' cellspacing='0' style='border-collapse:collapse'><tr><th>Назва категорії</th><th>Середня сума</th></tr>";
    foreach ($rows_data as $r)
      $tableHTML .= "<tr><td>" . htmlspecialchars($r['CategoryName']) . "</td><td>" . number_format($r['AvgAmount'], 2, '.', ' ') . " грн.</td></tr>";
  }
  $tableHTML .= "</table>";

  $mail = new PHPMailer(true);
  try {
    $mail->isSMTP(); $mail->Host = 'sandbox.smtp.mailtrap.io';
    $mail->SMTPAuth = true;
    $mail->Username = 'dbc17d28717729';
    $mail->Password = '8b0a404a4b518e';
    $mail->SMTPSecure = false; $mail->Port = 2525; $mail->CharSet = 'UTF-8';
    $mail->setFrom('noreply@lombard.com', 'Ломбард');
    $mail->addAddress('tmatvejcuk9@icloud.com', 'Адміністратор');
    $mail->isHTML(true);
    $mail->Subject = 'Результати запиту: ' . $subject;
    $mail->Body    = $tableHTML;
    $mail->send();
    $mail_sent = true;
  } catch (Exception $e) { error_log($mail->ErrorInfo); }

  $result = mysqli_query($link, $sql);
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Categories</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="./styles/tables-style.css">
  <link rel="stylesheet" href="./styles/header-footer.css">
</head>
<body>
  <div class="header">
    <a href="./main.php">Головна</a>
    <a href="./table-clients.php">Таблиця клієнтів</a>
    <a href="./table-employees.php">Таблиця співробітників</a>
    <a href="./table-categories.php" style="color: rgb(184, 12, 12);">Таблиця категорій</a>
    <a href="./table-pawns.php">Таблиця застав</a>
    <a href="./table-payments.php">Таблиця виплат</a>
    <a href="./table-sales.php">Таблиця продажів</a>
    <a href="./add-forms/add-comments.php" style="color: rgb(14, 122, 0);">Відгуки</a>
    <?php echo $_SESSION['role']; ?>
    <a href="logout.php" style="color: rgb(184, 12, 12);">Вийти</a>
  </div>

  <div class="btn-add-search">
    <?php if ($isManager): ?>
      <a href="./add-forms/add-categories-form.php"><button class="btn-add">Додати</button></a>
    <?php endif; ?>
    <form action="" method="GET" class="search-container">
      <input type="text" name="search" class="search-input" placeholder="Шукати..." value="<?php echo htmlspecialchars($search); ?>">
      <button type="submit" class="btn-search">Шукати</button>
      <?php if ($search != ''): ?><a href="./table-categories.php" class="btn-cancel">Скинути</a><?php endif; ?>
    </form>
  </div>

  <?php if ($mail_sent): ?>
    <div style="margin:10px 20px;padding:10px 20px;background:#d4edda;border-left:5px solid #28a745;border-radius:5px;">
      ✅ Результати успішно надіслано на пошту!
    </div>
  <?php endif; ?>

  <table>
    <?php if ($filter == 'most_popular'): ?>
      <tr><th>Назва категорії</th><th>Кількість застав (шт)</th></tr>
      <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr><td><?php echo $row['CategoryName']; ?></td><td><b><?php echo $row['TotalCount']; ?></b></td></tr>
      <?php endwhile; ?>

    <?php elseif ($filter == 'avg_loan'): ?>
      <tr><th>Назва категорії</th><th>Середня сума застави</th></tr>
      <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr><td><?php echo $row['CategoryName']; ?></td><td><b><?php echo number_format($row['AvgAmount'], 2, '.', ' '); ?> грн.</b></td></tr>
      <?php endwhile; ?>

    <?php elseif ($filter == 'above_avg'): ?>
      <tr><th>Назва категорії</th><th>Середня сума застави</th></tr>
      <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr><td><?php echo $row['CategoryName']; ?></td><td><b><?php echo number_format($row['AvgAmount'], 2, '.', ' '); ?> грн.</b></td></tr>
      <?php endwhile; ?>

    <?php else: ?>
      <tr>
        <th>ID категорії</th><th>Назва категорії</th><th>Опис</th>
        <?php if ($isManager): ?><th>Видалити/Змінити</th><?php endif; ?>
      </tr>
      <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr>
          <td><?php echo $row['CategoryID']; ?></td>
          <td><?php echo $row['CategoryName']; ?></td>
          <td><?php echo $row['Description']; ?></td>
          <?php if ($isManager): ?>
            <td>
              <a href='./delete-forms/delete-category.php?id=<?php echo $row['CategoryID']; ?>' class='btn-delete' onclick='return confirm("Ви впевнені?")'>Видалити</a>
              <a href='./edit-forms/edit-category.php?id=<?php echo $row['CategoryID']; ?>' class='btn-edit'>Змінити</a>
            </td>
          <?php endif; ?>
        </tr>
      <?php endwhile; ?>
    <?php endif; ?>
  </table>

  <div class="query-buttons">
    <a href="?filter=most_popular" class="btn-query-1">Найпопулярніші категорії</a>
    <a href="?filter=avg_loan" class="btn-query-2">Середній чек категорій</a>
    <a href="?filter=above_avg" class="btn-query-3">Категорії вище середньої</a>
    <?php if ($filter != ''): ?>
      <a href="?filter=<?php echo $filter; ?>&send_email=1" class="btn-query-send">📧 Надіслати на пошту</a>
      <a href="./table-categories.php" class="btn-query">Скинути</a>
    <?php endif; ?>
  </div>

  <div class="footer">
    <p>Тетяна Матвійчук, ПТ-23-1</p>
    <p>2026 рік</p>
  </div>
</body>
</html>