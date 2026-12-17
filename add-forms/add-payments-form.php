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

$pawns_list = mysqli_query($link, "SELECT PawnID, ItemDescription FROM pawns");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $pawn_id = $_POST['PawnID'];
  $pay_date = $_POST['PaymentDate'];
  $amount = $_POST['Amount'];
  $pay_type = $_POST['PaymentType'];

  $sql = "INSERT INTO payments (PawnID, PaymentDate, Amount, PaymentType) VALUES ('$pawn_id', '$pay_date', '$amount', '$pay_type')";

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
  <title>Adding New Payment</title>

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
    <h2>Нова виплата</h2>

    <?php if (isset($error_msg))
      echo "<p style='color: red;'>$error_msg</p>"; ?>

    <form action="" method="POST" class="styled-form">
      <label>ID застави:</label><br>
      <select name="PawnID" placeholder="ID застави" required>
        <option value="">Оберіть заставу</option>
        <?php while ($pawn = mysqli_fetch_assoc($pawns_list)): ?>
          <option value="<?php echo $pawn['PawnID']; ?>">
            <?php echo $pawn['ItemDescription']; ?>
          </option>
        <?php endwhile; ?>
      </select><br><br>

      <label>Дата виплати:</label><br>
      <input type="date" name="PaymentDate" placeholder="Дата виплати" required><br><br>

      <label>Виплата:</label><br>
      <input type="number" step="0.01" name="Amount" placeholder="Виплата" required><br><br>

      <label>Тип оплати:</label><br>
      <input type="text" name="PaymentType" placeholder="Тип оплати" required><br><br>

      <div class="buttons">
        <button type="submit" class="btn-add">Зберегти заставу</button>
        <a href="../table-payments.php" class="btn-cancel">Скасувати</a>
      </div>
    </form>
  </div>
</body>

</html>