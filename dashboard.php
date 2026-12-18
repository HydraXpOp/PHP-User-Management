<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: login.php");
    exit();
}

require_once("utils/connection.php");

// تبدیل تاریخ میلادی به شمسی
function jalaliDate($date) {
    $timestamp = strtotime($date);

    if ($timestamp === false) {
        return "-";
    }

    $gy = (int)date("Y", $timestamp);
    $gm = (int)date("n", $timestamp);
    $gd = (int)date("j", $timestamp);

    $g_d_m = [0,31,59,90,120,151,181,212,243,273,304,334];

    if ($gy > 1600) {
        $jy = 979;
        $gy -= 1600;
    } else {
        $jy = 0;
        $gy -= 621;
    }

    $gy2 = ($gm > 2) ? $gy + 1 : $gy;

    $days = (365 * $gy)
        + intdiv($gy2 + 3, 4)
        - intdiv($gy2 + 99, 100)
        + intdiv($gy2 + 399, 400)
        - 80 + $gd + $g_d_m[$gm - 1];

    $jy += 33 * intdiv($days, 12053);
    $days %= 12053;

    $jy += 4 * intdiv($days, 1461);
    $days %= 1461;

    if ($days > 365) {
        $jy += intdiv($days - 1, 365);
        $days = ($days - 1) % 365;
    }

    if ($days < 186) {
        $jm = 1 + intdiv($days, 31);
        $jd = 1 + ($days % 31);
    } else {
        $jm = 7 + intdiv($days - 186, 30);
        $jd = 1 + (($days - 186) % 30);
    }

    return sprintf("%04d/%02d/%02d", $jy, $jm, $jd);
}

$isAdmin = (($_SESSION["role"] ?? "user") === "admin");

// برای حذف و ویرایش درخواست‌های AJAX از توکن نشست استفاده می‌شود.
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if ($isAdmin) {
    $sql = "SELECT id, username, email, profileURL, reg_date, role
            FROM users ORDER BY id ASC";
    $result = mysqli_query($conn, $sql);
} else {
    // استفاده از id نشست، به‌جای اتکا به username؛ برای نشست‌های قدیمی fallback داریم.
    if (!empty($_SESSION["user_id"])) {
        $sql = "SELECT id, username, email, profileURL, reg_date, role
                FROM users WHERE id = ? LIMIT 1";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $_SESSION["user_id"]);
    } else {
        $sql = "SELECT id, username, email, profileURL, reg_date, role
                FROM users WHERE username = ? LIMIT 1";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $_SESSION["username"]);
    }

    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
}

include("includes/header.php");
?>

<div class="container mt-5">

    <div id="dashboardMessage" class="alert d-none" role="alert" aria-live="polite"></div>

    <?php if ($isAdmin): ?>

        <h2 class="text-center mb-4">Dashboard</h2>

        <div class="table-responsive">
            <table class="table table-hover text-center align-middle">
                <thead>
                    <tr>
                        <th>id</th>
                        <th>username</th>
                        <th>email</th>
                        <th>profile</th>
                        <th>register date</th>
                        <th>role</th>
                        <th>actions</th>
                    </tr>
                </thead>

                <tbody id="usersTableBody">
                    <?php
                    while ($row = mysqli_fetch_assoc($result)):
                    ?>
                        <tr data-user-row="<?= (int)$row["id"] ?>">
                            <td><?= (int)$row["id"] ?></td>
                            <td><?= htmlspecialchars($row["username"], ENT_QUOTES, "UTF-8") ?></td>
                            <td><?= htmlspecialchars($row["email"], ENT_QUOTES, "UTF-8") ?></td>
                            <td>
                                <?php if (!empty($row["profileURL"])): ?>
                                    <img
                                        src="<?= htmlspecialchars($row["profileURL"], ENT_QUOTES, "UTF-8") ?>"
                                        width="65"
                                        height="65"
                                        alt="<?= htmlspecialchars($row["username"], ENT_QUOTES, "UTF-8") ?> profile"
                                        style="border-radius:50%; object-fit:cover;"
                                    >
                                <?php else: ?>
                                    بدون عکس
                                <?php endif; ?>
                            </td>
                            <td><?= jalaliDate($row["reg_date"]) ?></td>
                            <td><?= htmlspecialchars($row["role"], ENT_QUOTES, "UTF-8") ?></td>
                            <td class="text-nowrap">
                                <a href="edit-user.php?id=<?= (int)$row["id"] ?>" class="btn btn-sm btn-primary">edit</a>
                                <?php if ($row["role"] !== "admin" && (int)$row["id"] !== (int)($_SESSION["user_id"] ?? 0)): ?>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-danger"
                                        onclick="deleteUser(<?= (int)$row["id"] ?>, <?= htmlspecialchars(json_encode($row["username"], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, "UTF-8") ?>)"
                                    >delete</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="deleteModalTitle">Delete user</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        Are you sure you want to delete <strong id="deleteUserName"></strong>?
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">cancel</button>
                        <button type="button" class="btn btn-danger" id="btn-delete">delete</button>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>

        <h2 class="text-center mb-4">My Dashboard</h2>

        <?php if ($row = mysqli_fetch_assoc($result)): ?>
            <div class="card mx-auto p-4 text-center" style="max-width:400px;">
                <?php if (!empty($row["profileURL"])): ?>
                    <img
                        src="<?= htmlspecialchars($row["profileURL"], ENT_QUOTES, "UTF-8") ?>"
                        width="100"
                        height="100"
                        alt="Profile picture"
                        class="rounded-circle mx-auto mb-3"
                        style="object-fit:cover;"
                    >
                <?php endif; ?>

                <h4><?= htmlspecialchars($row["username"], ENT_QUOTES, "UTF-8") ?></h4>
                <p>Email: <?= htmlspecialchars($row["email"], ENT_QUOTES, "UTF-8") ?></p>
                <p>Register date: <?= jalaliDate($row["reg_date"]) ?></p>
                <p>Role: <?= htmlspecialchars($row["role"], ENT_QUOTES, "UTF-8") ?></p>
            </div>
        <?php else: ?>
            <div class="alert alert-warning text-center">User account was not found. Please log in again.</div>
        <?php endif; ?>

    <?php endif; ?>

</div>

<?php
include("includes/footer.php");
if (isset($stmt)) {
    mysqli_stmt_close($stmt);
}
mysqli_close($conn);
?>
