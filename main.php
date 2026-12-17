<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

include 'db-connection.php';
?>
<!DOCTYPE html>
<html>

<head>
    <title>Lombard</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100..900;1,100..900&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="./styles/tables-style.css">
    <link rel="stylesheet" href="./styles/header-footer.css">
    <link rel="stylesheet" href="./styles/authorization.css">
</head>

<body>
    <div class="header">
        <a href="./main.php" style="color: rgb(184, 12, 12);">Головна</a>
        <a href="./table-clients.php">Таблиця клієнтів</a>
        <a href="./table-employees.php">Таблиця співробітників</a>
        <a href="./table-categories.php">Таблиця категорій</a>
        <a href="./table-pawns.php">Таблиця застав</a>
        <a href="./table-payments.php">Таблиця виплат</a>
        <a href="./table-sales.php">Таблиця продажів</a>
        <a href="./add-forms/add-comments.php" style="color: rgb(14, 122, 0);">Відгуки</a>
        <?php echo $_SESSION['role']; ?>
        <a href="logout.php" style="color: rgb(184, 12, 12);">Вийти</a>
    </div>

    <div class="main-title" align="center">
        <h1>Ломбард</h1>
        <p>Оберіть таблицю, з якою хочете працювати</p>
    </div>

    <div class="tables-container">
        <div class="wrapper">
            <a href="./table-clients.php" class="table">Таблиця клієнтів</a>
            <a href="./table-employees.php" class="table">Таблиця співробітників</a>
        </div>
        <div class="wrapper">
            <a href="./table-categories.php" class="table">Таблиця категорій</a>
            <a href="./table-pawns.php" class="table">Таблиця застав</a>
        </div>
        <div class="wrapper">
            <a href="./table-payments.php" class="table">Таблиця виплат</a>
            <a href="./table-sales.php" class="table">Таблиця продажів</a>
        </div>
    </div>

    <div class="footer">
        <p>Тетяна Матвійчук, ПТ-23-1</p>
        <p>2026 рік</p>
    </div>
</body>

</html>