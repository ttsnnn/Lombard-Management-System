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

if (isset($_GET['id'])) {
  $id = $_GET['id'];

  $sql = "DELETE FROM payments WHERE PaymentID = $id";

  if (mysqli_query($link, $sql)) {
    header("Location: ../table-payments.php");
    exit();
  } else {
    echo "Помилка: " . mysqli_error($link);
  }
} else {
  header("Location: ../table-payments.php");
  exit();
}
?>