<?php
session_start();
include "db.php";

$message = "";

if (isset($_POST['check_user'])) {

    $username = trim($_POST['username']);
    $email = trim($_POST['email']);

    $stmt = $conn->prepare("SELECT * FROM users WHERE username=? AND email=?");
    $stmt->bind_param("ss", $username, $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $_SESSION['reset_user'] = $username;
        header("Location: reset_password.php");
        exit();
    } else {
        $message = "Account not found!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/png" href="logo1.png">
</head>
<body class="login-page">

    <div class="login-bg-shape shape1"></div>
    <div class="login-bg-shape shape2"></div>

    <div class="login-wrapper">
        <div class="forgot-box">
            <div class="forgot-title">VERIFY ACCOUNT</div>

            <?php if ($message != ""): ?>
                <div class="forgot-message"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <form method="POST" class="forgot-form" autocomplete="off">
                <input type="text" name="username" placeholder="Username" required>
                <input type="email" name="email" placeholder="Registered Email" required>

                <button type="submit" name="check_user" class="forgot-btn">Continue</button>

                <a href="login.php" class="forgot-back">Back to Login</a>
            </form>
        </div>
    </div>

</body>
</html>