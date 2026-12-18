<?php
session_start();
header("Content-Type: application/json; charset=utf-8");

function sendJson($status, $message) {
    http_response_code($status);
    echo json_encode(
        ["messages" => $message, "status" => $status],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "DELETE") {
    sendJson(405, "Invalid request method.");
}

if (!isset($_SESSION["username"]) || ($_SESSION["role"] ?? "user") !== "admin") {
    sendJson(403, "You do not have permission to delete users.");
}

$csrfToken = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";
if (empty($_SESSION["csrf_token"]) || !is_string($csrfToken) || !hash_equals($_SESSION["csrf_token"], $csrfToken)) {
    sendJson(403, "Invalid or expired request token. Refresh the page and try again.");
}

$id = filter_var($_GET["id"] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    sendJson(400, "Invalid user ID.");
}

if ((int)($_SESSION["user_id"] ?? 0) === (int)$id) {
    sendJson(403, "You cannot delete your own account from this dashboard.");
}

require_once("utils/connection.php");

try {
    $checkStmt = mysqli_prepare($conn, "SELECT role FROM users WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($checkStmt, "i", $id);
    mysqli_stmt_execute($checkStmt);
    $result = mysqli_stmt_get_result($checkStmt);
    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($checkStmt);

    if (!$user) {
        sendJson(404, "User not found.");
    }

    if ($user["role"] === "admin") {
        sendJson(403, "Admin accounts cannot be deleted here.");
    }

    $deleteStmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ? AND role <> 'admin'");
    mysqli_stmt_bind_param($deleteStmt, "i", $id);
    mysqli_stmt_execute($deleteStmt);
    $deletedRows = mysqli_stmt_affected_rows($deleteStmt);
    mysqli_stmt_close($deleteStmt);
    mysqli_close($conn);

    if ($deletedRows !== 1) {
        sendJson(409, "User could not be deleted.");
    }

    sendJson(200, "User deleted successfully.");
} catch (Throwable $error) {
    error_log("delete_user.php: " . $error->getMessage());
    sendJson(500, "A server error occurred while deleting the user.");
}
?>
