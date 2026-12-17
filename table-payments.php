<?php
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'Менеджер ломбарду' && $_SESSION['role'] != 'Кредитний спеціаліст') && $_SESSION['role'] != 'Оцінювач золота') {
  header("Location: ./main.php");
  exit();
}

$role = $_SESSION['role'];
include 'db-connection.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

$search    = isset($_GET['search']) ? mysqli_escape_string($link, $_GET['search']) : '';
$filter    = isset($_GET['filter']) ? $_GET['filter'] : '';
$mail_sent = false;

$sql = "SELECT * FROM payments";

if ($filter == 'remaining_balance') {
  /* Запит 1. Розрахунок залишку */
  $sql = "SELECT py.*, (p.LoanAmount + p.Comission - py.Amount) as LeftToPay 
          FROM payments py 
          JOIN pawns p ON py.PawnID = p.PawnID";
} elseif ($filter == 'total_2026') {
  /* Запит 2. Сума виплат за 2026 */
  $res_sum   = mysqli_query($link, "SELECT SUM(Amount) as TotalPayments FROM payments WHERE YEAR(PaymentDate) = 2026");
  $row_sum   = mysqli_fetch_assoc($res_sum);
  $total_sum = $row_sum['TotalPayments'] ?? 0;
  $result    = false;
} elseif ($filter == 'top_payments') {
  /* Запит 3. Виплати вище середньої суми */
  $sql = "SELECT py.PaymentID, py.PawnID, py.PaymentDate, py.Amount, py.PaymentType,
            c.FirstName, c.LastName
          FROM payments py
          JOIN pawns p ON py.PawnID = p.PawnID
          JOIN clients c ON p.ClientID = c.ClientID
          WHERE py.Amount > (SELECT AVG(Amount) FROM payments)
          ORDER BY py.Amount DESC";
} elseif ($search != '') {
  $sql = "SELECT * FROM payments WHERE 
          PaymentDate LIKE '%$search%'
          OR Amount LIKE '%$search%'
          OR PaymentType LIKE '%$search%'";
}

if ($filter != 'total_2026') {
  $result = mysqli_query($link, $sql);
}

