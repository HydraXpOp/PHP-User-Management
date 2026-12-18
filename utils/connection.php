<?php
$servername = "localhost";
$username_db = "root";
$password_db = "";
$dbname = "hydra";
$conn = mysqli_connect($servername, $username_db, $password_db, $dbname);
if (!$conn){
  die("connection failed:" . mysqli_connect_error());
};
mysqli_set_charset($conn, "utf8mb4");
