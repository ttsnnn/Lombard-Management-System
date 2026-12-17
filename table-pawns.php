<?php
session_start();

if (!isset($_SESSION['user_id'])) {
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

$sql = "SELECT * FROM pawns";

if ($filter == 'this_month') {
  /* Запит 1. Застави цього місяця */
  $sql = "SELECT * FROM pawns WHERE MONTH(DateOut) = MONTH(CURRENT_DATE()) AND YEAR(DateOut) = YEAR(CURRENT_DATE())";
} elseif ($filter == 'profit_2026') {
  /* Запит 2. Прибуток за 2026 */
  $res_sum   = mysqli_query($link, "SELECT SUM(LoanAmount) as TotalLoan FROM pawns WHERE YEAR(DateIn) = 2026");
  $row_sum   = mysqli_fetch_assoc($res_sum);
  $total_sum = $row_sum['TotalLoan'] ?? 0;
  $result    = false;
} elseif ($filter == 'high_commission') {
  /* Запит 3. Комісія вище середньої */
  $sql = "SELECT p.PawnID, p.ItemDescription, p.LoanAmount, p.Comission,
            c.FirstName, c.LastName
          FROM pawns p
          JOIN clients c ON p.ClientID = c.ClientID
          WHERE p.Comission > (SELECT AVG(Comission) FROM pawns)
          ORDER BY p.Comission DESC";
} elseif ($search != '') {
  /* Пошук */
  $sql = "SELECT * FROM pawns WHERE 
    ItemDescription LIKE '%$search%'
    OR DateIn LIKE '%$search%'
    OR DateOut LIKE '%$search%'
    OR LoanAmount LIKE '%$search%'
    OR Comission LIKE '%$search%'";
}

if ($filter != 'profit_2026') {
  $result = mysqli_query($link, $sql);
}

if ($filter != '' && $filter != 'profit_2026' && isset($_GET['send_email'])) {
  $res2      = mysqli_query($link, $sql);
  $rows_data = [];
  while ($r = mysqli_fetch_assoc($res2)) $rows_data[] = $r;

  if ($filter == 'this_month') {
    $subject   = 'Застави цього місяця, терміни яких спливають';
    $tableHTML = "<h2>$subject</h2><table border='1' cellpadding='8' cellspacing='0' style='border-collapse:collapse'>
      <tr><th>ID</th><th>Опис</th><th>Дата здачі</th><th>Строк викупу</th><th>Сума</th><th>Комісія</th></tr>";
    foreach ($rows_data as $r)
      $tableHTML .= "<tr><td>{$r['PawnID']}</td><td>" . htmlspecialchars($r['ItemDescription']) . "</td><td>{$r['DateIn']}</td><td>{$r['DateOut']}</td><td>" . number_format($r['LoanAmount'], 2, '.', ' ') . " грн.</td><td>" . number_format($r['Comission'], 2, '.', ' ') . "%</td></tr>";
  } elseif ($filter == 'high_commission') {
    $subject   = 'Застави з комісією вище середньої';
    $tableHTML = "<h2>$subject</h2><table border='1' cellpadding='8' cellspacing='0' style='border-collapse:collapse'>
      <tr><th>ID</th><th>Клієнт</th><th>Опис</th><th>Сума</th><th>Комісія</th></tr>";
    foreach ($rows_data as $r)
      $tableHTML .= "<tr><td>{$r['PawnID']}</td><td>" . htmlspecialchars($r['LastName']) . " " . htmlspecialchars($r['FirstName']) . "</td><td>" . htmlspecialchars($r['ItemDescription']) . "</td><td>" . number_format($r['LoanAmount'], 2, '.', ' ') . " грн.</td><td>" . number_format($r['Comission'], 2, '.', ' ') . "%</td></tr>";
  }
  $tableHTML .= "</table>";

  $mail = new PHPMailer(true);
  try {
    $mail->isSMTP();
    $mail->Host = 'sandbox.smtp.mailtrap.io';
    $mail->SMTPAuth = true;
    $mail->Username = 'dbc17d28717729';
    $mail->Password = '8b0a404a4b518e';
    $mail->SMTPSecure = false;
    $mail->Port = 2525;
    $mail->CharSet = 'UTF-8';
    $mail->setFrom('noreply@lombard.com', 'Ломбард');
    $mail->addAddress('tmatvejcuk9@icloud.com', 'Адміністратор');
    $mail->isHTML(true);
    $mail->Subject = 'Результати запиту: ' . $subject;
    $mail->Body    = $tableHTML;
    $mail->send();
    $mail_sent = true;
  } catch (Exception $e) {
    error_log($mail->ErrorInfo);
  }

  if ($filter != 'profit_2026') $result = mysqli_query($link, $sql);
}

if ($filter == 'profit_2026' && isset($_GET['send_email'])) {
  $res_sum   = mysqli_query($link, "SELECT SUM(LoanAmount) as TotalLoan FROM pawns WHERE YEAR(DateIn) = 2026");
  $row_sum   = mysqli_fetch_assoc($res_sum);
  $total_sum = $row_sum['TotalLoan'] ?? 0;

  $mail = new PHPMailer(true);
  try {
    $mail->isSMTP();
    $mail->Host = 'sandbox.smtp.mailtrap.io';
    $mail->SMTPAuth = true;
    $mail->Username = 'dbc17d28717729';
    $mail->Password = '8b0a404a4b518e';
    $mail->SMTPSecure = false;
    $mail->Port = 2525;
    $mail->CharSet = 'UTF-8';
    $mail->setFrom('noreply@lombard.com', 'Ломбард');
    $mail->addAddress('tmatvejcuk9@icloud.com', 'Адміністратор');
    $mail->isHTML(true);
    $mail->Subject = 'Результати запиту: Прибуток за 2026';
    $mail->Body    = "<h2>Прибуток за 2026 рік</h2><p>Сумарна кількість виданих грошей за 2026 рік: <b>" . number_format($total_sum, 2, '.', ' ') . " грн.</b></p>";
    $mail->send();
    $mail_sent = true;
  } catch (Exception $e) {
    error_log($mail->ErrorInfo);
  }
}
?>
<!DOCTYPE html>
<html>

<head>
  <title>Pawns</title>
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
    <a href="./table-pawns.php" style="color: rgb(184, 12, 12);">Таблиця застав</a>
    <a href="./table-payments.php">Таблиця виплат</a>
    <a href="./table-sales.php">Таблиця продажів</a>
    <a href="./add-forms/add-comments.php" style="color: rgb(14, 122, 0);">Відгуки</a>
    <?php echo $_SESSION['role']; ?>
    <a href="logout.php" style="color: rgb(184, 12, 12);">Вийти</a>
  </div>

  <div class="btn-add-search">
    <?php if ($role == 'Менеджер ломбарду' || $role == 'Оцінювач золота' || $role == 'Кредитний спеціаліст' || $role == 'Касир'): ?>
      <a href="./add-forms/add-pawns-form.php"><button class="btn-add">Додати</button></a>
    <?php endif; ?>
    <form action="" method="GET" class="search-container">
      <input type="text" name="search" class="search-input" placeholder="Шукати..." value="<?php echo htmlspecialchars($search); ?>">
      <button type="submit" class="btn-search">Шукати</button>
      <?php if ($search != ''): ?><a href="./table-pawns.php" class="btn-cancel">Скинути</a><?php endif; ?>
    </form>
  </div>

  <?php if ($mail_sent): ?>
    <div style="margin:10px 20px;padding:10px 20px;background:#d4edda;border-left:5px solid #28a745;border-radius:5px;">
      ✅ Результати успішно надіслано на пошту!
    </div>
  <?php endif; ?>

  <?php if ($result): ?>
    <table>
      <?php if ($filter == 'high_commission'): ?>
        <tr>
          <th>ID застави</th>
          <th>Опис</th>
          <th>Кількість грошей</th>
          <th>Комісія</th>
          <th>Клієнт</th>
          <?php if ($role == 'Менеджер ломбарду' || $role == 'Касир' || $role == 'Оцінювач золота'): ?>
            <th>Видалити/Змінити</th>
          <?php endif; ?>
        </tr>
        <?php while ($row = mysqli_fetch_assoc($result)): ?>
          <tr>
            <td><?php echo $row['PawnID']; ?></td>
            <td><?php echo $row['ItemDescription']; ?></td>
            <td><?php echo $row['LoanAmount']; ?></td>
            <td><?php echo $row['Comission']; ?></td>
            <td><?php echo htmlspecialchars($row['LastName'] . ' ' . $row['FirstName']); ?></td>
            <?php if ($role == 'Менеджер ломбарду' || $role == 'Касир' || $role == 'Оцінювач золота'): ?>
              <td>
                <?php if ($role == 'Менеджер ломбарду' || $role == 'Касир'): ?>
                  <a href='./delete-forms/delete-pawn.php?id=<?php echo $row['PawnID']; ?>' class='btn-delete' onclick='return confirm("Ви впевнені?")'>Видалити</a>
                <?php endif; ?>
                <a href='./edit-forms/edit-pawn.php?id=<?php echo $row['PawnID']; ?>' class='btn-edit'>Змінити</a>
              </td>
            <?php endif; ?>
          </tr>
        <?php endwhile; ?>

      <?php else: ?>
        <tr>
          <th>ID застави</th>
          <th>ID клієнта</th>
          <th>ID категорії</th>
          <th>ID співробітника</th>
          <th>Опис</th>
          <th>Дата здачі</th>
          <th>Строки викупу</th>
          <th>Кількість грошей</th>
          <th>Комісія</th>
          <?php if ($role == 'Менеджер ломбарду' || $role == 'Касир' || $role == 'Оцінювач золота'): ?>
            <th>Видалити/Змінити</th>
          <?php endif; ?>
        </tr>
        <?php while ($row = mysqli_fetch_assoc($result)): ?>
          <tr>
            <td><?php echo $row['PawnID']; ?></td>
            <td><?php echo $row['ClientID']; ?></td>
            <td><?php echo $row['CategoryID']; ?></td>
            <td><?php echo $row['EmployeeID']; ?></td>
            <td><?php echo $row['ItemDescription']; ?></td>
            <td><?php echo $row['DateIn']; ?></td>
            <td><?php echo $row['DateOut']; ?></td>
            <td><?php echo $row['LoanAmount']; ?></td>
            <td><?php echo $row['Comission']; ?></td>
            <?php if ($role == 'Менеджер ломбарду' || $role == 'Касир' || $role == 'Оцінювач золота'): ?>
              <td>
                <?php if ($role == 'Менеджер ломбарду' || $role == 'Касир'): ?>
                  <a href='./delete-forms/delete-pawn.php?id=<?php echo $row['PawnID']; ?>' class='btn-delete' onclick='return confirm("Ви впевнені?")'>Видалити</a>
                <?php endif; ?>
                <a href='./edit-forms/edit-pawn.php?id=<?php echo $row['PawnID']; ?>' class='btn-edit'>Змінити</a>
              </td>
            <?php endif; ?>
          </tr>
        <?php endwhile; ?>
      <?php endif; ?>
    </table>
  <?php endif; ?>

  <div class="query-buttons">
    <a class="btn-query-1" href="?filter=this_month">Застави цього місяця</a>
    <a class="btn-query-2" href="?filter=profit_2026">Прибуток за 2026</a>
    <a class="btn-query-3" href="?filter=high_commission">Комісія вище середньої</a>
    <?php if ($filter != ''): ?>
      <a href="?filter=<?php echo $filter; ?>&send_email=1" class="btn-query-send">📧 Надіслати на пошту</a>
      <a href="table-pawns.php" class="btn-query">Скинути фільтри</a>
    <?php endif; ?>
  </div>

  <?php if ($filter == 'profit_2026'): ?>
    <div style="text-align:left;margin:10px 20px;font-size:20px;">
      Сумарна кількість виданих грошей за 2026 рік: <b><?php echo number_format($total_sum, 2, '.', ' '); ?> грн.</b>
    </div>
  <?php endif; ?>

  <div class="footer">
    <p>Тетяна Матвійчук, ПТ-23-1</p>
    <p>2026 рік</p>
  </div>
</body>

</html>