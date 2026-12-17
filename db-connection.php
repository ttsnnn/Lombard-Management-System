<?php
$host = "localhost";
$user = "root";
$pass= "";
$db_name = "LombardDB";

$link = mysqli_connect($host, $user, $pass, $db_name);

if(!$link) {
  die("There's an error: " . mysqli_connect_error());
}

mysqli_set_charset($link, "utf8mb4");
?>