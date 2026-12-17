<?php
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'Менеджер ломбарду')) {
  header("Location: ./main.php");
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

$sql = "SELECT * FROM employees";

if ($filter == 'count_pawns') {
  /* Запит 1. Кількість оформлених застав */
  $sql = "SELECT e.LastName, e.FirstName, COUNT(p.PawnID) as TotalPawns 
          FROM employees e 
          LEFT JOIN pawns p ON e.EmployeeID = p.EmployeeID 
          GROUP BY e.EmployeeID";
} elseif ($filter == 'count_sales') {
  /* Запит 2. Кількість продажів */
  $sql = "SELECT e.LastName, e.FirstName, COUNT(s.SaleID) as TotalSales 
          FROM employees e 
          LEFT JOIN sales s ON e.EmployeeID = s.EmployeeID 
          GROUP BY e.EmployeeID";
} elseif ($filter == 'above_avg_pawns') {
  /* Запит 3. Співробітники активніші за середнє */
  $sql = "SELECT e.LastName, e.FirstName, COUNT(p.PawnID) as TotalPawns
          FROM employees e
          LEFT JOIN pawns p ON e.EmployeeID = p.EmployeeID
          GROUP BY e.EmployeeID
          HAVING TotalPawns > (SELECT AVG(cnt) FROM (SELECT COUNT(PawnID) as cnt FROM pawns GROUP BY EmployeeID) as sub)
          ORDER BY TotalPawns DESC";
} elseif ($search != '') {
  /* Пошук */
  $sql = "SELECT * FROM employees WHERE 
          FirstName LIKE '%$search%' OR LastName LIKE '%$search%'
          OR MiddleName LIKE '%$search%' OR Position LIKE '%$search%' OR Login LIKE '%$search%'";
}

$result = mysqli_query($link, $sql);

if ($filter != '' && isset($_GET['send_email'])) {
  $res2      = mysqli_query($link, $sql);
  $rows_data = [];
  while ($r = mysqli_fetch_assoc($res2)) $rows_data[] = $r;

  if ($filter == 'count_pawns') {
    $subject   = 'Кількість оформлених застав по співробітниках';
    $tableHTML = "<h2>$subject</h2><table border='1' cellpadding='8' cellspacing='0' style='border-collapse:collapse'><tr><th>Прізвище</th><th>Ім'я</th><th>Кількість застав</th></tr>";
    foreach ($rows_data as $r)
      $tableHTML .= "<tr><td>" . htmlspecialchars($r['LastName']) . "</td><td>" . htmlspecialchars($r['FirstName']) . "</td><td>" . $r['TotalPawns'] . "</td></tr>";
  } elseif ($filter == 'count_sales') {
    $subject   = 'Кількість продажів по співробітниках';
    $tableHTML = "<h2>$subject</h2><table border='1' cellpadding='8' cellspacing='0' style='border-collapse:collapse'><tr><th>Прізвище</th><th>Ім'я</th><th>Кількість продажів</th></tr>";
    foreach ($rows_data as $r)
      $tableHTML .= "<tr><td>" . htmlspecialchars($r['LastName']) . "</td><td>" . htmlspecialchars($r['FirstName']) . "</td><td>" . $r['TotalSales'] . "</td></tr>";
  } elseif ($filter == 'above_avg_pawns') {
    $subject   = 'Співробітники активніші за середнє';
    $tableHTML = "<h2>$subject</h2><table border='1' cellpadding='8' cellspacing='0' style='border-collapse:collapse'><tr><th>Прізвище</th><th>Ім'я</th><th>Кількість застав</th></tr>";
    foreach ($rows_data as $r)
      $tableHTML .= "<tr><td>" . htmlspecialchars($r['LastName']) . "</td><td>" . htmlspecialchars($r['FirstName']) . "</td><td>" . $r['TotalPawns'] . "</td></tr>";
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
  <title>Employees</title>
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
    <a href="./table-employees.php" style="color: rgb(184, 12, 12);">Таблиця співробітників</a>
    <a href="./table-categories.php">Таблиця категорій</a>
    <a href="./table-pawns.php">Таблиця застав</a>
    <a href="./table-payments.php">Таблиця виплат</a>
    <a href="./table-sales.php">Таблиця продажів</a>
    <a href="./add-forms/add-comments.php" style="color: rgb(14, 122, 0);">Відгуки</a>
    <?php echo $_SESSION['role']; ?>
    <a href="logout.php" style="color: rgb(184, 12, 12);">Вийти</a>
  </div>

  <div class="btn-add-search">
    <?php if ($isManager): ?>
      <a href="./add-forms/add-employees-form.php"><button class="btn-add">Додати</button></a>
    <?php endif; ?>
    <form action="" method="GET" class="search-container">
      <input type="text" name="search" class="search-input" placeholder="Шукати..." value="<?php echo htmlspecialchars($search); ?>">
      <button type="submit" class="btn-search">Шукати</button>
      <?php if ($search != ''): ?><a href="./table-employees.php" class="btn-cancel">Скинути</a><?php endif; ?>
    </form>
  </div>

  <?php if ($mail_sent): ?>
    <div style="margin:10px 20px;padding:10px 20px;background:#d4edda;border-left:5px solid #28a745;border-radius:5px;">
      ✅ Результати успішно надіслано на пошту!
    </div>
  <?php endif; ?>

  <table>
    <?php if ($filter == 'count_pawns'): ?>
      <tr><th>Прізвище</th><th>Ім'я</th><th>Оформлено застав (шт)</th></tr>
      <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr><td><?php echo $row['LastName']; ?></td><td><?php echo $row['FirstName']; ?></td><td><b><?php echo $row['TotalPawns']; ?></b></td></tr>
      <?php endwhile; ?>

    <?php elseif ($filter == 'count_sales'): ?>
      <tr><th>Прізвище</th><th>Ім'я</th><th>Здійснено продажів (шт)</th></tr>
      <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr><td><?php echo $row['LastName']; ?></td><td><?php echo $row['FirstName']; ?></td><td><b><?php echo $row['TotalSales']; ?></b></td></tr>
      <?php endwhile; ?>

    <?php elseif ($filter == 'above_avg_pawns'): ?>
      <tr><th>Прізвище</th><th>Ім'я</th><th>Кількість застав (шт)</th></tr>
      <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr><td><?php echo $row['LastName']; ?></td><td><?php echo $row['FirstName']; ?></td><td><b><?php echo $row['TotalPawns']; ?></b></td></tr>
      <?php endwhile; ?>

    <?php else: ?>
      <tr>
        <th>ID співробітника</th><th>Ім'я</th><th>Прізвище</th><th>По-батькові</th>
        <th>Посада</th><th>Логін</th><th>Пароль</th>
        <?php if ($isManager): ?><th>Видалити/Змінити</th><?php endif; ?>
      </tr>
      <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr>
          <td><?php echo $row['EmployeeID']; ?></td>
          <td><?php echo $row['FirstName']; ?></td>
          <td><?php echo $row['LastName']; ?></td>
          <td><?php echo $row['MiddleName']; ?></td>
          <td><?php echo $row['Position']; ?></td>
          <td><?php echo $row['Login']; ?></td>
          <td><?php echo $row['Password']; ?></td>
          <?php if ($isManager): ?>
            <td>
              <a href='../delete-forms/delete-employee.php?id=<?php echo $row['EmployeeID']; ?>' class='btn-delete' onclick='return confirm("Ви впевнені?")'>Видалити</a>
              <a href='./edit-forms/edit-employee.php?id=<?php echo $row['EmployeeID']; ?>' class='btn-edit'>Змінити</a>
            </td>
          <?php endif; ?>
        </tr>
      <?php endwhile; ?>
    <?php endif; ?>
  </table>

  <div class="query-buttons">
    <a href="?filter=count_pawns" class="btn-query-1">Кількість оформлених застав</a>
    <a href="?filter=count_sales" class="btn-query-2">Кількість продажів</a>
    <a href="?filter=above_avg_pawns" class="btn-query-3">Активніші за середнє</a>
    <?php if ($filter != ''): ?>
      <a href="?filter=<?php echo $filter; ?>&send_email=1" class="btn-query-send">📧 Надіслати на пошту</a>
      <a href="table-employees.php" class="btn-query">Скинути</a>
    <?php endif; ?>
  </div>

  <div class="footer">
    <p>Тетяна Матвійчук, ПТ-23-1</p>
    <p>2026 рік</p>
  </div>
</body>
</html>