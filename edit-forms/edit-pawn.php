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

$id = $_GET['id'];

$clients_list = mysqli_query($link, "SELECT ClientID, FirstName, LastName FROM clients");
$categories_list = mysqli_query($link, "SELECT CategoryID, CategoryName FROM categories");
$employees_list = mysqli_query($link, "SELECT EmployeeID, FirstName, LastName FROM employees");

$result = mysqli_query($link, "SELECT * FROM pawns WHERE PawnID = $id");
$row = mysqli_fetch_assoc($result);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $client_id = $_POST['ClientID'];
  $category_id = $_POST['CategoryID'];
  $employee_id = $_POST['EmployeeID'];
  $item_desc = $_POST['ItemDescription'];
  $date_in = $_POST['DateIn'];
  $date_out = $_POST['DateOut'];
  $loan_amount = $_POST['LoanAmount'];
  $comission = $_POST['Comission'];

  $sql = "UPDATE pawns SET ClientID='$client_id', CategoryID='$category_id', EmployeeID='$employee_id', ItemDescription='$item_desc', DateIn='$date_in', DateOut='$date_out', LoanAmount='$loan_amount', Comission='$comission' WHERE PawnID = $id";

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
  <title>Editing Pawn</title>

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
    <h2>Редагувати заставу</h2>
    <form action="" method="POST" class="styled-form">
      <label>ID клієнта:</label><br>
      <select name="ClientID" placeholder="ID клієнта" required>
        <?php while ($client = mysqli_fetch_assoc($clients_list)): ?>
          <option value="<?php echo $client['ClientID']; ?>" <?php if ($client['ClientID'] == $row['ClientID'])
               echo 'selected'; ?>>
            <?php echo $client['FirstName'] . " " . $client['LastName']; ?>
          </option>
        <?php endwhile; ?>
      </select><br><br>

      <label>ID категорії:</label><br>
      <select name="CategoryID" placeholder="ID категорії" required>
        <?php while ($category = mysqli_fetch_assoc($categories_list)): ?>
          <option value="<?php echo $category['CategoryID']; ?>" <?php if ($category['CategoryID'] == $row['CategoryID'])
               echo 'selected'; ?>>
            <?php echo $category['CategoryName']; ?>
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

      <label>Опис товару:</label><br>
      <input type="text" name="ItemDescription" value="<?php echo htmlspecialchars($row['ItemDescription'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Опис товару"
        required><br><br>

      <label>Дата здачі:</label><br>
      <input type="date" name="DateIn" value="<?php echo htmlspecialchars($row['DateIn'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Дата здачі" required><br><br>

      <label>Строки викупу:</label><br>
      <input type="date" name="DateOut" value="<?php echo htmlspecialchars($row['DateOut'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Строки викупу"
        required><br><br>

      <label>Кількість грошей:</label><br>
      <input type="number" step="0.01" name="LoanAmount" value="<?php echo htmlspecialchars($row['LoanAmount'], ENT_QUOTES, 'UTF-8'); ?>"
        placeholder="Кількість грошей" required><br><br>

      <label>Комісія:</label><br>
      <input type="number" step="0.01" name="Comission" value="<?php echo htmlspecialchars($row['Comission'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Комісія"
        required><br><br>

      <div class="buttons">
        <button type="submit" class="btn-add">Зберегти заставу</button>
        <a href="../table-pawns.php" class="btn-cancel">Скасувати</a>
      </div>
    </form>
  </div>
</body>

</html>