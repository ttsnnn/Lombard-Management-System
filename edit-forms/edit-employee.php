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
  $position = $_POST['Position'];
  $login = $_POST['Login'];
  $password = $_POST['Password'];

  if (!preg_match('/^[a-zA-Z0-9]+$/', $login) || !preg_match('/^[a-zA-Z0-9]+$/', $password)) {
    $error_msg = "Помилка: Логін та пароль мають бути латиницею!";
  } else {
    $sql = "UPDATE employees SET FirstName='$firstname', LastName='$lastname', MiddleName='$middlename', Position='$position', Login='$login', Password='$password' WHERE EmployeeID = $id";

    if (mysqli_query($link, $sql)) {
      header("Location: ../table-employees.php");
      exit();
    } else {
      $error_msg = "Помилка: " . mysqli_error($link);
    }
  }
}

$result = mysqli_query($link, "SELECT * FROM employees WHERE EmployeeID = $id");
$row = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html>

<head>
  <title>Editing Employee</title>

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
    <a href="../table-employees.php">Повернутися назад ></a>
  </div>

  <div class="add-for-container">
    <h2>Редагувати співробітника</h2>
    <form action="" method="POST" class="styled-form">
      <label>Ім'я:</label><br>
      <input type="text" name="FirstName" value="<?php echo htmlspecialchars($row['FirstName'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Ім'я" required><br><br>

      <label>Прізвище:</label><br>
      <input type="text" name="LastName" value="<?php echo htmlspecialchars($row['LastName'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Прізвище"
        required><br><br>

      <label>По-батькові:</label><br>
      <input type="text" name="MiddleName" value="<?php echo htmlspecialchars($row['MiddleName'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="По-батькові"><br><br>

      <label>Посада:</label><br>
      <input type="text" name="Position" value="<?php echo htmlspecialchars($row['Position'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Посада" required><br><br>

      <label>Логін:</label><br>
      <input type="text" name="Login" placeholder="Логін" required pattern="^[a-zA-Z0-9]+$"
        title="Тільки латинські літери та цифри"><br><br>

      <label>Пароль:</label><br>
      <input type="text" name="Password" placeholder="Пароль" required pattern="^[a-zA-Z0-9]+$"
        title="Тільки латинські літери та цифри"><br><br>

      <div class="buttons">
        <button type="submit" class="btn-add">Зберегти співробітника</button>
        <a href="../table-employees.php" class="btn-cancel">Скасувати</a>
      </div>
    </form>
  </div>

  <script>
    document.getElementById('employeeForm').onsubmit = function (e) {
      var login = document.getElementsByName('Login')[0].value;
      var pass = document.getElementsByName('Password')[0].value;
      var regex = /^[a-zA-Z0-9]+$/;

      if (!regex.test(login) || !regex.test(pass)) {
        alert('Логін та пароль можуть містити лише англійські літери та цифри!');
        e.preventDefault();
        return false;
      }
    };
  </script>
</body>

</html>