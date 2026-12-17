<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Менеджер ломбарду') {
  header("Location: ../main.php");
  exit();
}

include '../db-connection.php';

if (isset($_GET['id'])) {
  $id = $_GET['id'];

  $sql = "DELETE FROM clients WHERE ClientID = $id";

  if (mysqli_query($link, $sql)) {
    header("Location: ../table-clients.php");
    exit();
  } else {
    echo "Помилка: " . mysqli_error($link);
  }
} else {
  header("Location: ../table-clients.php");
  exit();
}
?>