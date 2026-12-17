<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Менеджер ломбарду') {
  header("Location: ../main.php");
  exit();
}

include '../db-connection.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $firstname = $_POST['FirstName'];
  $lastname = $_POST['LastName'];
  $middlename = $_POST['MiddleName'];
  $pass_num = $_POST['PassportNumber'];
  $pass_ser = $_POST['PassportSeries'];
  $pass_date = $_POST['PassportDate'];

  $sql = "INSERT INTO clients (FirstName, LastName, MiddleName, PassportNumber, PassportSeries, PassportDate) VALUES ('$firstname', '$lastname', '$middlename', '$pass_num', '$pass_ser', '$pass_date')";

  if (mysqli_query($link, $sql)) {
    header("Location: ../table-clients.php");
    exit();
  } else {
    $error_msg = "Помилка: " . mysqli_error($link);
  }
}
?>

<!DOCTYPE html>
<html>

<head>
  <title>Adding New Client</title>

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
    <h2>Новий клієнт</h2>

    <?php if (isset($error_msg))
      echo "<p style='color: red;'>$error_msg</p>"; ?>

    <form action="" method="POST" class="styled-form">
      <label>Ім'я:</label><br>
      <input type="text" name="FirstName" placeholder="Ім'я" required><br><br>

      <label>Прізвище:</label><br>
      <input type="text" name="LastName" placeholder="Прізвище" required><br><br>

      <label>По-батькові:</label><br>
      <input type="text" name="MiddleName" placeholder="По-батькові"><br><br>

      <label>Номер паспорта:</label><br>
      <input type="text" name="PassportNumber" placeholder="Номер паспорта" minlength="9" required><br><br>

      <label>Серія паспорта:</label><br>
      <input type="text" name="PassportSeries" placeholder="Серія паспорта" minlength="6" required><br><br>

      <label>Дата видачі паспорта:</label><br>
      <input type="date" name="PassportDate" placeholder="Дата видачі паспорта" required><br><br>

      <div class="buttons">
        <button type="submit" class="btn-add">Зберегти клієнта</button>
        <a href="../table-clients.php" class="btn-cancel">Скасувати</a>
      </div>
    </form>
  </div>
</body>

</html>