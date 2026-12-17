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

$result = mysqli_query($link, "SELECT * FROM payments WHERE PaymentID = $id");
$row = mysqli_fetch_assoc($result);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $pawn_id = $_POST['PawnID'];
  $pay_date = $_POST['PaymentDate'];
  $amount = $_POST['Amount'];
  $pay_type = $_POST['PaymentType'];

  $sql = "UPDATE payments SET PawnID='$pawn_id', PaymentDate='$pay_date', Amount='$amount', PaymentType='$pay_type' WHERE PaymentID = $id";

  if (mysqli_query($link, $sql)) {
    header("Location: ../table-payments.php");
    exit();
  } else {
    $error_msg = "Помилка: " . mysqli_error($link);
  }
}
?>

<!DOCTYPE html>
<html>

<head>
  <title>Editing Payment</title>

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
    <a href="../table-payments.php">Повернутися назад ></a>
  </div>

  <div class="add-for-container">
    <h2>Редагувати виплату</h2>
    <form action="" method="POST" class="styled-form">
      <label>ID застави:</label>
      <select name="PawnID" placeholder="ID застави" required>
        <?php while ($pawn = mysqli_fetch_assoc($pawns_list)): ?>
          <option value="<?php echo $pawn['PawnID']; ?>" <?php if ($pawn['PawnID'] == $row['PawnID'])
               echo 'selected'; ?>>
            <?php echo $pawn['ItemDescription']; ?>
          </option>
        <?php endwhile; ?>
      </select><br><br>

      <label>Дата виплати:</label><br>
      <input type="date" name="PaymentDate" value="<?php echo htmlspecialchars($row['PaymentDate'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Дата виплати"
        required><br><br>

      <label>Виплата:</label><br>
      <input type="number" step="0.01" name="Amount" value="<?php echo htmlspecialchars($row['Amount'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Виплата"
        required><br><br>

      <label>Тип оплати:</label><br>
      <input type="text" name="PaymentType" value="<?php echo htmlspecialchars($row['PaymentType'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Тип оплати"
        required><br><br>

      <div class="buttons">
        <button type="submit" class="btn-add">Зберегти виплату</button>
        <a href="../table-payments.php" class="btn-cancel">Скасувати</a>
      </div>
    </form>
  </div>
</body>

</html>