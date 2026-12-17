<?php
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'Менеджер ломбарду')) {
  header("Location: ./main.php");
  exit();
}
include '../db-connection.php';

/* Підключення PHPMailer */
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../PHPMailer/src/Exception.php';
require '../PHPMailer/src/PHPMailer.php';
require '../PHPMailer/src/SMTP.php';
require '../tcpdf/tcpdf.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $firstname = mysqli_real_escape_string($link, $_POST['FirstName']);
  $lastname  = mysqli_real_escape_string($link, $_POST['LastName']);
  $email     = mysqli_real_escape_string($link, $_POST['Email']);
  $tel       = mysqli_real_escape_string($link, $_POST['Telephone']);
  $comm      = mysqli_real_escape_string($link, $_POST['Comment']);

  if (!preg_match('/^\+38\d{10}$/', $tel)) {
    $error_msg = "Помилка: Номер телефону має бути у форматі +380XXXXXXXXX";
  } else {
    $sql = "INSERT INTO comments (FirstName, LastName, Email, Telephone, Comment) VALUES ('$firstname', '$lastname', '$email', '$tel', '$comm')";
    if (mysqli_query($link, $sql)) {

      $timestamp = time();

      // ── 1. Генерація PDF ──────────────────────────────────────────
      $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
      $pdf->SetCreator('Lombard');
      $pdf->SetAuthor('Lombard');
      $pdf->SetTitle('Відгук');
      $pdf->setPrintHeader(false);
      $pdf->setPrintFooter(false);
      $pdf->SetMargins(15, 15, 15);
      $pdf->AddPage();

      $pdf->SetFont('dejavusans', 'B', 16);
      $pdf->Cell(0, 12, 'Новий відгук — Ломбард', 0, 1, 'C');
      $pdf->Ln(4);

      $pdf->SetFont('dejavusans', 'B', 12);
      $pdf->Cell(55, 10, 'Поле', 1);
      $pdf->Cell(0, 10, 'Значення', 1);
      $pdf->Ln();

      $pdf->SetFont('dejavusans', '', 12);
      $rows = [
        ["Ім'я",     $firstname],
        ['Прізвище', $lastname],
        ['Email',    $email],
        ['Телефон',  $tel],
        ['Коментар', $comm],
        ['Дата',     date('d.m.Y H:i')],
      ];
      foreach ($rows as $row) {
        $pdf->Cell(55, 10, $row[0], 1);
        $pdf->Cell(0, 10, $row[1], 1);
        $pdf->Ln();
      }

      $pdfPath = sys_get_temp_dir() . '/comment_' . $timestamp . '.pdf';
      $pdf->Output($pdfPath, 'F');

      // ── 2. Генерація CSV ──────────────────────────────────────────
      $csvPath = sys_get_temp_dir() . '/comment_' . $timestamp . '.csv';
      $csvFile = fopen($csvPath, 'w');
      fprintf($csvFile, chr(0xEF) . chr(0xBB) . chr(0xBF)); 
      fputcsv($csvFile, ['Поле', 'Значення'], ';');
      fputcsv($csvFile, ["Ім'я", $firstname], ';');
      fputcsv($csvFile, ['Прізвище', $lastname], ';');
      fputcsv($csvFile, ['Email', $email], ';');
      fputcsv($csvFile, ['Телефон', $tel], ';');
      fputcsv($csvFile, ['Коментар', $comm], ';');
      fputcsv($csvFile, ['Дата', date('d.m.Y H:i')], ';');
      fclose($csvFile);

      // ── 3. Відправка листа з двома вкладеннями ────────────────────
      $mail = new PHPMailer(true);
      try {
        $mail->isSMTP();
        $mail->Host       = 'sandbox.smtp.mailtrap.io';
        $mail->SMTPAuth   = true;
        $mail->SMTPSecure = false;
        $mail->Port       = 2525;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom('noreply@lombard.com', 'Ломбард');
        $mail->addAddress('test@icloud.com', 'Адміністратор');

        $mail->isHTML(true);
        $mail->Subject = 'Новий відгук від ' . $firstname . ' ' . $lastname;
        $mail->Body = "
          <h2>Новий відгук з сайту ломбарду</h2>
          <table border='1' cellpadding='8' cellspacing='0' style='border-collapse:collapse;'>
            <tr><td><b>Ім'я</b></td><td>" . htmlspecialchars($firstname) . "</td></tr>
            <tr><td><b>Прізвище</b></td><td>" . htmlspecialchars($lastname) . "</td></tr>
            <tr><td><b>Email</b></td><td>" . htmlspecialchars($email) . "</td></tr>
            <tr><td><b>Телефон</b></td><td>" . htmlspecialchars($tel) . "</td></tr>
            <tr><td><b>Коментар</b></td><td>" . htmlspecialchars($comm) . "</td></tr>
            <tr><td><b>Дата</b></td><td>" . date('d.m.Y H:i') . "</td></tr>
          </table>
          <p>До листа додано два вкладення: <b>PDF</b> та <b>CSV</b> з даними відгуку.</p>
        ";
        $mail->AltBody = "Новий відгук від $firstname $lastname\nEmail: $email\nТелефон: $tel\nКоментар: $comm";

        $mail->addAttachment($pdfPath, 'vidguk.pdf');  // вкладення 1 — PDF
        $mail->addAttachment($csvPath, 'vidguk.csv');  // вкладення 2 — CSV

        $mail->send();
      } catch (Exception $e) {
        error_log("PHPMailer Error: " . $mail->ErrorInfo);
      }

      if (file_exists($pdfPath)) unlink($pdfPath);
      if (file_exists($csvPath)) unlink($csvPath);

      header("Location: add-comments.php");
      exit();
    } else {
      $error_msg = "Помилка: " . mysqli_error($link);
    }
  }
}
?>

