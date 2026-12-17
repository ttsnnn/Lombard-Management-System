<?php
session_start();

if (
  !isset($_SESSION['user_id']) ||
  !in_array($_SESSION['role'], ['Менеджер ломбарду', 'Кредитний спеціаліст'])
) {
  header("Location: ../main.php");
  exit();
}

include '../db-connection.php';

$id = $_GET['id'];

$pawns_list = mysqli_query($link, "SELECT PawnID, ItemDescription FROM pawns");
$employees_list = mysqli_query($link, "SELECT EmployeeID, FirstName, LastName FROM employees");

$result = mysqli_query($link, "SELECT * FROM sales WHERE SaleID = $id");
$row = mysqli_fetch_assoc($result);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $pawn_id = $_POST['PawnID'];
  $employee_id = $_POST['EmployeeID'];
  $sale_date = $_POST['SaleDate'];
  $sale_price = $_POST['SalePrice'];
  $buyer_info = $_POST['BuyerInfo'];

  $sql = "UPDATE sales SET PawnID='$pawn_id', EmployeeID='$employee_id', SaleDate='$sale_date', SalePrice='$sale_price', BuyerInfo='$buyer_info' WHERE SaleID = $id";

  if (mysqli_query($link, $sql)) {
    header("Location: ../table-sales.php");
    exit();
  } else {
    $error_msg = "Помилка: " . mysqli_error($link);
  }
}
?>

<!DOCTYPE html>
<html>

<head>
  <title>Editing Sale</title>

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
    <a href="../table-sales.php">Повернутися назад ></a>
  </div>

  <div class="add-for-container">
    <h2>Редагувати продаж</h2>
    <form action="" method="POST" class="styled-form">
      <label>ID застави:</label><br>
      <select name="PawnID" placeholder="ID застави" required>
        <?php while ($pawn = mysqli_fetch_assoc($pawns_list)): ?>
          <option value="<?php echo $pawn['PawnID']; ?>" <?php if ($pawn['PawnID'] == $row['PawnID'])
               echo 'selected'; ?>>
            <?php echo $pawn['ItemDescription']; ?>
          </option>
        <?php endwhile; ?>
      </select><br><br>

      <label>ID співробітника:</label><br>
      <select name="EmployeeID" placeholder="ID співробітника" required>
        <?php while ($employee = mysqli_fetch_assoc($employees_list)): ?>
          <option value="<?php echo $employee['EmployeeID']; ?>" <?php if ($employee['EmployeeID'] == $row['EmployeeID'])
               echo 'selected'; ?>>
            <?php echo $employee['FirstName'] . " " . $employee['LastName']; ?>
          </option>
        <?php endwhile; ?>
      </select><br><br>

      <label>Дата викупу:</label><br>
      <input type="date" name="SaleDate" value="<?php echo htmlspecialchars($row['SaleDate'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Дата викупу"
        required><br><br>

      <label>Ціна:</label><br>
      <input type="number" step="0.01" name="SalePrice" value="<?php echo htmlspecialchars($row['SalePrice'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Ціна"
        required><br><br>

      <label>Інформація про покупця:</label><br>
      <input type="text" name="BuyerInfo" value="<?php echo htmlspecialchars($row['BuyerInfo'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Інформація про покупця"
        required><br><br>

      <div class="buttons">
        <button type="submit" class="btn-add">Зберегти продаж</button>
        <a href="../table-sales.php" class="btn-cancel">Скасувати</a>
      </div>
    </form>
  </div>
</body>

</html>