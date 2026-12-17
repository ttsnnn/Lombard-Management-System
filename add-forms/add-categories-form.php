<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Менеджер ломбарду') {
  header("Location: ../main.php");
  exit();
}

include '../db-connection.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $cat_name = $_POST['CategoryName'];
  $cat_desc = $_POST['Description'];

  $sql = "INSERT INTO categories (CategoryName, Description) VALUES ('$cat_name', '$cat_desc')";

  if (mysqli_query($link, $sql)) {
    header("Location: ../table-categories.php");
    exit();
  } else {
    $error_msg = "Помилка: " . mysqli_error($link);
  }
}
?>

<!DOCTYPE html>
<html>

<head>
  <title>Adding New Category</title>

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
    <a href="../table-categories.php">Повернутися назад ></a>
  </div>

  <div class="add-for-container">
    <h2>Нова категорія</h2>

    <?php if (isset($error_msg))
      echo "<p style='color: red;'>$error_msg</p>"; ?>

    <form action="" method="POST" class="styled-form">
      <label>Назва категорії:</label><br>
      <input type="text" name="CategoryName" placeholder="Назва категорії" required><br><br>

      <label>Опис:</label><br>
      <input type="text" name="Description" placeholder="Опис" required><br><br>

      <div class="buttons">
        <button type="submit" class="btn-add">Зберегти категорію</button>
        <a href="../table-categories.php" class="btn-cancel">Скасувати</a>
      </div>
    </form>
  </div>
</body>

</html>