<!DOCTYPE html>
<html>

<head>
  <title>Adding New Comment</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100..900;1,100..900&display=swap"
    rel="stylesheet">

  <link rel="stylesheet" href="../styles/tables-style.css">
  <link rel="stylesheet" href="../styles/header-footer.css">
  <link rel="stylesheet" href="../styles/forms.css">
</head>

<body class="form-body" style="display: flex; flex-direction: column; align-items: center;">
  <div class="header">
    <a href="../main.php">Головна</a>
    <a href="../table-clients.php">Таблиця клієнтів</a>
    <a href="../table-employees.php">Таблиця співробітників</a>
    <a href="../table-categories.php">Таблиця категорій</a>
    <a href="../table-pawns.php">Таблиця застав</a>
    <a href="../table-payments.php">Таблиця виплат</a>
    <a href="../table-sales.php">Таблиця продажів</a>
    <a href="./add-comments.php" style="color: rgb(184, 12, 12);">Відгуки</a>
    <?php echo $_SESSION['role']; ?>
    <a href="../logout.php" style="color: rgb(184, 12, 12);">Вийти</a>
  </div>

  <div class="add-for-container" style="display: block; width: 500px; margin: 0 auto;">
    <h2>Залишити відгук</h2>

    <?php if (isset($error_msg)) echo "<p style='color: red;'>$error_msg</p>"; ?>

    <form action="" method="POST" class="styled-form">
      <label>Ім'я:</label><br>
      <input type="text" name="FirstName" placeholder="Ім'я" required><br><br>

      <label>Прізвище:</label><br>
      <input type="text" name="LastName" placeholder="Прізвище" required><br><br>

      <label>Пошта:</label><br>
      <input type="email" name="Email" placeholder="Пошта"><br><br>

      <label>Номер телефону:</label><br>
      <input type="tel" name="Telephone" id="phone" placeholder="Номер телефону" pattern="^\+38\d{10}$"
        title="Формат: +38 та 10 цифр після цього" minlength="10"><br><br>

      <label>Коментар:</label><br>
      <textarea name="Comment" placeholder="Ваш відгук..." minlength="6" required rows="5"></textarea>

      <div class="buttons">
        <button type="submit" class="btn-add">Надіслати відгук</button>
        <a href="./add-comments.php" class="btn-cancel">Скасувати</a>
      </div>
    </form>
  </div>
</body>

</html>