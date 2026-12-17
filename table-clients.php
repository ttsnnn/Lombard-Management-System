<?php
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'Менеджер ломбарду' && $_SESSION['role'] != 'Касир')) {
  header("Location: ./main.php");
  exit();
}

include 'db-connection.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

$role      = $_SESSION['role'];
$search    = isset($_GET['search']) ? mysqli_escape_string($link, $_GET['search']) : '';
$filter    = isset($_GET['filter']) ? $_GET['filter'] : '';
$mail_sent = false;

$sql = "SELECT * FROM clients";

if ($filter == 'count_pawns') {
  /* Запит 1. Кількість застав клієнтів */
  $sql = "SELECT c.LastName, c.FirstName, COUNT(p.PawnID) as TotalPawns 
          FROM clients c 
          LEFT JOIN pawns p ON c.ClientID = p.ClientID 
          GROUP BY c.ClientID";
} elseif ($filter == 'debt_status') {
  /* Запит 2. Стан заборгованості */
  $sql = "SELECT c.LastName, c.FirstName, 
          (SUM(p.LoanAmount + p.Comission) - IFNULL(SUM(pay.Amount), 0)) as RemainingDebt
          FROM clients c
          JOIN pawns p ON c.ClientID = p.ClientID
          LEFT JOIN payments pay ON p.PawnID = pay.PawnID
          GROUP BY c.ClientID";
} elseif ($filter == 'not_paid') {
  /* Запит 3. Клієнти з непогашеним боргом */
  $sql = "SELECT c.LastName, c.FirstName,
          SUM(p.LoanAmount + p.Comission) as TotalDebt,
          IFNULL(SUM(pay.Amount), 0) as TotalPaid,
          (SUM(p.LoanAmount + p.Comission) - IFNULL(SUM(pay.Amount), 0)) as Remaining
          FROM clients c
          JOIN pawns p ON c.ClientID = p.ClientID
          LEFT JOIN payments pay ON p.PawnID = pay.PawnID
          GROUP BY c.ClientID
          HAVING Remaining > 0
          ORDER BY Remaining DESC";
} elseif ($search != '') {
  /* Пошук */
  $sql = "SELECT * FROM clients WHERE 
    FirstName LIKE '%$search%' OR LastName LIKE '%$search%'
    OR MiddleName LIKE '%$search%' OR PassportNumber LIKE '%$search%'
    OR PassportSeries LIKE '%$search%' OR PassportDate LIKE '%$search%'";
}

$result = mysqli_query($link, $sql);

