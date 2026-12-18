<?php


$alertMessage = "";
$alertType = "";

if (isset($_GET["error"])) {
    $alertMessage = $_GET["error"];
    $alertType = "danger";

} elseif (isset($_GET["success"])) {
    $alertMessage = $_GET["success"];
    $alertType = "success";
}
?>






<script>
function togglePassword() {
    let password = document.getElementById("password");
    let eye = document.getElementById("eyeIcon");

    if (password.type === "password") {
        password.type = "text";
        eye.classList.replace("fa-eye", "fa-eye-slash");
    } else {
        password.type = "password";
        eye.classList.replace("fa-eye-slash", "fa-eye");
    }
}
</script>

<?php
include   "includes/header.php";
?>


<div class="container mt-4 d-flex justify-content-center ">
  <div class="row">
<?php if ($alertMessage != ""): ?>

    <div class="alert alert-<?= $alertType ?> alert-dismissible fade show" role="alert">

        <?= htmlspecialchars($alertMessage) ?>

        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>

    </div>

<?php endif; ?>
    <div class="col-6">
      <h1>login</h1>
    </div>
    <form method="POST" action="<?php echo htmlspecialchars(" log.php");?>"
      onsubmit="return validationLogin()">

      <div class="col-12 my-3">


        <label for="Username" class="form-label fw-bold">Username</label>
        <input type="text" name="Username" placeholder="enter ur Username" class="form-control" id="Username">
        <label for="password" class="form-label fw-bold">password</label>
        <div class="input-group">
    <input type="password" name="password"
    placeholder="enter ur password"
    class="form-control" id="password">

    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword()">
        <i class="fa-solid fa-eye" id="eyeIcon"></i>
    </button>
</div>
      </div>
      <div class="mx-auto">
        <input type="submit" class="btn btn-primary " value="Register">
      </div>
    </form>
  </div>
</div>








<?php include  "includes/footer.php"; ?>

