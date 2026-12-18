
<?php
session_start();

function validateInput($input) {
    $input = trim($input);
    $input = stripslashes($input);
    $input = htmlspecialchars($input);
    return $input;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = validateInput($_POST["Username"]);
    $pass = validateInput($_POST["password"]);

    require_once("utils/connection.php");

    $q_select = "SELECT * FROM users WHERE username = ?";
    $stmt = mysqli_prepare($conn, $q_select);

    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {

        $row = mysqli_fetch_assoc($result);

        if (password_verify($pass, $row["password"])) {

            session_regenerate_id(true);
            $_SESSION["user_id"] = (int)$row["id"];
            $_SESSION["username"] = $row["username"];
            $_SESSION["role"] = $row["role"];

            header("Location: dashboard.php");
exit();

        } else {

            header("Location: login.php?error=invalid");
            exit();

        }

    } else {

        header("Location: login.php?error=invalid");
        exit();

    }

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
}
?>
