<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Менеджер ломбарду') {
  header("Location: ../main.php");
  exit();
}

include '../db-connection.php';

$id = $_GET['id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $cat_name = $_POST['CategoryName'];
  $cat_desc = $_POST['Description'];

  $sql = "UPDATE categories SET CategoryName='$cat_name', Description='$cat_desc' WHERE CategoryID = $id";

  if (mysqli_query($link, $sql)) {
    header("Location: ../table-categories.php");
    exit();
  } else {
    $error_msg = "Помилка: " . mysqli_error($link);
  }
}

$result = mysqli_query($link, "SELECT * FROM categories WHERE CategoryID = $id");
$row = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html>

<head>
  <title>Editing Category</title>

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
    <h2>Редагувати категорію</h2>
    <form action="" method="POST" class="styled-form">
      <label>Назва категорії:</label><br>
      <input type="text" name="CategoryName" value="<?php echo htmlspecialchars($row['CategoryName'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Назва категорії"
        required><br><br>

      <label>Опис:</label><br>
      <input type="text" name="Description" value="<?php echo htmlspecialchars($row['Description'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Опис"
        required><br><br>

      <div class="buttons">
        <button type="submit" class="btn-add">Зберегти категорію</button>
        <a href="../table-categories.php" class="btn-cancel">Скасувати</a>
      </div>
    </form>
  </div>
</body>

</html>