<?php
session_start();
include "db.php";

if (!isset($_SESSION['reset_user'])) {
    header("Location: login.php");
    exit();
}

$message = "";

if (isset($_POST['reset_password'])) {

    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);
    $username = $_SESSION['reset_user'];

    if ($new_password == $confirm_password) {

        // SAVE PASSWORD DIRECTLY (NO HASH)
        $stmt = $conn->prepare("UPDATE users SET password=? WHERE username=?");
        $stmt->bind_param("ss", $new_password, $username);
        $stmt->execute();

        session_destroy();

        echo "<script>
        alert('Password successfully changed!');
        window.location='login.php';
        </script>";
        exit();

    } else {
        $message = "Passwords do not match. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set New Password</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/png" href="logo1.png">
</head>
<body class="login-page">

    <div class="login-bg-shape shape1"></div>
    <div class="login-bg-shape shape2"></div>

    <div class="login-wrapper">
        <div class="reset-box">
            <div class="reset-title">NEW PASSWORD</div>

            <?php if ($message != ""): ?>
                <div class="reset-message"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <form method="POST" class="reset-form" autocomplete="off">
                <input type="password" name="new_password" placeholder="New Password" required>
                <input type="password" name="confirm_password" placeholder="Confirm Password" required>

                <button type="submit" name="reset_password" class="reset-btn">Update Password</button>
            </form>
        </div>
    </div>

</body>
</html>