<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: login.php");
    exit();
}

if (($_SESSION["role"] ?? "user") !== "admin") {
    header("Location: dashboard.php");
    exit();
}

require_once("utils/connection.php");

$id_user = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
if (!$id_user || $id_user < 1) {
    header("Location: dashboard.php");
    exit();
}

$q_select = "SELECT id, username, email, profileURL, role FROM users WHERE id = ? LIMIT 1";
$stmt = mysqli_prepare($conn, $q_select);
mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$data) {
    http_response_code(404);
    include("includes/header.php");
    ?>
    <div class="container mt-5">
        <div class="alert alert-danger">User not found.</div>
        <a href="dashboard.php" class="btn btn-primary">Back to dashboard</a>
    </div>
    <?php
    include("includes/footer.php");
    mysqli_close($conn);
    exit();
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

include("includes/header.php");
?>

<div class="container mt-5" style="max-width:650px;">
    <div class="card p-4">
        <h1 class="h3 mb-4">Edit user</h1>

        <div id="editUserMessage" class="alert d-none" role="alert" aria-live="polite"></div>

        <form id="editUserForm" enctype="multipart/form-data" onsubmit="return false;">
            <input type="hidden" id="csrfToken" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>">

            <div class="mb-3">
                <label for="Username" class="form-label fw-bold">Username</label>
                <input
                    value="<?= htmlspecialchars($data["username"], ENT_QUOTES, "UTF-8") ?>"
                    type="text"
                    name="Username"
                    placeholder="enter ur Username"
                    class="form-control"
                    id="Username"
                    maxlength="100"
                    required
                >
            </div>

            <div class="mb-3">
                <label for="email" class="form-label fw-bold">email</label>
                <input
                    type="email"
                    name="email"
                    class="form-control"
                    id="email"
                    value="<?= htmlspecialchars($data["email"], ENT_QUOTES, "UTF-8") ?>"
                    maxlength="100"
                    required
                >
            </div>

            <div class="mb-3">
                <label for="role" class="form-label fw-bold">role</label>
                <select name="role" id="role" class="form-select" required>
                    <option value="admin" <?= $data["role"] === "admin" ? "selected" : "" ?>>admin</option>
                    <option value="user" <?= $data["role"] === "user" ? "selected" : "" ?>>user</option>
                </select>
            </div>

            <div class="mb-3">
                <label for="profile" class="form-label fw-bold">profile picture</label>
                <input
                    type="file"
                    accept="image/jpeg,image/png"
                    onchange="previewImage(event)"
                    name="profile"
                    id="profile"
                    class="form-control"
                >
                <div class="form-text">JPG or PNG, maximum 500 KB. Leave empty to keep the current picture.</div>
            </div>

            <img
                src="<?= htmlspecialchars($data["profileURL"], ENT_QUOTES, "UTF-8") ?>"
                width="100"
                height="100"
                alt="Current profile picture"
                id="preview"
                class="mt-2 mb-4 rounded-circle"
                style="object-fit:cover;"
            >

            <div class="d-flex gap-2">
                <button type="button" class="btn btn-primary" id="editUserButton" onclick="editUser(<?= (int)$data["id"] ?>)">edit user</button>
                <a href="dashboard.php" class="btn btn-light">back</a>
            </div>
        </form>
    </div>
</div>

<?php
include("includes/footer.php");
mysqli_close($conn);
?>
