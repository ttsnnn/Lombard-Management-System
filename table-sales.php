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

$sql = "SELECT * FROM sales";

if ($filter == 'expensive') {
  /* Запит 1. Найдорожчий продаж */
  $sql = "SELECT * FROM sales ORDER BY SalePrice DESC LIMIT 1";
} elseif ($filter == 'month_count') {
  /* Запит 2. Продажі за цей місяць */
  $res_month  = mysqli_query($link, "SELECT COUNT(SaleID) as TotalCount, SUM(SalePrice) as TotalSum 
                                      FROM sales 
                                      WHERE MONTH(SaleDate) = MONTH(CURRENT_DATE()) 
                                      AND YEAR(SaleDate) = YEAR(CURRENT_DATE())");
  $month_data = mysqli_fetch_assoc($res_month);
  $result     = false;
} elseif ($filter == 'above_avg_sales') {
  /* Запит 3. Продажі вище середньої ціни */
  $sql = "SELECT s.SaleID, s.SaleDate, s.SalePrice, s.BuyerInfo,
            e.FirstName, e.LastName
          FROM sales s
          JOIN employees e ON s.EmployeeID = e.EmployeeID
          WHERE s.SalePrice > (SELECT AVG(SalePrice) FROM sales)
          ORDER BY s.SalePrice DESC";
} elseif ($search != '') {
  /* Пошук */
  $sql = "SELECT * FROM sales WHERE 
          SaleDate LIKE '%$search%'
          OR SalePrice LIKE '%$search%'
          OR BuyerInfo LIKE '%$search%'";
}

if ($filter != 'month_count') {
  $result = mysqli_query($link, $sql);
}

if ($filter != '' && $filter != 'month_count' && isset($_GET['send_email'])) {
  $res2      = mysqli_query($link, $sql);
  $rows_data = [];
  while ($r = mysqli_fetch_assoc($res2)) $rows_data[] = $r;

  if ($filter == 'expensive') {
    $subject   = 'Найдорожчий продаж';
    $tableHTML = "<h2>$subject</h2><table border='1' cellpadding='8' cellspacing='0' style='border-collapse:collapse'>
      <tr><th>ID</th><th>ID застави</th><th>ID співробітника</th><th>Дата</th><th>Ціна</th><th>Покупець</th></tr>";
    foreach ($rows_data as $r)
      $tableHTML .= "<tr><td>{$r['SaleID']}</td><td>{$r['PawnID']}</td><td>{$r['EmployeeID']}</td><td>{$r['SaleDate']}</td><td>" . number_format($r['SalePrice'], 2, '.', ' ') . " грн.</td><td>" . htmlspecialchars($r['BuyerInfo']) . "</td></tr>";
  } elseif ($filter == 'above_avg_sales') {
    $subject   = 'Продажі вище середньої ціни';
    $tableHTML = "<h2>$subject</h2><table border='1' cellpadding='8' cellspacing='0' style='border-collapse:collapse'>
      <tr><th>ID</th><th>Співробітник</th><th>Дата</th><th>Ціна</th><th>Покупець</th></tr>";
    foreach ($rows_data as $r)
      $tableHTML .= "<tr><td>{$r['SaleID']}</td><td>" . htmlspecialchars($r['LastName'] . ' ' . $r['FirstName']) . "</td><td>{$r['SaleDate']}</td><td>" . number_format($r['SalePrice'], 2, '.', ' ') . " грн.</td><td>" . htmlspecialchars($r['BuyerInfo']) . "</td></tr>";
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

  $result = mysqli_query($link, $sql);
}

if ($filter == 'month_count' && isset($_GET['send_email'])) {
  $res_month  = mysqli_query($link, "SELECT COUNT(SaleID) as TotalCount, SUM(SalePrice) as TotalSum FROM sales WHERE MONTH(SaleDate) = MONTH(CURRENT_DATE()) AND YEAR(SaleDate) = YEAR(CURRENT_DATE())");
  $month_data = mysqli_fetch_assoc($res_month);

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
    $mail->Subject = 'Результати запиту: Продажі за цей місяць';
    $mail->Body    = "<h2>Статистика продажів за " . date('F Y') . "</h2>
      <p>Кількість продажів: <b>" . $month_data['TotalCount'] . " шт.</b></p>
      <p>Загальна сума: <b>" . number_format($month_data['TotalSum'] ?? 0, 2, '.', ' ') . " грн.</b></p>";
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
  <title>Sales</title>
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
    <a href="./table-payments.php">Таблиця виплат</a>
    <a href="./table-sales.php" style="color: rgb(184, 12, 12);">Таблиця продажів</a>
    <a href="./add-forms/add-comments.php" style="color: rgb(14, 122, 0);">Відгуки</a>
    <?php echo $_SESSION['role']; ?>
    <a href="logout.php" style="color: rgb(184, 12, 12);">Вийти</a>
  </div>

  <div class="btn-add-search">
    <?php if ($role == 'Менеджер ломбарду' || $role == 'Кредитний спеціаліст'): ?>
      <a href="./add-forms/add-sales-form.php"><button class="btn-add">Додати</button></a>
    <?php endif; ?>
    <form action="" method="GET" class="search-container">
      <input type="text" name="search" class="search-input" placeholder="Шукати..." value="<?php echo htmlspecialchars($search); ?>">
      <button type="submit" class="btn-search">Шукати</button>
      <?php if ($search != ''): ?><a href="./table-sales.php" class="btn-cancel">Скинути</a><?php endif; ?>
    </form>
  </div>

  <?php if ($mail_sent): ?>
    <div style="margin:10px 20px;padding:10px 20px;background:#d4edda;border-left:5px solid #28a745;border-radius:5px;">
      ✅ Результати успішно надіслано на пошту!
    </div>
  <?php endif; ?>

  <?php if ($filter == 'month_count'): ?>
    <div style="text-align:left;margin:20px;font-size:20px;background:#f0fdf4;padding:25px;border-left:5px solid #147a00;border-radius:5px;">
      <h3 style="margin-top:0;">Статистика за <?php echo date('F Y'); ?>:</h3>
      <p>Кількість продажів: <b><?php echo $month_data['TotalCount']; ?> шт.</b></p>
      <p>Загальна сума: <b><?php echo number_format($month_data['TotalSum'] ?? 0, 2, '.', ' '); ?> грн.</b></p>
    </div>
  <?php endif; ?>

  <?php if ($filter != 'month_count' && $result): ?>
    <table>
      <?php if ($filter == 'above_avg_sales'): ?>
        <tr>
          <th>ID продажу</th>
          <th>Співробітник</th>
          <th>Дата продажу</th>
          <th>Ціна</th>
          <th>Покупець</th>
          <?php if ($role == 'Менеджер ломбарду' || $role == 'Кредитний спеціаліст'): ?><th>Видалити/Змінити</th><?php endif; ?>
        </tr>
        <?php while ($row = mysqli_fetch_assoc($result)): ?>
          <tr>
            <td><?php echo $row['SaleID']; ?></td>
            <td><?php echo htmlspecialchars($row['LastName'] . ' ' . $row['FirstName']); ?></td>
            <td><?php echo $row['SaleDate']; ?></td>
            <td><b><?php echo number_format($row['SalePrice'], 2, '.', ' '); ?> грн.</b></td>
            <td><?php echo $row['BuyerInfo']; ?></td>
            <?php if ($role == 'Менеджер ломбарду' || $role == 'Кредитний спеціаліст'): ?>
              <td>
                <?php if ($role == 'Менеджер ломбарду'): ?>
                  <a href='./delete-forms/delete-sale.php?id=<?php echo $row['SaleID']; ?>' class='btn-delete' onclick='return confirm("Ви впевнені?")'>Видалити</a>
                <?php endif; ?>
                <a href='./edit-forms/edit-sale.php?id=<?php echo $row['SaleID']; ?>' class='btn-edit'>Змінити</a>
              </td>
            <?php endif; ?>
          </tr>
        <?php endwhile; ?>

      <?php else: ?>
        <tr>
          <th>ID продажу</th>
          <th>ID застави</th>
          <th>ID співробітника</th>
          <th>Дата продажу</th>
          <th>Ціна</th>
          <th>Покупець</th>
          <?php if ($role == 'Менеджер ломбарду' || $role == 'Кредитний спеціаліст'): ?><th>Видалити/Змінити</th><?php endif; ?>
        </tr>
        <?php while ($row = mysqli_fetch_assoc($result)): ?>
          <tr>
            <td><?php echo $row['SaleID']; ?></td>
            <td><?php echo $row['PawnID']; ?></td>
            <td><?php echo $row['EmployeeID']; ?></td>
            <td><?php echo $row['SaleDate']; ?></td>
            <td><b><?php echo number_format($row['SalePrice'], 2, '.', ' '); ?> грн.</b></td>
            <td><?php echo $row['BuyerInfo']; ?></td>
            <?php if ($role == 'Менеджер ломбарду' || $role == 'Кредитний спеціаліст'): ?>
              <td>
                <?php if ($role == 'Менеджер ломбарду'): ?>
                  <a href='./delete-forms/delete-sale.php?id=<?php echo $row['SaleID']; ?>' class='btn-delete' onclick='return confirm("Ви впевнені?")'>Видалити</a>
                <?php endif; ?>
                <a href='./edit-forms/edit-sale.php?id=<?php echo $row['SaleID']; ?>' class='btn-edit'>Змінити</a>
              </td>
            <?php endif; ?>
          </tr>
        <?php endwhile; ?>
      <?php endif; ?>
    </table>
  <?php endif; ?>

  <div class="query-buttons">
    <a href="?filter=expensive" class="btn-query-1">Найдорожчий продаж</a>
    <a href="?filter=month_count" class="btn-query-2">Продажі за цей місяць</a>
    <a href="?filter=above_avg_sales" class="btn-query-3">Продажі вище середньої</a>
    <?php if ($filter != ''): ?>
      <a href="?filter=<?php echo $filter; ?>&send_email=1" class="btn-query-send">📧 Надіслати на пошту</a>
      <a href="table-sales.php" class="btn-query">Скинути</a>
    <?php endif; ?>
  </div>

  <div class="footer">
    <p>Тетяна Матвійчук, ПТ-23-1</p>
    <p>2026 рік</p>
  </div>
</body>

</html>