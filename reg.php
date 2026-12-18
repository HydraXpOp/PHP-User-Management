<?php
session_start();
function validateInput($input){
    $input = trim($input);
    $input = stripslashes($input);
    $input = htmlspecialchars($input);
    return $input;
}
if($_SERVER["REQUEST_METHOD"]== "POST"){

$username = validateInput($_POST["Username"]);
$email = validateInput($_POST["email"]);
$pass = validateInput($_POST["password"]);
$pass_has = password_hash($pass, PASSWORD_DEFAULT);
if(empty($username)) {
header("Location: register.php?error=Username is required");
exit();}
if(empty($email)) {
header("Location: register.php?error=email is required");
exit();}
if(empty($pass)) {
header("Location: register.php?error=password is required");
exit();
}

$target_dir = "uploads/";

$target_file = $target_dir . basename($_FILES["profile"]["name"]);
$upload_ok = true;
$filetype = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));
$check = getimagesize($_FILES["profile"] ["tmp_name"]);

if($check === false){
  header("Location: register.php?error=File isnt an image");
  exit();
};
if($filetype != "jpg" && $filetype != "png" && $filetype != "jpeg"){
  header("Location: register.php?error=format jpg png jpeg vaild");
  exit();
};
if (!isset($_FILES["profile"]) || $_FILES["profile"]["error"] !== UPLOAD_ERR_OK) {
    header("Location: register.php?error=File upload failed");
    exit();
}

if($_FILES["profile"] ["size"] > 500000){
  header("Location: register.php?error=ur file is too large");
  exit();

};
if(file_exists($target_file)){
  header("Location: register.php?error=file already exists");
  exit();
}
if (!move_uploaded_file($_FILES["profile"] ["tmp_name"], $target_file)){
  header("Location: register.php?error=sorry filet upload nashod");
  exit();
}





else{
require_once("utils/connection.php");
$q_select = "SELECT * FROM users WHERE username='" . mysqli_real_escape_string($conn, $username) . "' OR email='" . mysqli_real_escape_string($conn, $email) . "'";

$result = mysqli_query($conn, $q_select);

if (mysqli_num_rows($result) > 0) {
    header("Location: register.php?error=" . urlencode("Username or email already exists"));
    exit();
}
$q_insert = "INSERT INTO users (username, email, password, profileURL, role)VALUES('$username', '$email', '$pass_has', '$target_file', 'user' ) ";
if(mysqli_query($conn, $q_insert)){
  $_SESSION["username"] = $username;
  $_SESSION["user_id"] = mysqli_insert_id($conn);
  $_SESSION["role"] = "user";
  header("Location: register.php?success=registerSuccess");
  exit();
}else{
  header("Location: register.php?error= ERROR" . mysqli_error($conn));
  exit();
}
}
}


?>
