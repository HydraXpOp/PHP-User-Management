<?php
session_start();
header("Content-Type: application/json; charset=utf-8");

function sendJson($status, $message, $extra = []) {
    http_response_code($status);
    echo json_encode(
        array_merge(["status" => $status, "messages" => $message], $extra),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    sendJson(405, "Invalid request method.");
}

if (!isset($_SESSION["username"]) || ($_SESSION["role"] ?? "user") !== "admin") {
    sendJson(403, "You do not have permission to edit users.");
}

$csrfToken = $_POST["csrf_token"] ?? "";
if (empty($_SESSION["csrf_token"]) || !is_string($csrfToken) || !hash_equals($_SESSION["csrf_token"], $csrfToken)) {
    sendJson(403, "Invalid or expired request token. Refresh the page and try again.");
}

$id_user = filter_var($_POST["id"] ?? null, FILTER_VALIDATE_INT);
$username = trim($_POST["Username"] ?? "");
$email = trim($_POST["email"] ?? "");
$role = $_POST["role"] ?? "";

if (!$id_user || $id_user < 1) {
    sendJson(400, "Invalid user ID.");
}

if ($username === "" || $email === "") {
    sendJson(422, "Username and email are required.");
}

$usernameLength = preg_match_all('/./us', $username);
$emailLength = preg_match_all('/./us', $email);
if ($usernameLength === false || $emailLength === false || $usernameLength > 100 || $emailLength > 100) {
    sendJson(422, "Username and email must be 100 characters or fewer.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendJson(422, "Please enter a valid email address.");
}

if (!in_array($role, ["admin", "user"], true)) {
    sendJson(422, "Invalid user role.");
}

require_once("utils/connection.php");

try {
    // کاربر فعلی را می‌گیریم تا هم وجود شناسه قطعی شود و هم عکس قبلی حفظ شود.
    $checkStmt = mysqli_prepare($conn, "SELECT id, username, profileURL FROM users WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($checkStmt, "i", $id_user);
    mysqli_stmt_execute($checkStmt);
    $currentResult = mysqli_stmt_get_result($checkStmt);
    $currentUser = mysqli_fetch_assoc($currentResult);
    mysqli_stmt_close($checkStmt);

    if (!$currentUser) {
        sendJson(404, "User not found.");
    }

    // تکراری نبودن username و email، به‌جز رکوردی که در حال ویرایش آن هستیم.
    $duplicateStmt = mysqli_prepare(
        $conn,
        "SELECT id FROM users WHERE (username = ? OR email = ?) AND id <> ? LIMIT 1"
    );
    mysqli_stmt_bind_param($duplicateStmt, "ssi", $username, $email, $id_user);
    mysqli_stmt_execute($duplicateStmt);
    $duplicateResult = mysqli_stmt_get_result($duplicateStmt);
    $duplicateUser = mysqli_fetch_assoc($duplicateResult);
    mysqli_stmt_close($duplicateStmt);

    if ($duplicateUser) {
        sendJson(409, "Username or email is already used by another account.");
    }

    $newProfileURL = null;
    if (isset($_FILES["profile"]) && $_FILES["profile"]["error"] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES["profile"];

        if ($file["error"] !== UPLOAD_ERR_OK) {
            sendJson(400, "Profile picture upload failed.");
        }

        if ($file["size"] > 500000) {
            sendJson(422, "Profile picture must be 500 KB or smaller.");
        }

        $imageInfo = @getimagesize($file["tmp_name"]);
        if ($imageInfo === false) {
            sendJson(422, "The selected file is not a valid image.");
        }

        $allowedTypes = [
            "image/jpeg" => "jpg",
            "image/png" => "png"
        ];
        $mimeType = $imageInfo["mime"] ?? "";
        if (!isset($allowedTypes[$mimeType])) {
            sendJson(422, "Only JPG and PNG images are allowed.");
        }

        $uploadDirectory = __DIR__ . "/uploads/";
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true)) {
            sendJson(500, "Upload directory could not be created.");
        }

        $fileName = "profile_" . bin2hex(random_bytes(12)) . "." . $allowedTypes[$mimeType];
        $targetPath = $uploadDirectory . $fileName;
        $newProfileURL = "uploads/" . $fileName;

        if (!move_uploaded_file($file["tmp_name"], $targetPath)) {
            sendJson(500, "Profile picture could not be saved.");
        }
    }

    if ($newProfileURL !== null) {
        $updateStmt = mysqli_prepare(
            $conn,
            "UPDATE users SET username = ?, email = ?, role = ?, profileURL = ? WHERE id = ?"
        );
        mysqli_stmt_bind_param($updateStmt, "ssssi", $username, $email, $role, $newProfileURL, $id_user);
    } else {
        $updateStmt = mysqli_prepare(
            $conn,
            "UPDATE users SET username = ?, email = ?, role = ? WHERE id = ?"
        );
        mysqli_stmt_bind_param($updateStmt, "sssi", $username, $email, $role, $id_user);
    }

    if (!mysqli_stmt_execute($updateStmt)) {
        if ($newProfileURL !== null && is_file(__DIR__ . "/" . $newProfileURL)) {
            unlink(__DIR__ . "/" . $newProfileURL);
        }
        mysqli_stmt_close($updateStmt);
        sendJson(500, "User could not be updated.");
    }
    mysqli_stmt_close($updateStmt);

    $isCurrentUser = (int)($_SESSION["user_id"] ?? 0) === (int)$id_user
        || $currentUser["username"] === ($_SESSION["username"] ?? "");
    if ($isCurrentUser) {
        $_SESSION["user_id"] = (int)$id_user;
        $_SESSION["username"] = $username;
        $_SESSION["role"] = $role;
    }

    mysqli_close($conn);
    sendJson(200, "User updated successfully.", [
        "user" => [
            "id" => (int)$id_user,
            "username" => $username,
            "email" => $email,
            "role" => $role,
            "profileURL" => $newProfileURL ?? $currentUser["profileURL"]
        ],
        "isCurrentUser" => $isCurrentUser
    ]);
} catch (Throwable $error) {
    error_log("edit_user.php: " . $error->getMessage());
    sendJson(500, "A server error occurred while updating the user.");
}
?>
