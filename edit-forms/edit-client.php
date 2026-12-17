<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Менеджер ломбарду') {
  header("Location: ../main.php");
  exit();
}

include '../db-connection.php';

$id = $_GET['id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $firstname = $_POST['FirstName'];
  $lastname = $_POST['LastName'];
  $middlename = $_POST['MiddleName'];
  $pass_num = $_POST['PassportNumber'];
  $pass_ser = $_POST['PassportSeries'];
  $pass_date = $_POST['PassportDate'];

  $sql = "UPDATE clients SET FirstName='$firstname', LastName='$lastname', MiddleName='$middlename', PassportNumber='$pass_num', PassportSeries='$pass_ser', PassportDate='$pass_date' WHERE ClientID = $id";

  if (mysqli_query($link, $sql)) {
    header("Location: ../table-clients.php");
    exit();
  } else {
    $error_msg = "Помилка: " . mysqli_error($link);
  }
}

$result = mysqli_query($link, "SELECT * FROM clients WHERE ClientID = $id");
$row = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html>

<head>
  <title>Editing Client</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100..900;1,100..900&display=swap"
    rel="stylesheet">

  <link rel="stylesheet" href="../styles/tables-style.css">
  <link rel="stylesheet" href="../styles/header-footer.css">
  <link rel="stylesheet" href="../styles/forms.css">
</head>

<body class="form-body">
  <div class="header">
    <a href="./main.php">Головна</a>
    <a href="../table-clients.php">Повернутися назад ></a>
  </div>

  <div class="add-for-container">
    <h2>Редагувати клієнта</h2>
    <form action="" method="POST" class="styled-form">
      <label>Ім'я:</label><br>
      <input type="text" name="FirstName" value="<?php echo htmlspecialchars($row['FirstName'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Ім'я" required><br><br>

      <label>Прізвище:</label><br>
      <input type="text" name="LastName" value="<?php echo htmlspecialchars($row['LastName'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Прізвище"
        required><br><br>

      <label>По-батькові:</label><br>
      <input type="text" name="MiddleName" value="<?php echo htmlspecialchars($row['MiddleName'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="По-батькові"><br><br>

      <label>Номер паспорта:</label><br>
      <input type="text" name="PassportNumber" value="<?php echo htmlspecialchars($row['PassportNumber'], ENT_QUOTES, 'UTF-8'); ?>"
        placeholder="Номер паспорта" required><br><br>

      <label>Серія паспорта:</label><br>
      <input type="text" name="PassportSeries" value="<?php echo htmlspecialchars($row['PassportSeries'], ENT_QUOTES, 'UTF-8'); ?>"
        placeholder="Серія паспорта" required><br><br>

      <label>Дата видачі паспорта:</label><br>
      <input type="date" name="PassportDate" value="<?php echo htmlspecialchars($row['PassportDate'], ENT_QUOTES, 'UTF-8'); ?>"
        placeholder="Дата видачі паспорта" required><br><br>

      <div class="buttons">
        <button type="submit" class="btn-add" style="margin-left: 0;">Зберегти клієнта</button>
        <a href="../table-clients.php" class="btn-cancel">Скасувати</a>
      </div>
    </form>
  </div>
</body>

</html>