if ($filter != '' && $filter != 'total_2026' && isset($_GET['send_email'])) {
  $res2      = mysqli_query($link, $sql);
  $rows_data = [];
  while ($r = mysqli_fetch_assoc($res2)) $rows_data[] = $r;

  if ($filter == 'remaining_balance') {
    $subject   = 'Розрахунок залишку по виплатах';
    $tableHTML = "<h2>$subject</h2><table border='1' cellpadding='8' cellspacing='0' style='border-collapse:collapse'>
      <tr><th>ID виплати</th><th>ID застави</th><th>Дата</th><th>Сума</th><th>Залишок</th><th>Тип оплати</th></tr>";
    foreach ($rows_data as $r)
      $tableHTML .= "<tr><td>{$r['PaymentID']}</td><td>{$r['PawnID']}</td><td>{$r['PaymentDate']}</td><td>" . number_format($r['Amount'], 2, '.', ' ') . " грн.</td><td>" . number_format($r['LeftToPay'], 2, '.', ' ') . " грн.</td><td>{$r['PaymentType']}</td></tr>";
  } elseif ($filter == 'top_payments') {
    $subject   = 'Виплати вище середньої суми';
    $tableHTML = "<h2>$subject</h2><table border='1' cellpadding='8' cellspacing='0' style='border-collapse:collapse'>
      <tr><th>ID</th><th>Клієнт</th><th>Дата</th><th>Сума</th><th>Тип оплати</th></tr>";
    foreach ($rows_data as $r)
      $tableHTML .= "<tr><td>{$r['PaymentID']}</td><td>" . htmlspecialchars($r['LastName'] . ' ' . $r['FirstName']) . "</td><td>{$r['PaymentDate']}</td><td>" . number_format($r['Amount'], 2, '.', ' ') . " грн.</td><td>{$r['PaymentType']}</td></tr>";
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

if ($filter == 'total_2026' && isset($_GET['send_email'])) {
  $res_sum   = mysqli_query($link, "SELECT SUM(Amount) as TotalPayments FROM payments WHERE YEAR(PaymentDate) = 2026");
  $row_sum   = mysqli_fetch_assoc($res_sum);
  $total_sum = $row_sum['TotalPayments'] ?? 0;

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
    $mail->Subject = 'Результати запиту: Сума виплат за 2026';
    $mail->Body    = "<h2>Сума виплат за 2026 рік</h2><p>Загальна сума отриманих виплат за 2026 рік: <b>" . number_format($total_sum, 2, '.', ' ') . " грн.</b></p>";
    $mail->send();
    $mail_sent = true;
  } catch (Exception $e) { error_log($mail->ErrorInfo); }
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Payments</title>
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
    <a href="./table-categories.php">Таблиця категорій</a>
    <a href="./table-pawns.php">Таблиця застав</a>
    <a href="./table-payments.php" style="color: rgb(184, 12, 12);">Таблиця виплат</a>
    <a href="./table-sales.php">Таблиця продажів</a>
    <a href="./add-forms/add-comments.php" style="color: rgb(14, 122, 0);">Відгуки</a>
    <?php echo $_SESSION['role']; ?>
    <a href="logout.php" style="color: rgb(184, 12, 12);">Вийти</a>
  </div>

  <div class="btn-add-search">
    <?php if ($role == 'Менеджер ломбарду' || $role == 'Кредитний спеціаліст'): ?>
      <a href="./add-forms/add-payments-form.php"><button class="btn-add">Додати</button></a>
    <?php endif; ?>
    <form action="" method="GET" class="search-container">
      <input type="text" name="search" class="search-input" placeholder="Шукати..." value="<?php echo htmlspecialchars($search); ?>">
      <button type="submit" class="btn-search">Шукати</button>
      <?php if ($search != ''): ?><a href="./table-payments.php" class="btn-cancel">Скинути</a><?php endif; ?>
    </form>
  </div>

  <?php if ($mail_sent): ?>
    <div style="margin:10px 20px;padding:10px 20px;background:#d4edda;border-left:5px solid #28a745;border-radius:5px;">
      ✅ Результати успішно надіслано на пошту!
    </div>
  <?php endif; ?>

  <?php if ($filter != 'total_2026' && $result): ?>
    <table>
      <tr>
        <th>ID виплати</th>
        <th>ID застави</th>
        <th>Дата виплати</th>
        <th>Сума виплати</th>
        <?php if ($filter == 'remaining_balance'): ?><th>Залишок по заставі</th><?php endif; ?>
        <?php if ($filter == 'top_payments'): ?><th>Клієнт</th><?php endif; ?>
        <th>Тип оплати</th>
        <?php if ($role == 'Менеджер ломбарду' || $role == 'Кредитний спеціаліст'): ?><th>Видалити/Змінити</th><?php endif; ?>
      </tr>
      <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr>
          <td><?php echo $row['PaymentID']; ?></td>
          <td><?php echo $row['PawnID']; ?></td>
          <td><?php echo $row['PaymentDate']; ?></td>
          <td><?php echo $row['Amount']; ?></td>
          <?php if ($filter == 'remaining_balance'): ?>
            <td><b><?php echo number_format($row['LeftToPay'], 2, '.', ' '); ?> грн.</b></td>
          <?php endif; ?>
          <?php if ($filter == 'top_payments'): ?>
            <td><?php echo htmlspecialchars($row['LastName'] . ' ' . $row['FirstName']); ?></td>
          <?php endif; ?>
          <td><?php echo $row['PaymentType']; ?></td>
          <?php if ($role == 'Менеджер ломбарду' || $role == 'Кредитний спеціаліст'): ?>
            <td>
              <?php if ($role == 'Менеджер ломбарду'): ?>
                <a href='./delete-forms/delete-payment.php?id=<?php echo $row['PaymentID']; ?>' class='btn-delete' onclick='return confirm("Ви впевнені?")'>Видалити</a>
              <?php endif; ?>
              <a href='./edit-forms/edit-payment.php?id=<?php echo $row['PaymentID']; ?>' class='btn-edit'>Змінити</a>
            </td>
          <?php endif; ?>
        </tr>
      <?php endwhile; ?>
    </table>
  <?php endif; ?>

  <?php if ($filter == 'total_2026'): ?>
    <div style="text-align:left;margin:20px;font-size:20px;background:#f9f9f9;padding:20px;border-left:5px solid #627069;">
      Загальна сума отриманих виплат за 2026 рік: <b><?php echo number_format($total_sum, 2, '.', ' '); ?> грн.</b>
    </div>
  <?php endif; ?>

  <div class="query-buttons">
    <a href="?filter=remaining_balance" class="btn-query-1">Розрахунок залишку</a>
    <a href="?filter=total_2026" class="btn-query-2">Сума виплат за 2026</a>
    <a href="?filter=top_payments" class="btn-query-3">Виплати вище середньої</a>
    <?php if ($filter != ''): ?>
      <a href="?filter=<?php echo $filter; ?>&send_email=1" class="btn-query-send">📧 Надіслати на пошту</a>
      <a href="table-payments.php" class="btn-query">Скинути</a>
    <?php endif; ?>
  </div>

  <div class="footer">
    <p>Тетяна Матвійчук, ПТ-23-1</p>
    <p>2026 рік</p>
  </div>
</body>
</html>