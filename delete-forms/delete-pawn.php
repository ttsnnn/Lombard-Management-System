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

if (isset($_GET['id'])) {
  $id = $_GET['id'];

  $sql = "DELETE FROM pawns WHERE PawnID = $id";

  if (mysqli_query($link, $sql)) {
    header("Location: ../table-pawns.php");
    exit();
  } else {
    echo "Помилка: " . mysqli_error($link);
  }
} else {
  header("Location: ../table-pawns.php");
  exit();
}
?>