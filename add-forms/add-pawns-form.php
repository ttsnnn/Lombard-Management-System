<?php 
session_start();

if (!isset($_SESSION['user_id']) || !(
  $_SESSION['role'] == 'Менеджер ломбарду' ||
  $_SESSION['role'] == 'Оцінювач золота' ||
  $_SESSION['role'] == 'Кредитний спеціаліст' ||
  $_SESSION['role'] == 'Касир'
)) {
  header("Location: ../main.php");
  exit();
}

include '../db-connection.php';

$clients_list = mysqli_query($link, "SELECT ClientID, FirstName, LastName FROM clients");
$categories_list = mysqli_query($link, "SELECT CategoryID, CategoryName FROM categories");
$employees_list = mysqli_query($link, "SELECT EmployeeID, FirstName, LastName FROM employees");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $client_id = $_POST['ClientID'];
  $category_id = $_POST['CategoryID'];
  $employee_id = $_POST['EmployeeID'];
  $item_desc = $_POST['ItemDescription'];
  $date_in = $_POST['DateIn'];
  $date_out = $_POST['DateOut'];
  $loan_amount = $_POST['LoanAmount'];
  $comission = $_POST['Comission'];

  $sql = "INSERT INTO pawns (ClientID, CategoryID, EmployeeID, ItemDescription, DateIn, DateOut, LoanAmount, Comission) VALUES ('$client_id', '$category_id', '$employee_id', '$item_desc', '$date_in', '$date_out', '$loan_amount', '$comission')";

  if (mysqli_query($link, $sql)) {
    header("Location: ../table-pawns.php");
    exit();
  } else {
    $error_msg = "Помилка: " . mysqli_error($link);
  }
}
?>

<!DOCTYPE html>
<html>

<head>
  <title>Adding New Pawn</title>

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
    <a href="../main.php">Головна</a>
    <a href="../table-pawns.php">Повернутися назад ></a>
  </div>

  <div class="add-for-container">
    <h2>Нова застава</h2>

    <?php if (isset($error_msg))
      echo "<p style='color: red;'>$error_msg</p>"; ?>

    <form action="" method="POST" class="styled-form">
      <label>ID клієнта:</label><br>
      <select name="ClientID" placeholder="ID клієнта" required>
        <option value="">Оберіть клієнта</option>
        <?php while ($client = mysqli_fetch_assoc($clients_list)): ?>
          <option value="<?php echo $client['ClientID']; ?>">
            <?php echo $client['FirstName'] . " " . $client['LastName']; ?>
          </option>
        <?php endwhile; ?>
      </select><br><br>

      <label>ID категорії:</label><br>
      <select name="CategoryID" placeholder="ID категорії" required>
        <option value="">Оберіть категорію</option>
        <?php while ($category = mysqli_fetch_assoc($categories_list)): ?>
          <option value="<?php echo $category['CategoryID']; ?>">
            <?php echo $category['CategoryName']; ?>
          </option>
        <?php endwhile; ?>
      </select><br><br>

      <label>ID співробітника:</label><br>
      <select name="EmployeeID" placeholder="ID співробітника" required>
        <option value="">Оберіть співробітника</option>
        <?php while ($employee = mysqli_fetch_assoc($employees_list)): ?>
          <option value="<?php echo $employee['EmployeeID']; ?>">
            <?php echo $employee['LastName'] . " " . $employee['FirstName']; ?>
          </option>
        <?php endwhile; ?>
      </select><br><br>

      <label>Опис товару:</label><br>
      <input type="text" name="ItemDescription" placeholder="Опис товару" required><br><br>

      <label>Дата здачі:</label><br>
      <input type="date" name="DateIn" placeholder="Дата здачі" required><br><br>

      <label>Строки викупу:</label><br>
      <input type="date" name="DateOut" placeholder="Строки викупу" required><br><br>

      <label>Кількість грошей:</label><br>
      <input type="number" step="0.01" name="LoanAmount" placeholder="Кількість грошей" required><br><br>

      <label>Комісія:</label><br>
      <input type="number" step="0.01" name="Comission" placeholder="Комісія" required><br><br>

      <div class="buttons">
        <button type="submit" class="btn-add">Зберегти заставу</button>
        <a href="../table-pawns.php" class="btn-cancel">Скасувати</a>
      </div>
    </form>
  </div>
</body>

</html>