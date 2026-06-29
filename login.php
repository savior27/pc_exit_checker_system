<?php
include 'config.php';
$message = "";
$message_type = "";

if (isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM admin WHERE username=?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $admin = $result->fetch_assoc();

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $admin['username'];
        header("Location: admin.php");
        exit();
    } else {
        $message = "Invalid username or password. Please try again.";
        $message_type = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — ID Checker Pro</title>
    <meta name="description" content="Secure admin login for ID Checker Pro student PC verification system.">
    <link rel="stylesheet" href="./css/login.css">
</head>
<body>

<!-- Animated particles -->
<div class="particles" id="particles"></div>

<div class="login-card">

    <!-- Logo -->
    <div class="login-logo">
        <div class="logo-icon">🎓</div>
        <div class="brand">ID Checker Pro</div>
    </div>
    <p class="login-subtitle">Secure Admin Portal · PC Exit Verification</p>

    <div class="divider"></div>

    <!-- Error message -->
    <?php if ($message): ?>
    <div class="alert-error">
        <span>⚠️</span>
        <?= htmlspecialchars($message) ?>
    </div>
    <?php endif; ?>

    <!-- Login form -->
    <form method="post" id="loginForm">

        <div class="form-group">
            <label for="username">Username</label>
            <div class="input-wrap">
                <span class="input-icon">👤</span>
                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Enter your username"
                    required
                    autocomplete="username"
                >
            </div>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <div class="input-wrap">
                <span class="input-icon">🔒</span>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    required
                    autocomplete="current-password"
                >
            </div>
        </div>

        <button type="submit" name="login" class="btn-login" id="loginBtn">
            Sign In to Dashboard
        </button>

    </form>

    <div class="login-footer">
        Protected system · Authorized personnel only
    </div>

</div>

<script>
// Generate particles
const container = document.getElementById('particles');
for (let i = 0; i < 25; i++) {
    const p = document.createElement('div');
    p.className = 'particle';
    p.style.cssText = `
        left: ${Math.random() * 100}%;
        width: ${Math.random() * 4 + 2}px;
        height: ${Math.random() * 4 + 2}px;
        animation-duration: ${Math.random() * 8 + 6}s;
        animation-delay: ${Math.random() * 8}s;
        opacity: ${Math.random() * 0.5 + 0.2};
        background: ${Math.random() > 0.5 ? 'rgba(108,99,255,0.7)' : 'rgba(0,212,255,0.6)'};
    `;
    container.appendChild(p);
}

// Button loading state
document.getElementById('loginForm').addEventListener('submit', function() {
    const btn = document.getElementById('loginBtn');
    btn.textContent = 'Signing in...';
    btn.style.opacity = '0.8';
});
</script>
</body>
</html>