if ($filter != '' && isset($_GET['send_email'])) {
  $res2      = mysqli_query($link, $sql);
  $rows_data = [];
  while ($r = mysqli_fetch_assoc($res2)) $rows_data[] = $r;

  if ($filter == 'count_pawns') {
    $subject   = 'Кількість застав клієнтів';
    $tableHTML = "<h2>$subject</h2><table border='1' cellpadding='8' cellspacing='0' style='border-collapse:collapse'><tr><th>Прізвище</th><th>Ім'я</th><th>Кількість застав</th></tr>";
    foreach ($rows_data as $r)
      $tableHTML .= "<tr><td>" . htmlspecialchars($r['LastName']) . "</td><td>" . htmlspecialchars($r['FirstName']) . "</td><td>" . $r['TotalPawns'] . "</td></tr>";
  } elseif ($filter == 'debt_status') {
    $subject   = 'Стан заборгованості клієнтів';
    $tableHTML = "<h2>$subject</h2><table border='1' cellpadding='8' cellspacing='0' style='border-collapse:collapse'><tr><th>Прізвище</th><th>Ім'я</th><th>Залишок боргу</th></tr>";
    foreach ($rows_data as $r) {
      $color     = $r['RemainingDebt'] > 0 ? 'red' : 'green';
      $tableHTML .= "<tr><td>" . htmlspecialchars($r['LastName']) . "</td><td>" . htmlspecialchars($r['FirstName']) . "</td><td style='color:$color'>" . number_format($r['RemainingDebt'], 2, '.', ' ') . " грн.</td></tr>";
    }
  } elseif ($filter == 'not_paid') {
    $subject   = 'Клієнти з непогашеною заборгованістю';
    $tableHTML = "<h2>$subject</h2><table border='1' cellpadding='8' cellspacing='0' style='border-collapse:collapse'><tr><th>Прізвище</th><th>Ім'я</th><th>Загальний борг</th><th>Сплачено</th><th>Залишок</th></tr>";
    foreach ($rows_data as $r)
      $tableHTML .= "<tr><td>" . htmlspecialchars($r['LastName']) . "</td><td>" . htmlspecialchars($r['FirstName']) . "</td><td>" . number_format($r['TotalDebt'], 2, '.', ' ') . " грн.</td><td>" . number_format($r['TotalPaid'], 2, '.', ' ') . " грн.</td><td style='color:red'>" . number_format($r['Remaining'], 2, '.', ' ') . " грн.</td></tr>";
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
  <title>Clients</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="./styles/tables-style.css">
  <link rel="stylesheet" href="./styles/header-footer.css">
</head>
<body>
  <div class="header">
    <a href="./main.php">Головна</a>
    <a href="./table-clients.php" style="color: rgb(184, 12, 12);">Таблиця клієнтів</a>
    <a href="./table-employees.php">Таблиця співробітників</a>
    <a href="./table-categories.php">Таблиця категорій</a>
    <a href="./table-pawns.php">Таблиця застав</a>
    <a href="./table-payments.php">Таблиця виплат</a>
    <a href="./table-sales.php">Таблиця продажів</a>
    <a href="./add-forms/add-comments.php" style="color: rgb(14, 122, 0);">Відгуки</a>
    <?php echo $_SESSION['role']; ?>
    <a href="logout.php" style="color: rgb(184, 12, 12);">Вийти</a>
  </div>

  <div class="btn-add-search">
    <?php if ($role == 'Менеджер ломбарду'): ?>
      <a href="./add-forms/add-clients-form.php"><button class="btn-add">Додати</button></a>
    <?php endif; ?>
    <form action="" method="GET" class="search-container">
      <input type="text" name="search" class="search-input" placeholder="Шукати..." value="<?php echo htmlspecialchars($search); ?>">
      <button type="submit" class="btn-search">Шукати</button>
      <?php if ($search != ''): ?><a href="./table-clients.php" class="btn-cancel">Скинути</a><?php endif; ?>
    </form>
  </div>

  <?php if ($mail_sent): ?>
    <div style="margin:10px 20px;padding:10px 20px;background:#d4edda;border-left:5px solid #28a745;border-radius:5px;">
      ✅ Результати успішно надіслано на пошту!
    </div>
  <?php endif; ?>

  <table>
    <?php if ($filter == 'count_pawns'): ?>
      <tr><th>Прізвище</th><th>Ім'я</th><th>Кількість застав (шт)</th></tr>
      <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr><td><?php echo $row['LastName']; ?></td><td><?php echo $row['FirstName']; ?></td><td><b><?php echo $row['TotalPawns']; ?></b></td></tr>
      <?php endwhile; ?>

    <?php elseif ($filter == 'debt_status'): ?>
      <tr><th>Прізвище</th><th>Ім'я</th><th>Залишок до сплати (борг)</th></tr>
      <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr>
          <td><?php echo $row['LastName']; ?></td>
          <td><?php echo $row['FirstName']; ?></td>
          <td style="color: <?php echo $row['RemainingDebt'] > 0 ? 'red' : 'green'; ?>;"><b><?php echo number_format($row['RemainingDebt'], 2, '.', ' '); ?> грн.</b></td>
        </tr>
      <?php endwhile; ?>

    <?php elseif ($filter == 'not_paid'): ?>
      <tr><th>Прізвище</th><th>Ім'я</th><th>Загальний борг</th><th>Сплачено</th><th>Залишок</th></tr>
      <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr>
          <td><?php echo $row['LastName']; ?></td>
          <td><?php echo $row['FirstName']; ?></td>
          <td><?php echo number_format($row['TotalDebt'], 2, '.', ' '); ?> грн.</td>
          <td><?php echo number_format($row['TotalPaid'], 2, '.', ' '); ?> грн.</td>
          <td style="color:red"><b><?php echo number_format($row['Remaining'], 2, '.', ' '); ?> грн.</b></td>
        </tr>
      <?php endwhile; ?>

    <?php else: ?>
      <tr>
        <th>ID клієнта</th><th>Ім'я</th><th>Прізвище</th><th>По-батькові</th>
        <th>Номер паспорта</th><th>Серія паспорта</th><th>Дата отримання паспорта</th>
        <?php if ($role == 'Менеджер ломбарду'): ?><th>Видалити/Змінити</th><?php endif; ?>
      </tr>
      <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr>
          <td><?php echo $row['ClientID']; ?></td>
          <td><?php echo $row['FirstName']; ?></td>
          <td><?php echo $row['LastName']; ?></td>
          <td><?php echo $row['MiddleName']; ?></td>
          <td><?php echo $row['PassportNumber']; ?></td>
          <td><?php echo $row['PassportSeries']; ?></td>
          <td><?php echo $row['PassportDate']; ?></td>
          <?php if ($role == 'Менеджер ломбарду'): ?>
            <td>
              <a href='./delete-forms/delete-client.php?id=<?php echo $row['ClientID']; ?>' class='btn-delete' onclick='return confirm("Ви впевнені?")'>Видалити</a>
              <a href='./edit-forms/edit-client.php?id=<?php echo $row['ClientID']; ?>' class='btn-edit'>Змінити</a>
            </td>
          <?php endif; ?>
        </tr>
      <?php endwhile; ?>
    <?php endif; ?>
  </table>

  <div class="query-buttons">
    <a href="?filter=count_pawns" class="btn-query-1">Кількість застав клієнтів</a>
    <a href="?filter=debt_status" class="btn-query-2">Стан заборгованості</a>
    <a href="?filter=not_paid" class="btn-query-3">Клієнти з боргом</a>
    <?php if ($filter != ''): ?>
      <a href="?filter=<?php echo $filter; ?>&send_email=1" class="btn-query-send">📧 Надіслати на пошту</a>
      <a href="table-clients.php" class="btn-query">Скинути</a>
    <?php endif; ?>
  </div>

  <div class="footer">
    <p>Тетяна Матвійчук, ПТ-23-1</p>
    <p>2026 рік</p>
  </div>
</body>
</html>