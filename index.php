<?php
session_start();
include 'db-connection.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $login = mysqli_real_escape_string($link, $_POST['Login']);
  $password = mysqli_real_escape_string($link, $_POST['Password']);

  $result = mysqli_query($link, "SELECT * FROM employees WHERE Login='$login' AND Password='$password'");
  $user = mysqli_fetch_assoc($result);

  if ($user) {
    $_SESSION['user_id'] = $user['EmployeeID'];
    $_SESSION['user_name'] = $user['FirstName'];
    $_SESSION['role'] = $user['Position'];
    header("Location: main.php");
    exit();
  } else {
    $error = "Невірний логін або пароль!";
  }
}
?>

<!DOCTYPE html>
<html>

<head>
  <title>Authorization</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100..900;1,100..900&display=swap"
    rel="stylesheet">

  <link rel="stylesheet" href="./styles/authorization.css">
</head>

<body class="form-body">
  <div class="add-for-container">
    <h2>Авторизація</h2>

    <?php if (isset($error))
      echo "<p style='color:red; text-align:center;'>$error</p>"; ?>
    <form method="POST" class="styled-form">
      <label>Логін:</label><br>
      <input type="text" name="Login" placeholder="Логін" required><br><br>

      <label>Пароль:</label><br>
      <input type="password" name="Password" placeholder="Пароль" required><br><br>

      <button type="submit" class="btn-add">Увійти</button>
    </form>
  </div>
</body>

</html>
<!-- http://localhost/LombardDB/index.php -->